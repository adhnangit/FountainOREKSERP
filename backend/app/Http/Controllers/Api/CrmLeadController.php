<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\CrmActivity;
use App\Models\CrmBrochure;
use App\Models\CrmLead;
use App\Models\CrmLookup;
use App\Models\CrmQuotationTemplate;
use App\Models\Customer;
use App\Models\District;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\BranchContextService;
use App\Services\CrmReminderService;
use App\Services\NumberGeneratorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CrmLeadController extends Controller
{
    public const STAGE_LABELS = [
        'new' => 'New', 'contacted' => 'Contacted', 'brochure_sent' => 'Brochure Sent',
        'quotation_sent' => 'Quotation Sent', 'meeting_scheduled' => 'Meeting',
        'demonstration' => 'Demonstration', 'negotiation' => 'Negotiation', 'won' => 'Won', 'lost' => 'Lost',
    ];

    public const WA_DEFAULTS = [
        'crm_wa_brochure' => "Hello {name}, thank you for your interest in {company}! 🙏\n\nPlease find our product brochure here:\n{link}\n\nFeel free to reply with any questions.\n— {sales_person}",
        'crm_wa_quotation' => "Dear {name},\n\nPlease find your quotation {quotation_no} from {company}:\n{link}\n\nTotal: {total}\nValid until: {valid_until}\n\nWe'd be happy to arrange a demonstration at your convenience.\n— {sales_person}",
        'crm_wa_followup' => "Hello {name}, this is {sales_person} from {company}. Just following up on your enquiry — is there anything I can help you with?",
    ];

    public function __construct(
        private CrmReminderService $reminders,
        private BranchContextService $branchContext,
    ) {}

    /** Everything the CRM screens need for dropdowns, in one round-trip. */
    public function meta(Request $request): JsonResponse
    {
        $lookups = CrmLookup::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'type', 'name', 'color']);

        $wa = [];
        foreach (self::WA_DEFAULTS as $key => $default) {
            $wa[$key] = SystemSetting::get($key, null, $default);
        }

        return response()->json([
            'stages' => collect(CrmLead::STAGES)->map(fn ($s) => ['key' => $s, 'label' => self::STAGE_LABELS[$s]])->values(),
            'business_types' => $lookups->where('type', 'business_type')->values(),
            'lead_sources' => $lookups->where('type', 'lead_source')->values(),
            'users' => self::usersWithColors(),
            'staff' => $request->user()->can('crm.settings.manage') ? self::staffWithColors() : [],
            'districts' => District::where('is_active', true)->orderBy('name')->with(['cities' => fn ($q) => $q->orderBy('name')])->get()
                ->map(fn ($d) => ['name' => $d->name, 'cities' => $d->cities->pluck('name')]),
            'brochures' => CrmBrochure::where('is_active', true)->orderBy('name')->get(),
            'templates' => CrmQuotationTemplate::where('is_active', true)->orderBy('name')->get(['id', 'name', 'machine_type', 'title', 'cover_image']),
            'whatsapp' => $wa,
            'company' => [
                'name' => SystemSetting::get('company_name', null, config('app.name')),
                'phone' => SystemSetting::get('company_phone'),
                // Where demonstrations happen — customers come to us.
                'address' => collect([SystemSetting::get('company_address'), SystemSetting::get('city')])->filter()->implode(', '),
            ],
            'can' => [
                'view_all' => $request->user()->can('crm.view_all'),
                'manage' => $request->user()->can('crm.manage'),
                'delete' => $request->user()->can('crm.delete'),
                'settings' => $request->user()->can('crm.settings.manage'),
                'convert' => $request->user()->can('customers.create'),
            ],
            'me' => ['id' => $request->user()->id, 'name' => $request->user()->name],
        ]);
    }

    /** Distinct, fixed-order colours — every sales person gets their own. */
    public const REP_PALETTE = ['#2563eb', '#ea580c', '#059669', '#c026d3', '#d97706', '#0891b2', '#7c3aed', '#dc2626', '#65a30d', '#db2777', '#0f766e', '#4338ca'];

    /**
     * Who is on the sales team: the list chosen in CRM → Settings → Sales Team, or —
     * until that is saved — every active user whose role can manage leads.
     */
    public static function salesTeamIds(): \Illuminate\Support\Collection
    {
        $saved = SystemSetting::get('crm_sales_team');
        if ($saved !== null) {
            return collect(json_decode($saved, true) ?: [])->map(fn ($id) => (int) $id)->values();
        }

        return User::where('is_active', true)->permission('crm.manage')->pluck('id');
    }

    /**
     * The sales people the CRM shows — the team, plus anyone who still owns leads
     * (so those leads keep a name, colour and filter). in_team marks who can be
     * given new leads.
     */
    public static function usersWithColors()
    {
        $team = self::salesTeamIds();
        $owners = CrmLead::whereNotNull('assigned_to')->distinct()->pluck('assigned_to');

        $users = User::where(fn ($q) => $q->where('is_active', true)->whereIn('id', $team))
            ->orWhereIn('id', $owners)
            ->orderBy('name')->get(['id', 'name']);

        return self::colored($users, $team);
    }

    /** Every active user, for choosing the sales team in settings. */
    public static function staffWithColors()
    {
        return self::colored(User::where('is_active', true)->orderBy('name')->get(['id', 'name']), self::salesTeamIds());
    }

    private static function colored($users, \Illuminate\Support\Collection $team)
    {
        // Custom colour from settings, else a palette default by user-id order —
        // so a rep keeps the same colour when new users are added later.
        $custom = json_decode((string) SystemSetting::get('crm_rep_colors', null, '{}'), true) ?: [];
        $order = User::withTrashed()->orderBy('id')->pluck('id')->flip();

        return $users->map(fn ($u) => [
            'id' => $u->id,
            'name' => $u->name,
            'color' => $custom[$u->id] ?? self::REP_PALETTE[($order[$u->id] ?? 0) % count(self::REP_PALETTE)],
            'in_team' => $team->contains($u->id),
        ])->values();
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $q = $this->filtered($request, $user);

        if ($request->input('view') === 'board') {
            // Board shows every open lead plus anything closed in the last 30
            // days, so a just-won deal doesn't vanish the moment it's dropped.
            $leads = (clone $q)
                ->where(fn ($w) => $w->whereNotIn('stage', CrmLead::CLOSED_STAGES)
                    ->orWhere('updated_at', '>=', now()->subDays(30)))
                ->with('assignee:id,name')
                ->withProgress()
                ->orderByRaw('next_followup_at IS NULL, next_followup_at ASC')
                ->orderByDesc('id')
                ->limit(600)
                ->get();

            return response()->json(['leads' => $leads]);
        }

        $stats = [
            'total' => (clone $q)->count(),
            'open' => (clone $q)->whereNotIn('stage', CrmLead::CLOSED_STAGES)->count(),
            'won' => (clone $q)->where('stage', 'won')->count(),
            'lost' => (clone $q)->where('stage', 'lost')->count(),
            'pipeline_value' => (float) (clone $q)->whereNotIn('stage', CrmLead::CLOSED_STAGES)->sum('expected_value'),
            'overdue' => (clone $q)->whereNotIn('stage', CrmLead::CLOSED_STAGES)->where('next_followup_at', '<', now()->startOfDay())->count(),
            'due_today' => (clone $q)->whereNotIn('stage', CrmLead::CLOSED_STAGES)->whereBetween('next_followup_at', [now()->startOfDay(), now()->endOfDay()])->count(),
        ];

        match ($request->input('sort', 'latest')) {
            'followup' => $q->orderByRaw('next_followup_at IS NULL, next_followup_at ASC'),
            'value' => $q->orderByDesc('expected_value'),
            'name' => $q->orderBy('customer_name'),
            'oldest' => $q->orderBy('lead_date')->orderBy('id'),
            default => $q->orderByDesc('lead_date')->orderByDesc('id'),
        };

        $perPage = min(max((int) $request->input('per_page', 15), 1), 1000);

        return response()->json([
            'leads' => $q->with(['assignee:id,name', 'customer:id,code,name'])
                ->withProgress()
                ->paginate($perPage),
            'stats' => $stats,
        ]);
    }

    private function filtered(Request $request, User $user)
    {
        $q = CrmLead::query()->visibleTo($user);

        if ($s = trim((string) $request->input('search'))) {
            $key = CrmLead::phoneKey($s);
            $q->where(function ($w) use ($s, $key) {
                $w->where('customer_name', 'like', "%{$s}%")
                    ->orWhere('business_name', 'like', "%{$s}%")
                    ->orWhere('lead_code', 'like', "%{$s}%")
                    ->orWhere('contact_no', 'like', "%{$s}%")
                    ->orWhere('whatsapp_no', 'like', "%{$s}%")
                    ->orWhere('city', 'like', "%{$s}%");
                if ($key) {
                    $w->orWhere('contact_key', $key)->orWhere('whatsapp_key', $key);
                }
            });
        }

        foreach (['lead_source', 'district', 'machine_type', 'temperature', 'business_type'] as $f) {
            if ($v = $request->input($f)) {
                $q->whereIn($f, (array) explode(',', $v));
            }
        }

        if ($v = $request->input('stage')) {
            $q->whereIn('stage', explode(',', $v));
        }
        if ($v = $request->input('progress')) {
            $q->whereProgress(explode(',', $v));
        }

        if ($v = $request->input('assigned_to')) {
            $v === 'unassigned' ? $q->whereNull('assigned_to') : $q->where('assigned_to', $v);
        }

        match ($request->input('status')) {
            'open' => $q->whereNotIn('stage', CrmLead::CLOSED_STAGES),
            'won' => $q->where('stage', 'won'),
            'lost' => $q->where('stage', 'lost'),
            default => null,
        };

        match ($request->input('followup')) {
            'overdue' => $q->where('next_followup_at', '<', now()->startOfDay()),
            'today' => $q->whereBetween('next_followup_at', [now()->startOfDay(), now()->endOfDay()]),
            'week' => $q->whereBetween('next_followup_at', [now()->startOfDay(), now()->addDays(7)->endOfDay()]),
            'none' => $q->whereNull('next_followup_at')->whereNotIn('stage', CrmLead::CLOSED_STAGES),
            default => null,
        };

        if ($v = $request->input('date_from')) {
            $q->whereDate('lead_date', '>=', $v);
        }
        if ($v = $request->input('date_to')) {
            $q->whereDate('lead_date', '<=', $v);
        }

        return $q;
    }

    /** Warns about an existing lead with the same phone before a duplicate gets created. */
    public function checkDuplicate(Request $request): JsonResponse
    {
        $keys = array_filter([
            CrmLead::phoneKey($request->input('phone')),
            CrmLead::phoneKey($request->input('whatsapp')),
        ]);
        if (!$keys) {
            return response()->json(['matches' => []]);
        }

        $matches = CrmLead::query()
            ->where(fn ($w) => $w->whereIn('contact_key', $keys)->orWhereIn('whatsapp_key', $keys))
            ->when($request->input('exclude'), fn ($q, $id) => $q->where('id', '!=', $id))
            ->with('assignee:id,name')
            ->limit(5)
            ->get(['id', 'lead_code', 'customer_name', 'business_name', 'stage', 'assigned_to', 'lead_date', 'created_by']);

        // Don't leak other reps' leads beyond the fact that one exists.
        $user = $request->user();
        $matches = $matches->map(fn ($m) => [
            'id' => $m->id,
            'lead_code' => $m->lead_code,
            'customer_name' => $m->customer_name,
            'business_name' => $m->business_name,
            'stage' => $m->stage,
            'assignee' => $m->assignee?->name,
            'lead_date' => $m->lead_date?->format('Y-m-d'),
            'can_open' => $m->isVisibleTo($user),
        ]);

        return response()->json(['matches' => $matches]);
    }

    public function show(Request $request, CrmLead $lead): JsonResponse
    {
        abort_unless($lead->isVisibleTo($request->user()), 403);

        $lead->load([
            'assignee:id,name', 'creator:id,name', 'customer:id,code,name',
            'activities' => fn ($q) => $q->orderByDesc('scheduled_at')->orderByDesc('id'),
            'activities.assignee:id,name', 'activities.creator:id,name', 'activities.completer:id,name',
            'quotations' => fn ($q) => $q->orderByDesc('id'),
        ]);

        return response()->json($lead);
    }

    private function rules(bool $creating): array
    {
        $req = $creating ? 'required' : 'sometimes';

        return [
            'lead_date' => "{$req}|date",
            'customer_name' => "{$req}|string|max:255",
            'business_name' => 'nullable|string|max:255',
            'contact_no' => "{$req}|string|max:30",
            'whatsapp_no' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:1000',
            'district' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'business_type' => 'nullable|string|max:100',
            'remarks' => 'nullable|string|max:5000',
            'lead_source' => 'nullable|string|max:100',
            'source_detail' => 'nullable|string|max:255',
            'machine_type' => ['nullable', Rule::in(CrmLead::MACHINE_TYPES)],
            'interested_model' => 'nullable|string|max:255',
            'expected_value' => 'nullable|numeric|min:0',
            'temperature' => ['nullable', Rule::in(CrmLead::TEMPERATURES)],
            'assigned_to' => 'nullable|exists:users,id',
        ];
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules(true) + [
            'first_followup' => 'nullable|array',
            'first_followup.type' => ['required_with:first_followup', Rule::in(CrmActivity::SCHEDULABLE_TYPES)],
            'first_followup.scheduled_at' => 'required_with:first_followup|date',
            'first_followup.notes' => 'nullable|string|max:2000',
        ]);
        $user = $request->user();

        // Without view_all, a rep can only create leads they'll be able to see.
        if (!$user->can('crm.view_all')) {
            $data['assigned_to'] = $data['assigned_to'] ?? $user->id;
        }

        $first = $data['first_followup'] ?? null;
        unset($data['first_followup']);

        $lead = DB::transaction(function () use ($data, $first, $user) {
            $lead = CrmLead::create($data + [
                'created_by' => $user->id,
                'stage' => 'new',
                'temperature' => $data['temperature'] ?? 'warm',
                'expected_value' => $data['expected_value'] ?? 0,
            ]);

            $this->log($lead, 'note', 'Lead created' . ($lead->lead_source ? " · source: {$lead->lead_source}" : ''), $user->id);

            if ($first) {
                $a = $lead->activities()->create([
                    'type' => $first['type'],
                    'scheduled_at' => $first['scheduled_at'],
                    'notes' => $first['notes'] ?? null,
                    'assigned_to' => $lead->assigned_to,
                    'created_by' => $user->id,
                ]);
                $lead->refreshNextFollowup();
                $this->reminders->notifyIfDueToday($a, $user->id);
            }

            return $lead;
        });

        $this->reminders->notifyLeadAssigned($lead, $user->id);

        return response()->json($lead->fresh(['assignee:id,name']), 201);
    }

    public function update(Request $request, CrmLead $lead): JsonResponse
    {
        abort_unless($lead->isVisibleTo($request->user()), 403);
        $data = $request->validate($this->rules(false));

        $previousAssignee = $lead->assigned_to;
        $lead->update($data);

        if (array_key_exists('assigned_to', $data) && (int) $previousAssignee !== (int) $lead->assigned_to) {
            // Pending follow-ups that followed the lead's owner move with it.
            $lead->activities()->whereNull('completed_at')
                ->where(fn ($q) => $q->whereNull('assigned_to')->orWhere('assigned_to', $previousAssignee))
                ->update(['assigned_to' => $lead->assigned_to, 'reminder_sent_at' => null]);
            $this->log($lead, 'note', 'Reassigned to ' . ($lead->assignee?->name ?? 'nobody'), $request->user()->id);
            $this->reminders->notifyLeadAssigned($lead, $request->user()->id);
        }

        return response()->json($lead->fresh(['assignee:id,name', 'customer:id,code,name']));
    }

    public function destroy(Request $request, CrmLead $lead): JsonResponse
    {
        abort_unless($lead->isVisibleTo($request->user()), 403);
        $lead->delete();

        return response()->json(['message' => 'Lead deleted.']);
    }

    public function updateStage(Request $request, CrmLead $lead): JsonResponse
    {
        abort_unless($lead->isVisibleTo($request->user()), 403);
        $data = $request->validate([
            'stage' => ['required', Rule::in(CrmLead::STAGES)],
            'lost_reason' => 'nullable|required_if:stage,lost|string|max:255',
        ]);

        $from = $lead->stage;
        if ($from === $data['stage']) {
            return response()->json($lead);
        }

        $lead->stage = $data['stage'];
        $lead->won_at = $data['stage'] === 'won' ? now() : null;
        $lead->lost_at = $data['stage'] === 'lost' ? now() : null;
        $lead->lost_reason = $data['stage'] === 'lost' ? $data['lost_reason'] : null;
        $lead->save();

        $note = 'Stage changed: ' . self::STAGE_LABELS[$from] . ' → ' . self::STAGE_LABELS[$data['stage']];
        if ($data['stage'] === 'lost') {
            $note .= " ({$data['lost_reason']})";
        }
        $this->log($lead, 'stage', $note, $request->user()->id);

        return response()->json($lead->fresh(['assignee:id,name']));
    }

    /**
     * The client's follow-up checklist: brochure → quotation → meeting → demonstration.
     * Each step records when it happened, logs to the timeline, and nudges the
     * pipeline stage forward. Meetings and demos also become calendar follow-ups
     * so they get due-day reminders.
     */
    public function updateStep(Request $request, CrmLead $lead): JsonResponse
    {
        abort_unless($lead->isVisibleTo($request->user()), 403);
        $data = $request->validate([
            'step' => ['required', Rule::in(['brochure', 'quotation', 'meeting', 'demo', 'demo_done'])],
            'undo' => 'nullable|boolean',
            'at' => 'nullable|date',
            'location' => 'nullable|string|max:255',
            'demo_required' => 'nullable|boolean',
            'arrangements' => 'nullable|string|max:3000',
        ]);
        $uid = $request->user()->id;
        $undo = (bool) ($data['undo'] ?? false);
        $at = isset($data['at']) ? \Carbon\Carbon::parse($data['at']) : now();

        DB::transaction(function () use ($lead, $data, $uid, $undo, $at) {
            $stageBefore = $lead->stage;
            $retreatFrom = null; // the stage the cleared step had set, when it was cleared
            switch ($data['step']) {
                case 'brochure':
                    $lead->brochure_sent_at = $undo ? null : $at;
                    if (!$undo) {
                        $lead->advanceTo('brochure_sent');
                        $lead->last_contacted_at = now();
                    } else {
                        $retreatFrom = 'brochure_sent';
                    }
                    $this->log($lead, 'brochure', $undo ? 'Brochure step cleared' : 'Brochure marked as sent', $uid);
                    break;

                case 'quotation':
                    $lead->quotation_sent_at = $undo ? null : $at;
                    if (!$undo) {
                        $lead->advanceTo('quotation_sent');
                    } else {
                        $retreatFrom = 'quotation_sent';
                    }
                    $this->log($lead, 'quotation', $undo ? 'Quotation step cleared' : 'Quotation marked as sent', $uid);
                    break;

                case 'meeting':
                    if ($undo) {
                        $lead->meeting_at = null;
                        $lead->meeting_location = null;
                        $lead->activities()->where('type', 'meeting')->whereNull('completed_at')->delete();
                        $this->log($lead, 'note', 'Meeting cancelled', $uid);
                        $retreatFrom = 'meeting_scheduled';
                    } else {
                        abort_unless(isset($data['at']), 422, 'Choose the meeting date and time.');
                        $lead->meeting_at = $at;
                        $lead->meeting_location = $data['location'] ?? null;
                        $lead->advanceTo('meeting_scheduled');
                        $this->upsertPendingActivity($lead, 'meeting', $at, $data['location'] ?? null, $uid);
                        $loc = $data['location'] ?? '';
                        $where = preg_match('~^https?://~i', $loc) ? " (online: {$loc})"
                            : ($loc === 'Phone call' ? ' (phone call)' : ($loc !== '' ? " at {$loc}" : ''));
                        $this->log($lead, 'note', 'Meeting scheduled for ' . $at->format('d M Y, g:i A') . $where, $uid);
                    }
                    break;

                case 'demo':
                    if ($undo || array_key_exists('demo_required', $data) && !$data['demo_required']) {
                        $lead->demo_required = false;
                        $lead->demo_at = null;
                        $lead->demo_location = null;
                        $lead->demo_arrangements = null;
                        $lead->activities()->where('type', 'demo')->whereNull('completed_at')->delete();
                        $this->log($lead, 'note', 'Demonstration not required', $uid);
                        $retreatFrom = 'demonstration';
                    } else {
                        $lead->demo_required = true;
                        $lead->demo_location = $data['location'] ?? $lead->demo_location;
                        $lead->demo_arrangements = $data['arrangements'] ?? $lead->demo_arrangements;
                        if (isset($data['at'])) {
                            $lead->demo_at = $at;
                            $lead->advanceTo('demonstration');
                            $notes = trim(($lead->demo_location ? "Location: {$lead->demo_location}\n" : '') . ($lead->demo_arrangements ? "Arrangements: {$lead->demo_arrangements}" : ''));
                            $this->upsertPendingActivity($lead, 'demo', $at, $notes ?: null, $uid);
                            $this->log($lead, 'note', 'Demonstration scheduled for ' . $at->format('d M Y, g:i A') . ($lead->demo_location ? " at {$lead->demo_location}" : ''), $uid);
                        } else {
                            $this->log($lead, 'note', 'Demonstration details updated', $uid);
                        }
                    }
                    break;

                case 'demo_done':
                    $lead->demo_done_at = $undo ? null : $at;
                    if (!$undo) {
                        $lead->demo_required = true;
                        $lead->advanceTo('demonstration');
                        $lead->activities()->where('type', 'demo')->whereNull('completed_at')
                            ->update(['completed_at' => now(), 'completed_by' => $uid, 'outcome' => 'completed']);
                    } else {
                        // Reopen the demo follow-up that "done" closed, so the calendar matches again.
                        $lead->activities()->where('type', 'demo')->where('is_system', false)
                            ->whereNotNull('completed_at')->where('outcome', 'completed')
                            ->latest('completed_at')->limit(1)
                            ->update(['completed_at' => null, 'completed_by' => null, 'outcome' => null]);
                        $retreatFrom = 'demonstration';
                    }
                    $this->log($lead, 'note', $undo ? 'Demonstration completion cleared' : 'Demonstration completed', $uid);
                    break;
            }

            if ($retreatFrom && ($to = $lead->retreatFrom($retreatFrom))) {
                $this->log($lead, 'stage', 'Stage moved back (step undone): ' . self::STAGE_LABELS[$stageBefore] . ' → ' . self::STAGE_LABELS[$to], $uid);
            }

            $lead->save();
            $lead->refreshNextFollowup();
        });

        return response()->json($lead->fresh(['assignee:id,name']));
    }

    /** Records that a brochure was shared on WhatsApp (the browser opens wa.me itself). */
    public function sendBrochure(Request $request, CrmLead $lead): JsonResponse
    {
        abort_unless($lead->isVisibleTo($request->user()), 403);
        $data = $request->validate(['brochure_id' => 'required|exists:crm_brochures,id']);
        $brochure = CrmBrochure::findOrFail($data['brochure_id']);

        $lead->brochure_sent_at = now();
        $lead->last_contacted_at = now();
        $lead->advanceTo('brochure_sent');
        $lead->save();

        $this->log($lead, 'brochure', "Brochure \"{$brochure->name}\" sent via WhatsApp", $request->user()->id);

        return response()->json($lead->fresh(['assignee:id,name']));
    }

    /** Turns a won lead into a real Customer (with its AR sub-ledger account). */
    public function convert(Request $request, CrmLead $lead, NumberGeneratorService $numbers, AccountingService $accounting): JsonResponse
    {
        abort_unless($lead->isVisibleTo($request->user()), 403);
        abort_unless($request->user()->can('customers.create'), 403, 'You need permission to create customers.');
        abort_if($lead->customer_id, 422, 'This lead is already linked to a customer.');

        $data = $request->validate(['branch_id' => 'nullable|exists:branches,id']);
        $branchId = $data['branch_id']
            ?? $this->branchContext->getBranchId()
            ?? $request->user()->default_branch_id
            ?? Branch::where('is_active', true)->orderByDesc('is_head_office')->value('id');
        abort_unless($branchId, 422, 'Select a branch for the new customer.');

        $customer = DB::transaction(function () use ($lead, $branchId, $numbers, $accounting, $request) {
            $customer = Customer::create([
                'branch_id' => $branchId,
                'code' => $numbers->customerCode(),
                'name' => $lead->business_name ?: $lead->customer_name,
                'company' => $lead->business_name,
                'contact_person' => $lead->customer_name,
                'type' => 'other',
                'phone' => $lead->contact_no,
                'phone2' => $lead->whatsapp_no,
                'email' => $lead->email,
                'address' => $lead->address,
                'city' => $lead->city ?: ($lead->district ?: '-'),
                'district' => $lead->district ?: '-',
                'assigned_user_id' => $lead->assigned_to,
                'notes' => trim("Converted from CRM lead {$lead->lead_code}. " . ($lead->remarks ?? '')),
                'is_active' => true,
            ]);
            $accounting->ensureCustomerAccount($customer);

            $lead->customer_id = $customer->id;
            if ($lead->stage !== 'won') {
                $lead->stage = 'won';
                $lead->won_at = now();
                $lead->lost_at = null;
                $lead->lost_reason = null;
            }
            $lead->save();
            $this->log($lead, 'stage', "Converted to customer {$customer->code}", $request->user()->id);

            return $customer;
        }, 5);

        return response()->json(['customer' => $customer, 'lead' => $lead->fresh(['assignee:id,name', 'customer:id,code,name'])]);
    }

    private function upsertPendingActivity(CrmLead $lead, string $type, \Carbon\Carbon $at, ?string $notes, int $uid): void
    {
        $existing = $lead->activities()->where('type', $type)->whereNull('completed_at')->first();
        if ($existing) {
            $existing->update(['scheduled_at' => $at, 'notes' => $notes, 'reminder_sent_at' => null]);
            $a = $existing;
        } else {
            $a = $lead->activities()->create([
                'type' => $type,
                'scheduled_at' => $at,
                'notes' => $notes,
                'assigned_to' => $lead->assigned_to,
                'created_by' => $uid,
            ]);
        }
        $this->reminders->notifyIfDueToday($a, $uid);
    }

    /** A timeline entry — completed the moment it's written. */
    private function log(CrmLead $lead, string $type, string $title, int $uid): CrmActivity
    {
        return $lead->activities()->create([
            'type' => $type,
            'title' => $title,
            'scheduled_at' => now(),
            'completed_at' => now(),
            'is_system' => true,
            'created_by' => $uid,
            'completed_by' => $uid,
        ]);
    }
}
