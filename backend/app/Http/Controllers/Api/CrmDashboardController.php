<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CrmActivity;
use App\Models\CrmLead;
use App\Models\CrmLookup;
use App\Models\CrmQuotation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CrmDashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $from = Carbon::parse($request->input('from', now()->startOfMonth()->toDateString()))->startOfDay();
        $to = Carbon::parse($request->input('to', now()->endOfMonth()->toDateString()))->endOfDay();
        $rep = $user->can('crm.view_all') ? $request->input('assigned_to') : null;

        $leads = fn () => CrmLead::query()->visibleTo($user)->when($rep, fn ($q) => $q->where('assigned_to', $rep));
        $inPeriod = fn () => $leads()->whereBetween('lead_date', [$from->toDateString(), $to->toDateString()]);
        $open = fn () => $leads()->whereNotIn('stage', CrmLead::CLOSED_STAGES);

        $newCount = $inPeriod()->count();
        $wonInPeriod = $leads()->where('stage', 'won')->whereBetween('won_at', [$from, $to])->count();
        $lostInPeriod = $leads()->where('stage', 'lost')->whereBetween('lost_at', [$from, $to])->count();
        $closed = $wonInPeriod + $lostInPeriod;

        $activityBase = fn () => CrmActivity::query()->where('is_system', false)
            ->whereHas('lead', fn ($q) => $q->visibleTo($user)->when($rep, fn ($x) => $x->where('assigned_to', $rep)));

        $kpis = [
            'new_leads' => $newCount,
            'open_leads' => $open()->count(),
            'pipeline_value' => (float) $open()->sum('expected_value'),
            'won' => $wonInPeriod,
            'won_value' => (float) $leads()->where('stage', 'won')->whereBetween('won_at', [$from, $to])->sum('expected_value'),
            'lost' => $lostInPeriod,
            'win_rate' => $closed ? round($wonInPeriod / $closed * 100, 1) : null,
            'hot_leads' => $open()->where('temperature', 'hot')->count(),
            'followups_done' => $activityBase()->whereBetween('completed_at', [$from, $to])->count(),
            'overdue' => $activityBase()->whereNull('completed_at')->where('scheduled_at', '<', now()->startOfDay())
                ->whereHas('lead', fn ($q) => $q->whereNotIn('stage', CrmLead::CLOSED_STAGES))->count(),
            'due_today' => $activityBase()->whereNull('completed_at')->whereBetween('scheduled_at', [now()->startOfDay(), now()->endOfDay()])
                ->whereHas('lead', fn ($q) => $q->whereNotIn('stage', CrmLead::CLOSED_STAGES))->count(),
            'no_followup' => $open()->whereNull('next_followup_at')->count(),
            'quotations_sent' => CrmQuotation::whereHas('lead', fn ($q) => $q->visibleTo($user)->when($rep, fn ($x) => $x->where('assigned_to', $rep)))
                ->whereBetween('sent_at', [$from, $to])->count(),
        ];

        // Funnel — every lead by progress status (what has really happened),
        // the same status the badges show — not the pipeline stage.
        $byProgress = $leads()->selectRaw(CrmLead::progressSql() . ' p, COUNT(*) c, SUM(expected_value) v')
            ->groupBy('p')->get()->keyBy('p');
        $funnel = collect(CrmLead::PROGRESS)->map(fn ($label, $key) => [
            'key' => $key,
            'label' => $label,
            'count' => (int) ($byProgress[$key]->c ?? 0),
            'value' => (float) ($byProgress[$key]->v ?? 0),
        ])->values();

        // Lead sources in period, with conversion
        $colors = CrmLookup::where('type', 'lead_source')->pluck('color', 'name');
        $sources = $inPeriod()->selectRaw("COALESCE(lead_source, 'Unknown') src, COUNT(*) c, SUM(stage = 'won') w")
            ->groupBy('src')->orderByDesc('c')->get()
            ->map(fn ($r) => ['name' => $r->src, 'count' => (int) $r->c, 'won' => (int) $r->w, 'color' => $colors[$r->src] ?? '#94a3b8']);

        $machines = $inPeriod()->selectRaw("COALESCE(machine_type, 'unspecified') m, COUNT(*) c")->groupBy('m')->pluck('c', 'm');

        $districts = $inPeriod()->whereNotNull('district')->selectRaw('district, COUNT(*) c')
            ->groupBy('district')->orderByDesc('c')->limit(8)->get();

        // Sales-person leaderboard
        $reps = collect();
        if ($user->can('crm.view_all')) {
            $userIds = CrmLead::query()->whereNotNull('assigned_to')->distinct()->pluck('assigned_to');
            $reps = User::whereIn('id', $userIds)->get(['id', 'name'])->map(function ($u) use ($from, $to) {
                $base = CrmLead::where('assigned_to', $u->id);
                $won = (clone $base)->where('stage', 'won')->whereBetween('won_at', [$from, $to]);
                $lost = (clone $base)->where('stage', 'lost')->whereBetween('lost_at', [$from, $to])->count();
                $wonCount = (clone $won)->count();

                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'new' => (clone $base)->whereBetween('lead_date', [$from->toDateString(), $to->toDateString()])->count(),
                    'open' => (clone $base)->whereNotIn('stage', CrmLead::CLOSED_STAGES)->count(),
                    'won' => $wonCount,
                    'won_value' => (float) (clone $won)->sum('expected_value'),
                    'win_rate' => ($wonCount + $lost) ? round($wonCount / ($wonCount + $lost) * 100) : null,
                    'followups' => CrmActivity::where('is_system', false)->where('completed_by', $u->id)->whereBetween('completed_at', [$from, $to])->count(),
                    'overdue' => CrmActivity::where('is_system', false)->whereNull('completed_at')->where('assigned_to', $u->id)
                        ->where('scheduled_at', '<', now()->startOfDay())
                        ->whereHas('lead', fn ($q) => $q->whereNotIn('stage', CrmLead::CLOSED_STAGES))->count(),
                ];
            })->sortByDesc('won_value')->values();
        }

        // 6-month trend: leads created vs won
        $trend = collect(range(5, 0))->map(function ($i) use ($leads) {
            $m = now()->startOfMonth()->subMonths($i);
            $s = $m->copy()->startOfMonth();
            $e = $m->copy()->endOfMonth();

            return [
                'label' => $m->format('M'),
                'created' => $leads()->whereBetween('lead_date', [$s->toDateString(), $e->toDateString()])->count(),
                'won' => $leads()->where('stage', 'won')->whereBetween('won_at', [$s, $e->copy()->endOfDay()])->count(),
            ];
        });

        ['summary' => $summary, 'districtSummary' => $districtSummary, 'monthly' => $monthly] = $this->inquirySummary($leads);

        // Step columns + withProgress() feed the progress badge (CRM.progress).
        $stepCols = ['brochure_sent_at', 'quotation_sent_at', 'meeting_at', 'demo_at', 'demo_done_at'];

        $recent = $leads()->with('assignee:id,name')->withProgress()->orderByDesc('id')->limit(6)
            ->get(['id', 'lead_code', 'customer_name', 'business_name', 'stage', 'lead_source', 'district', 'assigned_to', 'created_at', 'temperature', ...$stepCols]);

        $hot = $open()->where('temperature', 'hot')->with('assignee:id,name')->withProgress()
            ->orderByRaw('next_followup_at IS NULL, next_followup_at ASC')->limit(6)
            ->get(['id', 'lead_code', 'customer_name', 'business_name', 'stage', 'expected_value', 'next_followup_at', 'assigned_to', 'contact_no', 'whatsapp_no', ...$stepCols]);

        $repColors = CrmLeadController::usersWithColors()->pluck('color', 'id');
        $reps = $reps->map(fn ($r) => $r + ['color' => $repColors[$r['id']] ?? '#94a3b8']);

        return response()->json(compact('kpis', 'funnel', 'sources', 'machines', 'districts', 'reps', 'trend', 'recent', 'hot', 'summary', 'districtSummary', 'monthly'));
    }

    /**
     * The inquiry summary block on its own, for the home-page dashboard widget.
     * Same figures as the CRM Overview, scoped to what the user may see.
     */
    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json($this->inquirySummary(fn () => CrmLead::query()->visibleTo($user)));
    }

    /**
     * The client's dashboard figures — always all-time plus the current calendar
     * month, independent of any period selector.
     *
     * @param  \Closure(): \Illuminate\Database\Eloquent\Builder  $leads  fresh scoped lead query
     */
    private function inquirySummary(\Closure $leads): array
    {
        $mStart = now()->startOfMonth()->toDateString();
        $mEnd = now()->endOfMonth()->toDateString();
        $thisMonth = fn () => $leads()->whereBetween('lead_date', [$mStart, $mEnd]);

        // "Positive" = this month's inquiries that turned out well or are close to it:
        // won, in negotiation, or still open and marked hot.
        $positive = fn () => $thisMonth()->where(fn ($q) => $q->whereIn('stage', ['won', 'negotiation'])
            ->orWhere(fn ($x) => $x->where('temperature', 'hot')->whereNotIn('stage', CrmLead::CLOSED_STAGES)));

        $summary = [
            'total_all' => $leads()->count(),
            'total_month' => $thisMonth()->count(),
            'vehicle_all' => $leads()->where('machine_type', 'vehicle')->count(),
            'vehicle_month' => $thisMonth()->where('machine_type', 'vehicle')->count(),
            'shop_all' => $leads()->where('machine_type', 'shop')->count(),
            'shop_month' => $thisMonth()->where('machine_type', 'shop')->count(),
            'positive_amount' => (float) $positive()->sum('expected_value'),
            'positive_count' => $positive()->count(),
            'positive_won_amount' => (float) $thisMonth()->where('stage', 'won')->sum('expected_value'),
            'month_label' => now()->format('F Y'),
        ];

        // District-wise: all-time and this month, side by side
        $districtAll = $leads()->selectRaw("COALESCE(NULLIF(district, ''), 'Not set') d, COUNT(*) c")->groupBy('d')->pluck('c', 'd');
        $districtMonth = $thisMonth()->selectRaw("COALESCE(NULLIF(district, ''), 'Not set') d, COUNT(*) c")->groupBy('d')->pluck('c', 'd');
        $districtSummary = $districtAll->map(fn ($c, $d) => ['district' => $d, 'total' => (int) $c, 'month' => (int) ($districtMonth[$d] ?? 0)])
            ->sortByDesc(fn ($r) => [$r['month'], $r['total']])->values();

        // Month-wise inquiry count — last 12 months, one grouped query
        $first = now()->startOfMonth()->subMonths(11);
        $counts = $leads()->where('lead_date', '>=', $first->toDateString())
            ->selectRaw("DATE_FORMAT(lead_date, '%Y-%m') ym, COUNT(*) c")->groupBy('ym')->pluck('c', 'ym');
        $monthly = collect(range(0, 11))->map(function ($i) use ($first, $counts) {
            $m = $first->copy()->addMonths($i);

            return ['label' => $m->format('M'), 'full' => $m->format('F Y'), 'count' => (int) ($counts[$m->format('Y-m')] ?? 0)];
        });

        return ['summary' => $summary, 'districtSummary' => $districtSummary, 'monthly' => $monthly];
    }
}
