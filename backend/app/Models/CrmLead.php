<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrmLead extends Model
{
    use SoftDeletes;

    /** Pipeline order — a lead only ever auto-advances forward through these. */
    public const STAGES = [
        'new', 'contacted', 'brochure_sent', 'quotation_sent',
        'meeting_scheduled', 'demonstration', 'negotiation', 'won', 'lost',
    ];

    public const CLOSED_STAGES = ['won', 'lost'];

    public const MACHINE_TYPES = ['vehicle', 'shop'];

    public const TEMPERATURES = ['hot', 'warm', 'cold'];

    protected $fillable = [
        'lead_code', 'lead_date', 'customer_name', 'business_name', 'contact_no', 'whatsapp_no',
        'contact_key', 'whatsapp_key', 'email', 'address', 'district', 'city', 'business_type',
        'remarks', 'lead_source', 'source_detail', 'machine_type', 'interested_model',
        'expected_value', 'temperature', 'stage', 'assigned_to', 'created_by',
        'brochure_sent_at', 'quotation_sent_at', 'meeting_at', 'meeting_location',
        'demo_required', 'demo_at', 'demo_location', 'demo_arrangements', 'demo_done_at',
        'next_followup_at', 'last_contacted_at', 'won_at', 'lost_at', 'lost_reason', 'customer_id',
    ];

    protected $casts = [
        'lead_date' => 'date:Y-m-d',
        'expected_value' => 'decimal:2',
        'demo_required' => 'boolean',
        'brochure_sent_at' => 'datetime',
        'quotation_sent_at' => 'datetime',
        'meeting_at' => 'datetime',
        'demo_at' => 'datetime',
        'demo_done_at' => 'datetime',
        'next_followup_at' => 'datetime',
        'last_contacted_at' => 'datetime',
        'won_at' => 'datetime',
        'lost_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (CrmLead $lead) {
            $lead->contact_key = self::phoneKey($lead->contact_no);
            $lead->whatsapp_key = self::phoneKey($lead->whatsapp_no);
        });

        // The ID is derived from the row id, so it can never collide — not
        // even with numbers left behind by deleted leads.
        static::created(function (CrmLead $lead) {
            if (!$lead->lead_code) {
                $lead->lead_code = 'LD-' . str_pad((string) $lead->id, 5, '0', STR_PAD_LEFT);
                $lead->saveQuietly();
            }
        });
    }

    /** Last 9 digits — matches 0771234567, +94 77 123 4567 and 94771234567 to each other. */
    public static function phoneKey(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        return strlen($digits) >= 7 ? substr($digits, -9) : null;
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(CrmActivity::class, 'lead_id');
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(CrmQuotation::class, 'lead_id');
    }

    /** Sales people only see leads they own unless granted crm.view_all. */
    /** Progress statuses, in order — what has really happened (see progressSql). */
    public const PROGRESS = [
        'new' => 'New',
        'contacted' => 'Contacted',
        'brochure_sent' => 'Brochure Sent',
        'quotation_sent' => 'Quotation Sent',
        'meeting_scheduled' => 'Meeting Scheduled',
        'meeting_completed' => 'Meeting Completed',
        'demo_scheduled' => 'Demo Scheduled',
        'demo_completed' => 'Demo Completed',
        'won' => 'Won',
        'lost' => 'Lost',
    ];

    /**
     * SQL for a lead's progress status, read from the follow-up steps actually done
     * rather than the pipeline stage. Must stay in step with CRM.progress() in
     * resources/views/crm/_shared.blade.php, which draws the same badge client-side.
     */
    public static function progressSql(): string
    {
        $done = fn (string $extra) => "EXISTS (SELECT 1 FROM crm_activities a WHERE a.lead_id = crm_leads.id"
            . " AND a.is_system = 0 AND a.completed_at IS NOT NULL AND {$extra})";

        return "CASE"
            . " WHEN crm_leads.stage IN ('won', 'lost') THEN crm_leads.stage"
            . " WHEN crm_leads.demo_done_at IS NOT NULL THEN 'demo_completed'"
            . " WHEN crm_leads.demo_at IS NOT NULL THEN 'demo_scheduled'"
            . " WHEN " . $done("a.type = 'meeting'") . " THEN 'meeting_completed'"
            . " WHEN crm_leads.meeting_at IS NOT NULL THEN 'meeting_scheduled'"
            . " WHEN crm_leads.quotation_sent_at IS NOT NULL THEN 'quotation_sent'"
            . " WHEN crm_leads.brochure_sent_at IS NOT NULL THEN 'brochure_sent'"
            . " WHEN " . $done("a.type <> 'note'") . " THEN 'contacted'"
            . " ELSE 'new' END";
    }

    /** Filter by one or more progress statuses (keys of PROGRESS). */
    public function scopeWhereProgress(Builder $q, array $keys): Builder
    {
        $keys = array_values(array_intersect($keys, array_keys(self::PROGRESS)));
        if (!$keys) {
            return $q;
        }

        return $q->whereRaw('(' . self::progressSql() . ') IN (' . implode(',', array_fill(0, count($keys), '?')) . ')', $keys);
    }

    /**
     * Adds the two facts the progress badge needs beyond the lead's own columns
     * (see CRM.progress in the frontend): meeting_done and contacted.
     */
    public function scopeWithProgress(Builder $q): Builder
    {
        return $q->withExists([
            'activities as meeting_done' => fn ($a) => $a->where('type', 'meeting')->where('is_system', false)->whereNotNull('completed_at'),
            'activities as contacted' => fn ($a) => $a->where('is_system', false)->where('type', '!=', 'note')->whereNotNull('completed_at'),
        ]);
    }

    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        if ($user->can('crm.view_all')) {
            return $q;
        }

        return $q->where(fn ($w) => $w->where('assigned_to', $user->id)->orWhere('created_by', $user->id));
    }

    public function isVisibleTo(User $user): bool
    {
        return $user->can('crm.view_all')
            || (int) $this->assigned_to === $user->id
            || (int) $this->created_by === $user->id;
    }

    /** Moves the lead forward to $stage — never backwards, never out of won/lost. */
    public function advanceTo(string $stage): bool
    {
        if (in_array($this->stage, self::CLOSED_STAGES, true)) {
            return false;
        }
        $current = array_search($this->stage, self::STAGES, true);
        $target = array_search($stage, self::STAGES, true);
        if ($target === false || ($current !== false && $target <= $current)) {
            return false;
        }
        $this->stage = $stage;
        return true;
    }

    /** The furthest stage the follow-up checklist currently justifies. */
    public function stepStage(): string
    {
        if ($this->demo_done_at || $this->demo_at) {
            return 'demonstration';
        }
        if ($this->meeting_at) {
            return 'meeting_scheduled';
        }
        if ($this->quotation_sent_at) {
            return 'quotation_sent';
        }
        if ($this->brochure_sent_at) {
            return 'brochure_sent';
        }
        $contacted = $this->activities()
            ->whereIn('type', CrmActivity::SCHEDULABLE_TYPES)
            ->where('is_system', false)
            ->whereNotNull('completed_at')
            ->exists();

        return $contacted ? 'contacted' : 'new';
    }

    /**
     * Undo counterpart of advanceTo(): after a checklist step is cleared, step the
     * lead back — but only if it still sits on the stage that step put it in, so a
     * stage someone chose by hand is never overridden. Returns the new stage, or null.
     */
    public function retreatFrom(string $stage): ?string
    {
        if ($this->stage !== $stage) {
            return null;
        }
        $to = $this->stepStage();
        if (array_search($to, self::STAGES, true) >= array_search($stage, self::STAGES, true)) {
            return null;
        }
        $this->stage = $to;
        return $to;
    }

    /** Re-derive next_followup_at from the earliest pending follow-up. */
    public function refreshNextFollowup(): void
    {
        $this->next_followup_at = $this->activities()
            ->whereNull('completed_at')
            ->where('is_system', false)
            ->min('scheduled_at');
        $this->saveQuietly();
    }
}
