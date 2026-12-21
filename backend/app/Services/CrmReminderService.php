<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\CrmActivity;
use App\Models\CrmLead;
use Illuminate\Support\Facades\Cache;

/**
 * Due-day follow-up reminders for the CRM.
 *
 * This app deploys to shared hosting with no cron/queue worker, so reminders
 * can't be pushed by a scheduler. Instead dispatch runs lazily, piggy-backing
 * on the notification-bell poll every signed-in browser already makes: the
 * first poll on a given day sends that day's reminders, and a cache lock
 * keeps it to one sweep per couple of minutes app-wide however many users
 * are polling. Each follow-up is reminded exactly once (reminder_sent_at).
 */
class CrmReminderService
{
    private const LOCK_KEY = 'crm:reminders:sweep';

    private const LOCK_SECONDS = 120;

    public const TYPE_ICONS = [
        'call' => '📞', 'whatsapp' => '💬', 'meeting' => '🤝', 'demo' => '🎬',
        'visit' => '📍', 'email' => '✉️',
    ];

    public const TYPE_LABELS = [
        'call' => 'Call', 'whatsapp' => 'WhatsApp', 'meeting' => 'Meeting', 'demo' => 'Demonstration',
        'visit' => 'Site visit', 'email' => 'Email',
    ];

    /** Throttled entry point — safe to call on every request. */
    public function maybeDispatch(): void
    {
        if (!Cache::add(self::LOCK_KEY, 1, self::LOCK_SECONDS)) {
            return;
        }

        try {
            $this->dispatchDue();
        } catch (\Throwable $e) {
            // Reminders must never break the notification poll they ride on.
            report($e);
        }
    }

    /** Sends a reminder for every pending follow-up due today or earlier that hasn't had one yet. */
    public function dispatchDue(): int
    {
        $sent = 0;
        $today = now()->startOfDay();

        CrmActivity::query()
            ->with('lead:id,customer_name,business_name,assigned_to,created_by,stage')
            ->whereNull('completed_at')
            ->whereNull('reminder_sent_at')
            ->where('is_system', false)
            ->where('scheduled_at', '<=', now()->endOfDay())
            ->whereHas('lead', fn ($q) => $q->whereNotIn('stage', CrmLead::CLOSED_STAGES))
            ->orderBy('scheduled_at')
            ->limit(300)
            ->get()
            ->each(function (CrmActivity $a) use ($today, &$sent) {
                $userId = $a->responsibleUserId();
                if ($userId) {
                    $overdue = $a->scheduled_at->lt($today);
                    $label = self::TYPE_LABELS[$a->type] ?? ucfirst($a->type);
                    $who = $a->lead->customer_name . ($a->lead->business_name ? ' (' . $a->lead->business_name . ')' : '');

                    AppNotification::create([
                        'user_id' => $userId,
                        'title' => $overdue ? "Overdue follow-up: {$label}" : "Follow-up today: {$label}",
                        'message' => $overdue
                            ? "{$who} — was due {$a->scheduled_at->format('d M, g:i A')}"
                            : "{$who} — at {$a->scheduled_at->format('g:i A')}",
                        'type' => 'crm_followup',
                        'icon' => $overdue ? '⏰' : (self::TYPE_ICONS[$a->type] ?? '🔔'),
                        'link' => '/crm/leads/' . $a->lead_id,
                    ]);
                    $sent++;
                }
                $a->forceFill(['reminder_sent_at' => now()])->saveQuietly();
            });

        return $sent;
    }

    public function notifyLeadAssigned(CrmLead $lead, int $actorId): void
    {
        if (!$lead->assigned_to || (int) $lead->assigned_to === $actorId) {
            return;
        }

        AppNotification::create([
            'user_id' => $lead->assigned_to,
            'title' => 'New lead assigned to you',
            'message' => "{$lead->lead_code} · {$lead->customer_name}" . ($lead->district ? " · {$lead->district}" : ''),
            'type' => 'crm_lead_assigned',
            'icon' => '🎯',
            'link' => '/crm/leads/' . $lead->id,
        ]);
    }

    /**
     * A follow-up scheduled for today by someone else should reach its owner
     * now, not wait for the next sweep — and the sweep then skips it.
     */
    public function notifyIfDueToday(CrmActivity $a, int $actorId): void
    {
        if ($a->completed_at || $a->is_system || !$a->scheduled_at->isToday()) {
            return;
        }
        $userId = $a->responsibleUserId();
        if (!$userId || $userId === $actorId) {
            return; // the person who just scheduled it doesn't need telling — the sweep still covers it later
        }
        $this->dispatchFor($a);
    }

    private function dispatchFor(CrmActivity $a): void
    {
        $a->loadMissing('lead');
        $label = self::TYPE_LABELS[$a->type] ?? ucfirst($a->type);
        AppNotification::create([
            'user_id' => $a->responsibleUserId(),
            'title' => "Follow-up today: {$label}",
            'message' => "{$a->lead->customer_name} — at {$a->scheduled_at->format('g:i A')}",
            'type' => 'crm_followup',
            'icon' => self::TYPE_ICONS[$a->type] ?? '🔔',
            'link' => '/crm/leads/' . $a->lead_id,
        ]);
        $a->forceFill(['reminder_sent_at' => now()])->saveQuietly();
    }
}
