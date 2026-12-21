<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CalendarEvent;
use App\Models\CalendarEventCompletion;
use App\Models\User;
use App\Services\BranchContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    public function __construct(private BranchContextService $branchContext) {}

    /**
     * Minimal active-user list for the attendee/assignee picker.
     */
    public function assignableUsers(): JsonResponse
    {
        return response()->json(
            User::where('is_active', true)->orderBy('name')->get(['id', 'name'])
        );
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $q = CalendarEvent::query();

        $branchId = $this->branchContext->getBranchId();
        $q->where(fn($q) => $q
            ->where('is_company_wide', true)
            ->when($branchId, fn($q) => $q->orWhere('branch_id', $branchId))
            ->orWhere('created_by', $user->id)
            ->orWhereHas('attendees', fn($q) => $q->where('user_id', $user->id))
        );

        if ($request->start) $q->where(fn($q) => $q->where('start_at', '>=', $request->start)->orWhere('end_date', '>=', substr($request->start, 0, 10)));
        if ($request->end)   $q->where('start_at', '<=', $request->end);
        if ($request->type)  $q->where('type', $request->type);

        return response()->json($q->with(['createdBy', 'attendees', 'completions'])->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branch_id'            => 'nullable|exists:branches,id',
            'title'                => 'required|string|max:255',
            'description'          => 'nullable|string',
            'type'                 => 'required|in:meeting,customer_visit,follow_up,payment_reminder,delivery,other',
            'start_at'             => 'required|date',
            'end_at'               => 'nullable|date',
            'end_date'             => 'nullable|date_format:Y-m-d',
            'steps'                => 'nullable|array|max:62',
            'steps.*.date'         => 'required|date_format:Y-m-d',
            'steps.*.title'        => 'nullable|string|max:255',
            'all_day'              => 'nullable|boolean',
            'color'                => 'nullable|string|max:20',
            'location'             => 'nullable|string',
            'is_company_wide'      => 'nullable|boolean',
            'linked_module'        => 'nullable|string',
            'linked_id'            => 'nullable|integer',
            'reminder_minutes'     => 'nullable|integer',
            'attendee_ids'         => 'nullable|array',
            'attendee_ids.*'       => 'exists:users,id',
            'recurrence'           => 'nullable|in:none,weekly,monthly,yearly',
            'recurrence_days'      => 'nullable|array',
            'recurrence_days.*'    => 'integer|between:0,6',
            'recurrence_end_date'  => 'nullable|date',
        ]);

        $data['created_by'] = $request->user()->id;
        if (empty($data['recurrence'])) $data['recurrence'] = 'none';
        $data = $this->cleanSpan($data);

        $attendeeIds = $data['attendee_ids'] ?? [];
        unset($data['attendee_ids']);

        $event = CalendarEvent::create($data);

        if ($attendeeIds) {
            $event->attendees()->sync($attendeeIds);
        }

        return response()->json($event->load(['createdBy', 'attendees', 'completions']), 201);
    }

    public function show(CalendarEvent $calendarEvent): JsonResponse
    {
        return response()->json($calendarEvent->load(['createdBy', 'attendees', 'completions']));
    }

    public function update(Request $request, CalendarEvent $calendarEvent): JsonResponse
    {
        $data = $request->validate([
            'branch_id'            => 'nullable|exists:branches,id',
            'title'                => 'sometimes|string|max:255',
            'description'          => 'nullable|string',
            'type'                 => 'sometimes|in:meeting,customer_visit,follow_up,payment_reminder,delivery,other',
            'start_at'             => 'sometimes|date',
            'end_at'               => 'nullable|date',
            'end_date'             => 'nullable|date_format:Y-m-d',
            'steps'                => 'nullable|array|max:62',
            'steps.*.date'         => 'required|date_format:Y-m-d',
            'steps.*.title'        => 'nullable|string|max:255',
            'all_day'              => 'nullable|boolean',
            'color'                => 'nullable|string',
            'location'             => 'nullable|string',
            'is_company_wide'      => 'nullable|boolean',
            'linked_module'        => 'nullable|string',
            'linked_id'            => 'nullable|integer',
            'reminder_minutes'     => 'nullable|integer',
            'attendee_ids'         => 'nullable|array',
            'recurrence'           => 'nullable|in:none,weekly,monthly,yearly',
            'recurrence_days'      => 'nullable|array',
            'recurrence_days.*'    => 'integer|between:0,6',
            'recurrence_end_date'  => 'nullable|date',
        ]);

        if (isset($data['attendee_ids'])) {
            $calendarEvent->attendees()->sync($data['attendee_ids']);
            unset($data['attendee_ids']);
        }

        $calendarEvent->update($this->cleanSpan($data, $calendarEvent));
        return response()->json($calendarEvent->fresh(['attendees', 'completions']));
    }

    /**
     * A multi-day task runs from the start date to end_date (max 62 days), with an
     * entry per working day (date + step, the step may be blank): the days can have
     * gaps. It can't also repeat; an end date on or before the start makes it a
     * normal one-day event. Entries outside the span are dropped.
     */
    private function cleanSpan(array $data, ?CalendarEvent $event = null): array
    {
        if (!array_key_exists('end_date', $data) && !array_key_exists('steps', $data) && !array_key_exists('start_at', $data)) {
            return $data;
        }
        $start = substr((string) ($data['start_at'] ?? $event?->start_at?->format('Y-m-d') ?? ''), 0, 10);
        $end = array_key_exists('end_date', $data) ? $data['end_date'] : $event?->end_date;
        $end = $end ? substr((string) $end, 0, 10) : null;
        $recurring = ($data['recurrence'] ?? $event?->recurrence ?? 'none') !== 'none';

        if (!$start || !$end || $end <= $start || $recurring) {
            $data['end_date'] = null;
            $data['steps'] = null;
            return $data;
        }
        abort_if(\Carbon\Carbon::parse($start)->diffInDays(\Carbon\Carbon::parse($end)) > 61, 422, 'A multi-day task can run for at most 62 days.');

        $steps = array_key_exists('steps', $data) ? ($data['steps'] ?? []) : ($event?->steps ?? []);
        $data['end_date'] = $end;
        $data['steps'] = collect($steps)
            ->map(fn ($s) => ['date' => substr((string) ($s['date'] ?? ''), 0, 10), 'title' => trim((string) ($s['title'] ?? ''))])
            ->filter(fn ($s) => $s['date'] >= $start && $s['date'] <= $end)
            ->unique('date')->sortBy('date')->values()->all() ?: null;
        return $data;
    }

    public function destroy(CalendarEvent $calendarEvent): JsonResponse
    {
        $calendarEvent->delete();
        return response()->json(['message' => 'Event deleted.']);
    }

    public function complete(Request $request, CalendarEvent $calendarEvent): JsonResponse
    {
        $data = $request->validate(['occurrence_date' => 'required|date_format:Y-m-d']);

        $existing = CalendarEventCompletion::where('event_id', $calendarEvent->id)
            ->where('occurrence_date', $data['occurrence_date'])
            ->first();

        if ($existing) {
            $existing->delete();
        } else {
            CalendarEventCompletion::create([
                'event_id'        => $calendarEvent->id,
                'occurrence_date' => $data['occurrence_date'],
                'completed_by'    => $request->user()->id,
                'completed_at'    => now(),
            ]);
        }

        return response()->json([
            'completions' => $calendarEvent->fresh('completions')->completions,
        ]);
    }
}
