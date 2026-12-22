<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A payment to the supplier — full, advance or balance — by TT or local transfer. */
class ImportPayment extends Model
{
    public const KINDS = ['full', 'advance', 'balance'];
    public const METHODS = ['tt', 'local_transfer'];

    protected $fillable = [
        'order_id', 'kind', 'paid_on', 'amount_inr', 'rate', 'amount_lkr', 'method', 'bank_name',
        'from_account', 'reference_no', 'bank_charges_lkr', 'description', 'created_by',
    ];

    protected $casts = [
        'paid_on' => 'date:Y-m-d',
        'amount_inr' => 'decimal:2',
        'rate' => 'decimal:6',
        'amount_lkr' => 'decimal:2',
        'bank_charges_lkr' => 'decimal:2',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(ImportOrder::class, 'order_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ImportDocument::class, 'payment_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
