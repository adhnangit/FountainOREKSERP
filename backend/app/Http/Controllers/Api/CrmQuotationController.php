<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CrmLead;
use App\Models\CrmQuotation;
use App\Models\CrmQuotationTemplate;
use App\Support\CrmMedia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CrmQuotationController extends Controller
{
    // ── Quotations ─────────────────────────────────────────────────────────

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $q = CrmQuotation::query()
            ->whereHas('lead', fn ($l) => $l->visibleTo($user))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->lead_id, fn ($q, $id) => $q->where('lead_id', $id))
            ->when($request->search, function ($q, $s) {
                $q->where(fn ($w) => $w->where('quotation_no', 'like', "%{$s}%")
                    ->orWhere('title', 'like', "%{$s}%")
                    ->orWhereHas('lead', fn ($l) => $l->where('customer_name', 'like', "%{$s}%")->orWhere('business_name', 'like', "%{$s}%")));
            });

        $stats = [
            'total' => (clone $q)->count(),
            'draft' => (clone $q)->where('status', 'draft')->count(),
            'sent' => (clone $q)->where('status', 'sent')->count(),
            'accepted' => (clone $q)->where('status', 'accepted')->count(),
            'sent_value' => (float) (clone $q)->whereIn('status', ['sent', 'accepted'])->sum('total'),
            'accepted_value' => (float) (clone $q)->where('status', 'accepted')->sum('total'),
        ];

        $rows = $q->with(['lead:id,lead_code,customer_name,business_name,contact_no,whatsapp_no,assigned_to', 'creator:id,name'])
            ->orderByDesc('id')
            ->paginate(min((int) $request->input('per_page', 15), 200));

        return response()->json(['quotations' => $rows, 'stats' => $stats]);
    }

    public function show(Request $request, CrmQuotation $quotation): JsonResponse
    {
        $quotation->load(['items', 'lead.assignee:id,name', 'creator:id,name']);
        abort_unless($quotation->lead && $quotation->lead->isVisibleTo($request->user()), 403);

        return response()->json($quotation);
    }

    private function rules(): array
    {
        return [
            'lead_id' => 'required|exists:crm_leads,id',
            'template_id' => 'nullable|exists:crm_quotation_templates,id',
            'quotation_date' => 'required|date',
            'valid_until' => 'nullable|date|after_or_equal:quotation_date',
            'title' => 'required|string|max:255',
            'cover_image' => 'nullable|string|max:255',
            'intro_text' => 'nullable|string|max:5000',
            'terms_text' => 'nullable|string|max:10000',
            'footer_text' => 'nullable|string|max:2000',
            'discount' => 'nullable|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.description' => 'required|string|max:255',
            'items.*.specs' => 'nullable|string|max:3000',
            'items.*.image' => 'nullable|string|max:255',
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
        ];
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());
        $lead = CrmLead::findOrFail($data['lead_id']);
        abort_unless($lead->isVisibleTo($request->user()), 403);

        $quotation = DB::transaction(function () use ($data, $request) {
            $q = CrmQuotation::create($this->header($data) + [
                'lead_id' => $data['lead_id'],
                'status' => 'draft',
                'created_by' => $request->user()->id,
            ]);
            $this->syncItems($q, $data);

            return $q;
        });

        return response()->json($quotation->fresh(['items']), 201);
    }

    public function update(Request $request, CrmQuotation $quotation): JsonResponse
    {
        abort_unless($quotation->lead && $quotation->lead->isVisibleTo($request->user()), 403);
        $data = $request->validate($this->rules());

        DB::transaction(function () use ($quotation, $data) {
            $quotation->update($this->header($data) + ['lead_id' => $data['lead_id']]);
            $this->syncItems($quotation, $data);
        });

        return response()->json($quotation->fresh(['items']));
    }

    public function destroy(Request $request, CrmQuotation $quotation): JsonResponse
    {
        abort_unless($quotation->lead && $quotation->lead->isVisibleTo($request->user()), 403);
        $quotation->delete();

        return response()->json(['message' => 'Quotation deleted.']);
    }

    /** Called right after the browser hands the share link to WhatsApp. */
    public function markSent(Request $request, CrmQuotation $quotation): JsonResponse
    {
        $lead = $quotation->lead;
        abort_unless($lead && $lead->isVisibleTo($request->user()), 403);
        $channel = $request->input('channel') === 'download' ? 'shared as PDF' : 'sent via WhatsApp';

        DB::transaction(function () use ($quotation, $lead, $request, $channel) {
            if ($quotation->status === 'draft') {
                $quotation->update(['status' => 'sent', 'sent_at' => now()]);
            }
            $lead->quotation_sent_at = now();
            $lead->last_contacted_at = now();
            $lead->advanceTo('quotation_sent');
            if ((float) $lead->expected_value <= 0) {
                $lead->expected_value = $quotation->total;
            }
            $lead->save();

            $lead->activities()->create([
                'type' => 'quotation',
                'title' => "Quotation {$quotation->quotation_no} {$channel} · Rs. " . number_format((float) $quotation->total, 2),
                'scheduled_at' => now(),
                'completed_at' => now(),
                'is_system' => true,
                'created_by' => $request->user()->id,
                'completed_by' => $request->user()->id,
            ]);
        });

        return response()->json($quotation->fresh());
    }

    public function updateStatus(Request $request, CrmQuotation $quotation): JsonResponse
    {
        $lead = $quotation->lead;
        abort_unless($lead && $lead->isVisibleTo($request->user()), 403);
        $data = $request->validate(['status' => ['required', Rule::in(CrmQuotation::STATUSES)]]);

        $quotation->update(['status' => $data['status'], 'sent_at' => $quotation->sent_at ?? ($data['status'] !== 'draft' ? now() : null)]);

        if ($data['status'] === 'accepted') {
            $lead->expected_value = $quotation->total;
            $lead->advanceTo('negotiation');
            $lead->save();
        }
        $lead->activities()->create([
            'type' => 'quotation',
            'title' => "Quotation {$quotation->quotation_no} marked {$data['status']}",
            'scheduled_at' => now(),
            'completed_at' => now(),
            'is_system' => true,
            'created_by' => $request->user()->id,
            'completed_by' => $request->user()->id,
        ]);

        return response()->json($quotation->fresh());
    }

    private function header(array $data): array
    {
        $discount = (float) ($data['discount'] ?? 0);
        $subtotal = collect($data['items'])->sum(fn ($i) => round((float) $i['qty'] * (float) $i['unit_price'], 2));

        return [
            'template_id' => $data['template_id'] ?? null,
            'quotation_date' => $data['quotation_date'],
            'valid_until' => $data['valid_until'] ?? null,
            'title' => $data['title'],
            'cover_image' => CrmMedia::isValidPath($data['cover_image'] ?? null) ? $data['cover_image'] : null,
            'intro_text' => $data['intro_text'] ?? null,
            'terms_text' => $data['terms_text'] ?? null,
            'footer_text' => $data['footer_text'] ?? null,
            'subtotal' => $subtotal,
            'discount' => min($discount, $subtotal),
            'total' => max(0, $subtotal - $discount),
        ];
    }

    private function syncItems(CrmQuotation $q, array $data): void
    {
        $q->items()->delete();
        foreach (array_values($data['items']) as $i => $item) {
            $q->items()->create([
                'description' => $item['description'],
                'specs' => $item['specs'] ?? null,
                'image' => CrmMedia::isValidPath($item['image'] ?? null) ? $item['image'] : null,
                'qty' => $item['qty'],
                'unit_price' => $item['unit_price'],
                'line_total' => round((float) $item['qty'] * (float) $item['unit_price'], 2),
                'sort_order' => $i,
            ]);
        }
    }

    // ── Templates ──────────────────────────────────────────────────────────

    /**
     * Active products for the quotation item picker: name, price and machine
     * specifications only (no cost or stock), so CRM users need no inventory access.
     */
    public function products(): JsonResponse
    {
        return response()->json(
            \App\Models\Product::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->limit(2000)
                ->get(['id', 'name', 'code', 'sku', 'unit', 'selling_price', 'specifications'])
        );
    }

    public function templates(Request $request): JsonResponse
    {
        return response()->json(
            CrmQuotationTemplate::query()
                ->when(!$request->boolean('include_inactive'), fn ($q) => $q->where('is_active', true))
                ->orderBy('name')->get()
                ->map(fn ($t) => $this->withItemUrls($t))
        );
    }

    public function showTemplate(CrmQuotationTemplate $template): JsonResponse
    {
        return response()->json($this->withItemUrls($template));
    }

    private function templateRules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'machine_type' => ['nullable', Rule::in(CrmLead::MACHINE_TYPES)],
            'title' => 'required|string|max:255',
            'cover_image' => 'nullable|string|max:255',
            'intro_text' => 'nullable|string|max:5000',
            'terms_text' => 'nullable|string|max:10000',
            'footer_text' => 'nullable|string|max:2000',
            'validity_days' => 'nullable|integer|min:1|max:365',
            'is_active' => 'nullable|boolean',
            'items' => 'nullable|array',
            'items.*.description' => 'required|string|max:255',
            'items.*.specs' => 'nullable|string|max:3000',
            'items.*.image' => 'nullable|string|max:255',
            'items.*.qty' => 'nullable|numeric|min:0',
            'items.*.unit_price' => 'nullable|numeric|min:0',
        ];
    }

    private function cleanTemplate(array $data): array
    {
        $data['cover_image'] = CrmMedia::isValidPath($data['cover_image'] ?? null) ? $data['cover_image'] : null;
        $data['items'] = collect($data['items'] ?? [])->map(fn ($i) => [
            'description' => $i['description'],
            'specs' => $i['specs'] ?? null,
            'image' => CrmMedia::isValidPath($i['image'] ?? null) ? $i['image'] : null,
            'qty' => (float) ($i['qty'] ?? 1) ?: 1,
            'unit_price' => (float) ($i['unit_price'] ?? 0),
        ])->values()->all();
        $data['validity_days'] = $data['validity_days'] ?? 14;
        $data['is_active'] = $data['is_active'] ?? true;

        return $data;
    }

    public function storeTemplate(Request $request): JsonResponse
    {
        $t = CrmQuotationTemplate::create($this->cleanTemplate($request->validate($this->templateRules())));

        return response()->json($this->withItemUrls($t), 201);
    }

    public function updateTemplate(Request $request, CrmQuotationTemplate $template): JsonResponse
    {
        $template->update($this->cleanTemplate($request->validate($this->templateRules())));

        return response()->json($this->withItemUrls($template->fresh()));
    }

    public function destroyTemplate(CrmQuotationTemplate $template): JsonResponse
    {
        $template->delete();

        return response()->json(['message' => 'Template deleted.']);
    }

    private function withItemUrls(CrmQuotationTemplate $t): array
    {
        $arr = $t->toArray();
        $arr['items'] = collect($t->items ?? [])->map(fn ($i) => $i + ['image_url' => CrmMedia::url($i['image'] ?? null)])->values()->all();

        return $arr;
    }

    // ── Media ──────────────────────────────────────────────────────────────

    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate(['image' => 'required|file|max:5120|mimes:jpg,jpeg,png,webp,gif']);
        $path = CrmMedia::store($request->file('image'));

        return response()->json(['path' => $path, 'url' => CrmMedia::url($path)], 201);
    }
}
