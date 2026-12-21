<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrmActivity extends Model
{
    /** Types a user can schedule as a follow-up. */
    public const SCHEDULABLE_TYPES = ['call', 'whatsapp', 'meeting', 'demo', 'visit', 'email'];

    /** Types that are only ever logged (instantly completed) — never scheduled. */
    public const LOG_TYPES = ['note', 'brochure', 'quotation', 'stage'];

    protected $fillable = [
        'lead_id', 'type', 'title', 'scheduled_at', 'completed_at', 'outcome', 'notes',
        'result_notes', 'is_system', 'assigned_to', 'created_by', 'completed_by', 'reminder_sent_at',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'completed_at' => 'datetime',
        'reminder_sent_at' => 'datetime',
        'is_system' => 'boolean',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(CrmLead::class, 'lead_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    /** Who should be reminded about this follow-up. */
    public function responsibleUserId(): ?int
    {
        return $this->assigned_to ?? $this->lead?->assigned_to ?? $this->created_by;
    }
}
