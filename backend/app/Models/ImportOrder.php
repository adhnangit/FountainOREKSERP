<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * An import purchase order for machines bought in India and landed in Sri Lanka.
 * Its `stage` is never set by hand: it is the furthest tracking milestone that
 * has a date (see milestoneDates()), recomputed by refreshStage().
 */
class ImportOrder extends Model
{
    use SoftDeletes;

    /** Tracking milestones in shipment order — key => label. */
    public const MILESTONES = [
        'ordered'    => 'PO placed',
        'paid'       => 'Payment made',
        'packed'     => 'Packed',
        'in_transit' => 'In transit',
        'at_port'    => 'At port',
        'shipped'    => 'Cargo shipped',
        'cleared'    => 'Cleared',
        'delivered'  => 'Delivered',
    ];

    protected $guarded = ['id', 'po_no', 'stage', 'created_by', 'updated_by', 'created_at', 'updated_at', 'deleted_at'];

    protected $casts = [
        'po_at' => 'datetime:Y-m-d H:i:s',
        'cancelled_at' => 'datetime:Y-m-d H:i:s',
        'proforma_date' => 'date:Y-m-d',
        'rate_date' => 'date:Y-m-d',
        'packed_on' => 'date:Y-m-d',
        'dispatched_on' => 'date:Y-m-d',
        'transport_paid_on' => 'date:Y-m-d',
        'port_arrived_on' => 'date:Y-m-d',
        'port_collected_on' => 'date:Y-m-d',
        'cargo_shipped_on' => 'date:Y-m-d',
        'cargo_arrived_on' => 'date:Y-m-d',
        'cargo_cleared_on' => 'date:Y-m-d',
        'forklift_paid_on' => 'date:Y-m-d',
        'local_transport_paid_on' => 'date:Y-m-d',
        'delivered_on' => 'date:Y-m-d',
        'rate_inr_lkr' => 'decimal:6',
        'transport_rate' => 'decimal:6',
        'port_rate' => 'decimal:6',
        'advance_percent' => 'decimal:2',
        'transport_weight_kg' => 'decimal:2',
        'transport_amount_inr' => 'decimal:2',
        'port_charge_inr' => 'decimal:2',
        'cargo_weight_kg' => 'decimal:2',
        'cargo_rate_per_kg' => 'decimal:2',
        'cargo_clearance_charge' => 'decimal:2',
        'cargo_other_charges' => 'decimal:2',
        'forklift_charge' => 'decimal:2',
        'local_transport_charge' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        // Derived from the row id, so it can never collide — not even with
        // numbers left behind by deleted orders.
        static::created(function (ImportOrder $order) {
            if (!$order->po_no) {
                $order->po_no = 'IPO-' . str_pad((string) $order->id, 5, '0', STR_PAD_LEFT);
                $order->saveQuietly();
            }
        });
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(ImportSupplier::class, 'supplier_id')->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(ImportOrderItem::class, 'order_id')->orderBy('sort_order')->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ImportPayment::class, 'order_id')->orderBy('paid_on')->orderBy('id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ImportDocument::class, 'order_id')->orderBy('id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(ImportEvent::class, 'order_id')->orderByDesc('event_at');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** milestone key => date string (Y-m-d or datetime) or null when not reached. */
    public function milestoneDates(): array
    {
        $firstPayment = $this->relationLoaded('payments')
            ? $this->payments->min(fn ($p) => $p->paid_on?->format('Y-m-d'))
            : $this->payments()->min('paid_on');

        $d = fn ($v) => $v ? (is_string($v) ? substr($v, 0, 10) : $v->format('Y-m-d')) : null;

        return [
            'ordered'    => $this->po_at?->format('Y-m-d H:i:s'),
            'paid'       => $d($firstPayment),
            'packed'     => $d($this->packed_on),
            'in_transit' => $d($this->dispatched_on),
            'at_port'    => $d($this->port_arrived_on ?? $this->port_collected_on),
            'shipped'    => $d($this->cargo_shipped_on),
            'cleared'    => $d($this->cargo_cleared_on),
            'delivered'  => $d($this->delivered_on),
        ];
    }

    public function computeStage(): string
    {
        if ($this->cancelled_at) {
            return 'cancelled';
        }
        $stage = 'ordered';
        foreach ($this->milestoneDates() as $key => $date) {
            if ($date) {
                $stage = $key;
            }
        }
        return $stage;
    }

    public function refreshStage(): void
    {
        $stage = $this->computeStage();
        if ($this->stage !== $stage) {
            $this->stage = $stage;
            $this->saveQuietly();
        }
    }
}
