<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CrmBrochure extends Model
{
    protected $fillable = ['name', 'machine_type', 'file_path', 'file_name', 'mime', 'size', 'share_token', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
        'size' => 'integer',
    ];

    protected $hidden = ['file_path'];

    protected $appends = ['share_url'];

    protected static function booted(): void
    {
        static::creating(function (CrmBrochure $b) {
            $b->share_token = $b->share_token ?: Str::random(40);
        });
    }

    public function getShareUrlAttribute(): string
    {
        return url('/b/' . $this->share_token);
    }
}
