<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One machine line on an import PO: price, specification asked from the supplier, packing. */
class ImportOrderItem extends Model
{
    protected $fillable = [
        'order_id', 'sort_order', 'name', 'model', 'description', 'qty', 'unit_price_inr',
        'specifications', 'spec_notes', 'packing_charge_inr', 'net_weight_kg', 'gross_weight_kg',
        'length_cm', 'width_cm', 'height_cm', 'cbm',
    ];

    protected $casts = [
        'specifications' => 'array',
        'qty' => 'integer',
        'unit_price_inr' => 'decimal:2',
        'packing_charge_inr' => 'decimal:2',
        'net_weight_kg' => 'decimal:2',
        'gross_weight_kg' => 'decimal:2',
        'length_cm' => 'decimal:2',
        'width_cm' => 'decimal:2',
        'height_cm' => 'decimal:2',
        'cbm' => 'decimal:4',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(ImportOrder::class, 'order_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ImportDocument::class, 'item_id');
    }
}
