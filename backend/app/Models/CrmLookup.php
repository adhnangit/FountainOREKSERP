<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CrmLookup extends Model
{
    public const TYPES = ['business_type', 'lead_source'];

    protected $fillable = ['type', 'name', 'color', 'sort_order', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];
}
