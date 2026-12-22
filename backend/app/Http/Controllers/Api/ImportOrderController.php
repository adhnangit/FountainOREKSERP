<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ImportDocument;
use App\Models\ImportEvent;
use App\Models\ImportOrder;
use App\Models\ImportOrderItem;
use App\Models\ImportPayment;
use App\Models\ImportSupplier;
use App\Support\ImportCosting;
use App\Support\ImportExchangeRate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Machine Imports — import purchase orders from India to Sri Lanka, with their
 * machines, supplier payments, documents and tracking updates.
 */
class ImportOrderController extends Controller
{
    /** Money columns that are NOT NULL in the table: a cleared field saves as 0. */
    private const ZERO_DEFAULTS = [
        'transport_amount_inr', 'port_charge_inr', 'cargo_rate_per_kg', 'cargo_clearance_charge',
        'cargo_other_charges', 'forklift_charge', 'local_transport_charge',
    ];

    // ── Meta & rate ───────────────────────────────────────────────────────

    public function meta(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'rate' => ImportExchangeRate::current(),
            'suppliers' => ImportSupplier::where('is_active', true)->orderBy('name')->get(['id', 'name', 'city', 'state', 'contact_person', 'phone']),
            'milestones' => ImportOrder::MILESTONES,
            'can' => [
                'manage' => $user->can('imports.manage'),
                'delete' => $user->can('imports.delete'),
            ],
        ]);
    }

    public function rate(Request $request): JsonResponse
    {
        $request->validate(['date' => 'nullable|date_format:Y-m-d']);

        return response()->json($request->filled('date')
            ? ImportExchangeRate::forDate($request->input('date'), $request->boolean('refresh'))
            : ImportExchangeRate::current($request->boolean('refresh')));
    }

    // ── Orders ────────────────────────────────────────────────────────────

    public function index(Request $request): JsonResponse
    {
        $valueSql = ImportOrderItem::selectRaw('COALESCE(SUM(qty * unit_price_inr + packing_charge_inr), 0)')
            ->whereColumn('order_id', 'import_orders.id');

        $base = ImportOrder::query()
            ->when($request->supplier_id, fn ($q, $id) => $q->where('supplier_id', $id))
            ->when($request->search, function ($q, $s) {
                $q->where(fn ($w) => $w->where('po_no', 'like', "%{$s}%")
                    ->orWhere('supplier_ref', 'like', "%{$s}%")
                    ->orWhere('tracking_no', 'like', "%{$s}%")
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$s}%"))
                    ->orWhereHas('items', fn ($iq) => $iq->where('name', 'like', "%{$s}%")->orWhere('model', 'like', "%{$s}%")));
            });

        // Stats over every order matching the search (not just this page)
        $all = (clone $base)->addSelect(['import_orders.id', 'import_orders.stage', 'import_orders.rate_inr_lkr', 'value_inr' => $valueSql])
            ->withSum('payments as paid_inr', 'amount_inr')
            ->get();
        $live = $all->where('stage', '!=', 'cancelled');
        $stats = [
            'total' => $all->count(),
            'active' => $live->whereNotIn('stage', ['delivered'])->count(),
            'in_transit' => $live->whereIn('stage', ['in_transit', 'at_port', 'shipped'])->count(),
            'delivered' => $live->where('stage', 'delivered')->count(),
            'value_inr' => round((float) $live->sum('value_inr'), 2),
            'value_lkr' => round((float) $live->sum(fn ($o) => $o->value_inr * (float) $o->rate_inr_lkr), 2),
            'balance_inr' => round((float) $live->sum(fn ($o) => max(0, $o->value_inr - (float) $o->paid_inr)), 2),
            'by_stage' => $all->countBy('stage'),
        ];

        $rows = (clone $base)
            ->when($request->stage, function ($q, $stage) {
                $stage === 'active'
                    ? $q->whereNotIn('stage', ['delivered', 'cancelled'])
                    : $q->where('stage', $stage);
            })
            ->addSelect(['import_orders.*', 'value_inr' => $valueSql])
            ->withSum('payments as paid_inr', 'amount_inr')
            ->with(['supplier:id,name,city,state', 'items:id,order_id,name,model,qty', 'payments:id,order_id,paid_on'])
            ->orderByDesc('po_at')->orderByDesc('id')
            ->paginate(min((int) $request->input('per_page', 20), 100));

        $rows->getCollection()->transform(function (ImportOrder $o) {
            $o->milestones = $o->milestoneDates();
            $o->value_inr = round((float) $o->value_inr, 2);
            $o->paid_inr = round((float) $o->paid_inr, 2);
            $o->value_lkr = round($o->value_inr * (float) $o->rate_inr_lkr, 2);
            $o->units = (int) $o->items->sum('qty');
            $o->unsetRelation('payments');
            return $o;
        });

        return response()->json(['orders' => $rows, 'stats' => $stats]);
    }

    public function show(ImportOrder $order): JsonResponse
    {
        return response()->json($this->payload($order));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'po_at' => 'required|date',
            'supplier_id' => 'required|exists:import_suppliers,id',
            'supplier_ref' => 'nullable|string|max:100',
            'proforma_date' => 'nullable|date',
            'rate_inr_lkr' => 'required|numeric|min:0.0001|max:1000',
            'rate_date' => 'nullable|date',
            'rate_source' => 'nullable|in:live,saved,market,manual',
            'payment_terms' => 'nullable|in:full,advance_balance',
            'advance_percent' => 'nullable|numeric|min:0|max:100',
            'notes' => 'nullable|string|max:5000',
        ]);

        $order = ImportOrder::create($data + [
            'rate_source' => $data['rate_source'] ?? 'manual',
            'payment_terms' => $data['payment_terms'] ?? 'advance_balance',
        ]);
        $order->forceFill(['created_by' => $request->user()->id, 'updated_by' => $request->user()->id])->saveQuietly();

        return response()->json($this->payload($order), 201);
    }

    public function update(Request $request, ImportOrder $order): JsonResponse
    {
        $data = $request->validate($this->orderRules());

        foreach (self::ZERO_DEFAULTS as $col) {
            if (array_key_exists($col, $data) && $data[$col] === null) {
                $data[$col] = 0;
            }
        }
        if (array_key_exists('cancelled', $data)) {
            $data['cancelled_at'] = $data['cancelled'] ? ($order->cancelled_at ?? now()) : null;
            unset($data['cancelled']);
        }

        $order->fill($data);
        $order->updated_by = $request->user()->id;
        $order->save();
        $order->refreshStage();

        return response()->json($this->payload($order));
    }

    public function destroy(ImportOrder $order): JsonResponse
    {
        $order->delete();

        return response()->json(['message' => 'Import order deleted.']);
    }

    // ── Machines (prices, specifications, packing) ────────────────────────

    public function syncItems(Request $request, ImportOrder $order): JsonResponse
    {
        $data = $request->validate([
            'items' => 'present|array',
            'items.*.id' => 'nullable|integer',
            'items.*.name' => 'required|string|max:255',
            'items.*.model' => 'nullable|string|max:255',
            'items.*.description' => 'nullable|string|max:3000',
            'items.*.qty' => 'required|integer|min:1|max:100000',
            'items.*.unit_price_inr' => 'required|numeric|min:0',
            'items.*.specifications' => 'nullable|array|max:100',
            'items.*.specifications.*.label' => 'nullable|string|max:100',
            'items.*.specifications.*.value' => 'nullable|string|max:1000',
            'items.*.spec_notes' => 'nullable|string|max:10000',
            'items.*.packing_charge_inr' => 'nullable|numeric|min:0',
            'items.*.net_weight_kg' => 'nullable|numeric|min:0',
            'items.*.gross_weight_kg' => 'nullable|numeric|min:0',
            'items.*.length_cm' => 'nullable|numeric|min:0',
            'items.*.width_cm' => 'nullable|numeric|min:0',
            'items.*.height_cm' => 'nullable|numeric|min:0',
            'items.*.cbm' => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($order, $data) {
            $existing = $order->items()->get()->keyBy('id');
            $keep = [];

            foreach (array_values($data['items']) as $i => $row) {
                $specs = collect($row['specifications'] ?? [])
                    ->map(fn ($s) => ['label' => trim((string) ($s['label'] ?? '')), 'value' => trim((string) ($s['value'] ?? ''))])
                    ->filter(fn ($s) => $s['label'] !== '' || $s['value'] !== '')
                    ->values()->all();

                $cbm = $row['cbm'] ?? null;
                if ($cbm === null && !empty($row['length_cm']) && !empty($row['width_cm']) && !empty($row['height_cm'])) {
                    $cbm = round($row['length_cm'] * $row['width_cm'] * $row['height_cm'] / 1_000_000, 4);
                }

                $attrs = [
                    'sort_order' => $i,
                    'name' => $row['name'],
                    'model' => $row['model'] ?? null,
                    'description' => $row['description'] ?? null,
                    'qty' => $row['qty'],
                    'unit_price_inr' => $row['unit_price_inr'],
                    'specifications' => $specs,
                    'spec_notes' => $row['spec_notes'] ?? null,
                    'packing_charge_inr' => $row['packing_charge_inr'] ?? 0,
                    'net_weight_kg' => $row['net_weight_kg'] ?? null,
                    'gross_weight_kg' => $row['gross_weight_kg'] ?? null,
                    'length_cm' => $row['length_cm'] ?? null,
                    'width_cm' => $row['width_cm'] ?? null,
                    'height_cm' => $row['height_cm'] ?? null,
                    'cbm' => $cbm,
                ];

                $id = $row['id'] ?? null;
                if ($id && $existing->has($id)) {
                    $existing[$id]->update($attrs);
                    $keep[] = (int) $id;
                } else {
                    $keep[] = $order->items()->create($attrs)->id;
                }
            }

            // Removed machines: delete their images through Eloquent so the files go too
            foreach ($existing->except($keep) as $gone) {
                $gone->documents()->get()->each->delete();
                $gone->delete();
            }
        });

        $order->forceFill(['updated_by' => $request->user()->id])->save();

        return response()->json($this->payload($order));
    }

    // ── Supplier payments ─────────────────────────────────────────────────

    private function paymentRules(): array
    {
        return [
            'kind' => ['required', Rule::in(ImportPayment::KINDS)],
            'paid_on' => 'required|date',
            'amount_inr' => 'required|numeric|min:0.01',
            'rate' => 'required|numeric|min:0.0001|max:1000',
            'amount_lkr' => 'nullable|numeric|min:0',
            'method' => ['required', Rule::in(ImportPayment::METHODS)],
            'bank_name' => 'nullable|string|max:255',
            'from_account' => 'nullable|string|max:100',
            'reference_no' => 'nullable|string|max:150',
            'bank_charges_lkr' => 'nullable|numeric|min:0',
            'description' => 'nullable|string|max:5000',
        ];
    }

    private function paymentAttrs(array $data): array
    {
        $data['amount_lkr'] = $data['amount_lkr'] ?? round($data['amount_inr'] * $data['rate'], 2);
        $data['bank_charges_lkr'] = $data['bank_charges_lkr'] ?? 0;

        return $data;
    }

    public function storePayment(Request $request, ImportOrder $order): JsonResponse
    {
        $data = $this->paymentAttrs($request->validate($this->paymentRules()));
        $payment = $order->payments()->create($data + ['created_by' => $request->user()->id]);
        $order->refreshStage();

        return response()->json($payment, 201);
    }

    public function updatePayment(Request $request, ImportPayment $payment): JsonResponse
    {
        $data = $this->paymentAttrs($request->validate($this->paymentRules()));
        $payment->update($data);
        $payment->order->refreshStage();

        return response()->json($payment);
    }

    public function destroyPayment(ImportPayment $payment): JsonResponse
    {
        $order = $payment->order;
        DB::transaction(function () use ($payment) {
            $payment->documents()->get()->each->delete();
            $payment->delete();
        });
        $order->refreshStage();

        return response()->json(['message' => 'Payment deleted.']);
    }

    // ── Documents ─────────────────────────────────────────────────────────

    public function storeDocument(Request $request, ImportOrder $order): JsonResponse
    {
        $data = $request->validate([
            'file' => 'required|file|max:20480|mimes:pdf,jpg,jpeg,png,webp,gif,heic,doc,docx,xls,xlsx,csv,txt,zip',
            'category' => ['required', Rule::in(ImportDocument::CATEGORIES)],
            'item_id' => ['nullable', 'integer', Rule::exists('import_order_items', 'id')->where('order_id', $order->id)],
            'payment_id' => ['nullable', 'integer', Rule::exists('import_payments', 'id')->where('order_id', $order->id)],
        ]);

        $file = $data['file'];
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $path = $file->storeAs('imports/' . $order->id, Str::random(40) . '.' . $ext, ImportDocument::DISK);

        $doc = $order->documents()->create([
            'item_id' => $data['item_id'] ?? null,
            'payment_id' => $data['payment_id'] ?? null,
            'category' => $data['category'],
            'file_path' => $path,
            'file_name' => mb_substr($file->getClientOriginalName() ?: ('document.' . $ext), 0, 255),
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
            'uploaded_by' => $request->user()->id,
        ]);

        return response()->json($doc, 201);
    }

    public function file(Request $request, ImportDocument $document)
    {
        $disk = Storage::disk(ImportDocument::DISK);
        abort_unless($disk->exists($document->file_path), 404);

        $disposition = $request->boolean('download') ? 'attachment' : 'inline';
        $name = str_replace(['"', "\r", "\n"], '', $document->file_name);

        return response($disk->get($document->file_path), 200, [
            'Content-Type' => $document->mime ?: 'application/octet-stream',
            'Content-Disposition' => $disposition . '; filename="' . $name . '"',
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroyDocument(ImportDocument $document): JsonResponse
    {
        $document->delete();

        return response()->json(['message' => 'Document deleted.']);
    }

    // ── Tracking updates ──────────────────────────────────────────────────

    public function storeEvent(Request $request, ImportOrder $order): JsonResponse
    {
        $data = $request->validate([
            'status' => 'required|string|max:60',
            'event_at' => 'required|date',
            'location' => 'nullable|string|max:150',
            'description' => 'nullable|string|max:2000',
        ]);
        $event = $order->events()->create($data + ['created_by' => $request->user()->id]);

        return response()->json($event->load('creator:id,name'), 201);
    }

    public function destroyEvent(ImportEvent $event): JsonResponse
    {
        $event->delete();

        return response()->json(['message' => 'Update removed.']);
    }

    // ── Helpers ───────────────────────────────────────────────────────────

    private function payload(ImportOrder $order): array
    {
        $order = $order->fresh([
            'supplier', 'items.documents', 'payments.documents', 'payments.creator:id,name',
            'documents', 'events.creator:id,name', 'creator:id,name',
        ]);

        return [
            'order' => $order,
            'milestones' => $order->milestoneDates(),
            'summary' => ImportCosting::summarize($order),
        ];
    }

    private function orderRules(): array
    {
        $date = 'sometimes|nullable|date';
        $money = 'sometimes|nullable|numeric|min:0|max:9999999999999';
        $str = 'sometimes|nullable|string|max:255';
        $text = 'sometimes|nullable|string|max:10000';

        return [
            'po_at' => 'sometimes|required|date',
            'supplier_id' => 'sometimes|required|exists:import_suppliers,id',
            'supplier_ref' => 'sometimes|nullable|string|max:100',
            'proforma_date' => $date,
            'rate_inr_lkr' => 'sometimes|required|numeric|min:0.0001|max:1000',
            'rate_date' => $date,
            'rate_source' => 'sometimes|in:live,saved,market,manual',
            'payment_terms' => 'sometimes|in:full,advance_balance',
            'advance_percent' => 'sometimes|nullable|numeric|min:0|max:100',
            'cancelled' => 'sometimes|boolean',
            'notes' => $text,

            'spec_notes' => $text,
            'packed_on' => $date,
            'packing_notes' => $text,

            'transport_route' => 'sometimes|nullable|in:ahmedabad_chennai,mundra_port,other',
            'transport_from' => 'sometimes|nullable|string|max:100',
            'transport_to' => 'sometimes|nullable|string|max:100',
            'transporter_name' => $str,
            'transport_mode' => 'sometimes|nullable|string|max:60',
            'transport_contact' => 'sometimes|nullable|string|max:100',
            'tracking_no' => 'sometimes|nullable|string|max:100',
            'tracking_url' => 'sometimes|nullable|url:http,https|max:500',
            'transport_weight_kg' => $money,
            'dispatched_on' => $date,
            'transport_amount_inr' => $money,
            'transport_rate' => 'sometimes|nullable|numeric|min:0.0001|max:1000',
            'transport_paid_on' => $date,
            'transport_payment_ref' => 'sometimes|nullable|string|max:150',
            'transport_notes' => $text,

            'port_name' => 'sometimes|nullable|string|max:60',
            'port_agent' => $str,
            'port_arrived_on' => $date,
            'port_collected_on' => $date,
            'port_charge_inr' => $money,
            'port_rate' => 'sometimes|nullable|numeric|min:0.0001|max:1000',
            'port_notes' => $text,

            'cargo_agent' => $str,
            'cargo_mode' => 'sometimes|nullable|in:sea,air',
            'cargo_ref' => 'sometimes|nullable|string|max:100',
            'cargo_shipped_on' => $date,
            'cargo_arrived_on' => $date,
            'cargo_cleared_on' => $date,
            'cargo_weight_kg' => $money,
            'cargo_rate_per_kg' => $money,
            'cargo_clearance_charge' => $money,
            'cargo_other_charges' => $money,
            'cargo_notes' => $text,

            'forklift_charge' => $money,
            'forklift_details' => $str,
            'forklift_paid_on' => $date,
            'local_transport_charge' => $money,
            'local_transport_details' => $str,
            'local_transport_paid_on' => $date,
            'delivered_on' => $date,
            'delivered_to' => $str,
            'delivery_notes' => $text,

            'allocation_basis' => ['sometimes', Rule::in(ImportCosting::BASES)],
        ];
    }
}
