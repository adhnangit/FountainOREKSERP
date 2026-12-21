<?php

namespace App\Models;

use App\Support\CrmMedia;
use Illuminate\Database\Eloquent\Model;

class CrmQuotationTemplate extends Model
{
    protected $fillable = [
        'name', 'machine_type', 'title', 'cover_image', 'intro_text', 'items',
        'terms_text', 'footer_text', 'validity_days', 'is_active',
    ];

    protected $casts = [
        'items' => 'array',
        'is_active' => 'boolean',
        'validity_days' => 'integer',
    ];

    protected $appends = ['cover_image_url'];

    public function getCoverImageUrlAttribute(): ?string
    {
        return CrmMedia::url($this->cover_image);
    }
}
