<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A manual tracking update ("Consignment reached Chennai hub", …) shown in the tracking log. */
class ImportEvent extends Model
{
    protected $fillable = ['order_id', 'status', 'event_at', 'location', 'description', 'created_by'];

    protected $casts = ['event_at' => 'datetime:Y-m-d H:i:s'];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
