<?php

namespace App\Models;

use App\Support\CrmMedia;
use Illuminate\Database\Eloquent\Model;

class CrmQuotationItem extends Model
{
    protected $fillable = ['quotation_id', 'description', 'specs', 'image', 'qty', 'unit_price', 'line_total', 'sort_order'];

    protected $casts = [
        'qty' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    protected $appends = ['image_url'];

    public function getImageUrlAttribute(): ?string
    {
        return CrmMedia::url($this->image);
    }
}
