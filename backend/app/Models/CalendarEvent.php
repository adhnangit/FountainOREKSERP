<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CalendarEvent extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'calendar_events';

    protected $fillable = [
        'branch_id', 'created_by', 'title', 'description', 'type',
        'start_at', 'end_at', 'end_date', 'steps', 'all_day', 'color', 'location',
        'is_company_wide', 'linked_module', 'linked_id', 'reminder_sent',
        'reminder_minutes', 'recurrence', 'recurrence_days', 'recurrence_end_date',
    ];

    protected $casts = [
        'start_at'             => 'datetime',
        'end_at'               => 'datetime',
        'end_date'             => 'date:Y-m-d',
        'steps'                => 'array',
        'all_day'              => 'boolean',
        'is_company_wide'      => 'boolean',
        'reminder_sent'        => 'boolean',
        'recurrence_days'      => 'array',
        'recurrence_end_date'  => 'date:Y-m-d',
    ];

    /**
     * Send times as the wall-clock time they were entered in (app timezone,
     * Asia/Colombo), not converted to UTC: the calendar page reads the date
     * and time straight from the text, so "25 Dec, no time" must stay
     * 2026-12-25T00:00:00 instead of becoming 2026-12-24T18:30:00Z.
     */
    protected function serializeDate(\DateTimeInterface $date): string
    {
        return \Carbon\Carbon::instance($date)->setTimezone(config('app.timezone'))->format('Y-m-d\TH:i:s');
    }

    public function branch(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function createdBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attendees(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(User::class, 'calendar_event_attendees', 'event_id', 'user_id')
            ->withPivot('status')
            ->withTimestamps();
    }

    public function completions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CalendarEventCompletion::class, 'event_id');
    }
}
