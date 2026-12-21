<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CrmActivity;
use App\Models\CrmLead;
use App\Services\CrmReminderService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CrmActivityController extends Controller
{
    public const OUTCOMES = [
        'interested', 'very_interested', 'not_interested', 'no_answer', 'call_back',
        'wants_quotation', 'wants_demo', 'negotiating', 'completed', 'rescheduled',
    ];

    private const LEAD_COLUMNS = 'lead:id,lead_code,customer_name,business_name,contact_no,whatsapp_no,district,city,stage,temperature,assigned_to,created_by,machine_type';

    public function __construct(private CrmReminderService $reminders) {}

    /** Scheduled follow-ups (not system log entries) in a date range — feeds the calendar. */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'start' => 'required|date',
            'end' => 'required|date|after_or_equal:start',
        ]);

        $q = $this->visibleQuery($request)
            ->whereBetween('scheduled_at', [
                Carbon::parse($request->start)->startOfDay(),
                Carbon::parse($request->end)->endOfDay(),
            ])
            ->when($request->type, fn ($q, $t) => $q->whereIn('type', explode(',', $t)))
            ->when($request->assigned_to, fn ($q, $u) => $q->where('assigned_to', $u))
            ->when($request->status === 'pending', fn ($q) => $q->whereNull('completed_at'))
            ->when($request->status === 'done', fn ($q) => $q->whereNotNull('completed_at'));

        return response()->json($q->with([self::LEAD_COLUMNS, 'assignee:id,name'])->orderBy('scheduled_at')->limit(2000)->get());
    }

    /**
     * Today's / overdue / upcoming follow-ups for the signed-in user (or the
     * whole team with ?scope=all and crm.view_all) — powers the CRM dashboard
     * and the main dashboard's "follow-ups due" widget.
     */
    public function agenda(Request $request): JsonResponse
    {
        $user = $request->user();
        $all = $request->input('scope') === 'all' && $user->can('crm.view_all');

        $base = CrmActivity::query()
            ->where('is_system', false)
            ->whereNull('completed_at')
            ->whereHas('lead', fn ($q) => $q->whereNotIn('stage', CrmLead::CLOSED_STAGES))
            ->when(!$all, fn ($q) => $q->where(function ($w) use ($user) {
                $w->where('assigned_to', $user->id)
                    ->orWhere(fn ($x) => $x->whereNull('assigned_to')->whereHas('lead', fn ($l) => $l->where('assigned_to', $user->id)->orWhere('created_by', $user->id)));
            }));

        $with = [self::LEAD_COLUMNS, 'assignee:id,name'];
        $start = now()->startOfDay();
        $end = now()->endOfDay();

        return response()->json([
            'overdue' => (clone $base)->where('scheduled_at', '<', $start)->with($with)->orderBy('scheduled_at')->limit(50)->get(),
            'today' => (clone $base)->whereBetween('scheduled_at', [$start, $end])->with($with)->orderBy('scheduled_at')->limit(100)->get(),
            'upcoming' => (clone $base)->whereBetween('scheduled_at', [$end->copy()->addSecond(), now()->addDays(7)->endOfDay()])->with($with)->orderBy('scheduled_at')->limit(50)->get(),
            'counts' => [
                'overdue' => (clone $base)->where('scheduled_at', '<', $start)->count(),
                'today' => (clone $base)->whereBetween('scheduled_at', [$start, $end])->count(),
                'upcoming' => (clone $base)->whereBetween('scheduled_at', [$end->copy()->addSecond(), now()->addDays(7)->endOfDay()])->count(),
            ],
            'scope' => $all ? 'all' : 'mine',
        ]);
    }

    /** Schedule a follow-up, or log a note (a note is completed on creation). */
    public function store(Request $request, CrmLead $lead): JsonResponse
    {
        abort_unless($lead->isVisibleTo($request->user()), 403);
        $data = $request->validate([
            'type' => ['required', Rule::in([...CrmActivity::SCHEDULABLE_TYPES, 'note'])],
            'scheduled_at' => 'required_unless:type,note|nullable|date',
            'title' => 'nullable|string|max:255',
            'notes' => 'nullable|required_if:type,note|string|max:5000',
            'assigned_to' => 'nullable|exists:users,id',
            'log_completed' => 'nullable|boolean', // record something that already happened
            'outcome' => ['nullable', Rule::in(self::OUTCOMES)],
        ]);
        $uid = $request->user()->id;
        $done = $data['type'] === 'note' || ($data['log_completed'] ?? false);

        $activity = DB::transaction(function () use ($lead, $data, $uid, $done) {
            $at = $data['scheduled_at'] ?? now();
            $a = $lead->activities()->create([
                'type' => $data['type'],
                'title' => $data['title'] ?? null,
                'scheduled_at' => $at,
                'notes' => $data['notes'] ?? null,
                'outcome' => $done ? ($data['outcome'] ?? null) : null,
                'assigned_to' => $data['assigned_to'] ?? $lead->assigned_to,
                'created_by' => $uid,
                'completed_at' => $done ? $at : null,
                'completed_by' => $done ? $uid : null,
            ]);

            if ($done && $data['type'] !== 'note') {
                $this->touchContacted($lead, $a);
            }
            $lead->refreshNextFollowup();

            return $a;
        });

        $this->reminders->notifyIfDueToday($activity, $uid);

        return response()->json($activity->load(['assignee:id,name', 'creator:id,name']), 201);
    }

    /** Edit / reschedule (also used by calendar drag-and-drop). */
    public function update(Request $request, CrmActivity $activity): JsonResponse
    {
        $activity->load('lead');
        abort_unless($activity->lead && $activity->lead->isVisibleTo($request->user()), 403);
        abort_if($activity->is_system, 422, 'Timeline log entries can\'t be edited.');

        $data = $request->validate([
            'type' => ['sometimes', Rule::in(CrmActivity::SCHEDULABLE_TYPES)],
            'scheduled_at' => 'sometimes|date',
            'title' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:5000',
            'assigned_to' => 'nullable|exists:users,id',
        ]);

        if (isset($data['scheduled_at']) && !Carbon::parse($data['scheduled_at'])->eq($activity->scheduled_at)) {
            $data['reminder_sent_at'] = null; // a moved follow-up gets reminded again on its new day
        }
        if (array_key_exists('assigned_to', $data) && (int) $data['assigned_to'] !== (int) $activity->assigned_to) {
            $data['reminder_sent_at'] = null;
        }

        $activity->update($data);
        $this->syncLeadStepDates($activity);
        $activity->lead->refreshNextFollowup();
        $this->reminders->notifyIfDueToday($activity->fresh('lead'), $request->user()->id);

        return response()->json($activity->fresh([self::LEAD_COLUMNS, 'assignee:id,name']));
    }

    /**
     * Mark a follow-up done with its outcome — and optionally chain the next
     * follow-up in the same step, so a lead is never left without one.
     */
    public function complete(Request $request, CrmActivity $activity): JsonResponse
    {
        $activity->load('lead');
        abort_unless($activity->lead && $activity->lead->isVisibleTo($request->user()), 403);

        $data = $request->validate([
            'outcome' => ['nullable', Rule::in(self::OUTCOMES)],
            'result_notes' => 'nullable|string|max:5000',
            'temperature' => ['nullable', Rule::in(CrmLead::TEMPERATURES)],
            'next' => 'nullable|array',
            'next.type' => ['required_with:next', Rule::in(CrmActivity::SCHEDULABLE_TYPES)],
            'next.scheduled_at' => 'required_with:next|date|after:now',
            'next.notes' => 'nullable|string|max:2000',
        ]);
        $uid = $request->user()->id;

        DB::transaction(function () use ($activity, $data, $uid) {
            $activity->update([
                'completed_at' => now(),
                'completed_by' => $uid,
                'outcome' => $data['outcome'] ?? null,
                'result_notes' => $data['result_notes'] ?? null,
            ]);

            $lead = $activity->lead;
            $this->touchContacted($lead, $activity);
            if (!empty($data['temperature'])) {
                $lead->temperature = $data['temperature'];
            }
            if ($activity->type === 'demo') {
                $lead->demo_done_at = now();
            }
            $lead->save();

            if (!empty($data['next'])) {
                $lead->activities()->create([
                    'type' => $data['next']['type'],
                    'scheduled_at' => $data['next']['scheduled_at'],
                    'notes' => $data['next']['notes'] ?? null,
                    'assigned_to' => $activity->assigned_to ?? $lead->assigned_to,
                    'created_by' => $uid,
                ]);
            }
            $lead->refreshNextFollowup();
        });

        return response()->json($activity->fresh([self::LEAD_COLUMNS, 'assignee:id,name', 'completer:id,name']));
    }

    public function reopen(Request $request, CrmActivity $activity): JsonResponse
    {
        $activity->load('lead');
        abort_unless($activity->lead && $activity->lead->isVisibleTo($request->user()), 403);
        abort_if($activity->is_system, 422, 'Timeline log entries can\'t be reopened.');

        $activity->update(['completed_at' => null, 'completed_by' => null, 'outcome' => null, 'result_notes' => null]);
        $activity->lead->refreshNextFollowup();

        return response()->json($activity->fresh([self::LEAD_COLUMNS, 'assignee:id,name']));
    }

    public function destroy(Request $request, CrmActivity $activity): JsonResponse
    {
        $activity->load('lead');
        abort_unless($activity->lead && $activity->lead->isVisibleTo($request->user()), 403);

        $lead = $activity->lead;
        $activity->delete();
        $lead->refreshNextFollowup();

        return response()->json(['message' => 'Follow-up removed.']);
    }

    private function visibleQuery(Request $request)
    {
        $user = $request->user();

        return CrmActivity::query()
            ->where('is_system', false)
            ->whereHas('lead', fn ($q) => $q->visibleTo($user));
    }

    private function touchContacted(CrmLead $lead, CrmActivity $a): void
    {
        if (in_array($a->type, ['call', 'whatsapp', 'meeting', 'demo', 'visit', 'email'], true)) {
            $lead->last_contacted_at = now();
            $lead->advanceTo('contacted');
            $lead->save();
        }
    }

    /** Rescheduling a meeting/demo follow-up keeps the lead's step date in step. */
    private function syncLeadStepDates(CrmActivity $a): void
    {
        if ($a->completed_at) {
            return;
        }
        if ($a->type === 'meeting') {
            $a->lead->meeting_at = $a->scheduled_at;
            $a->lead->save();
        } elseif ($a->type === 'demo') {
            $a->lead->demo_at = $a->scheduled_at;
            $a->lead->save();
        }
    }
}
