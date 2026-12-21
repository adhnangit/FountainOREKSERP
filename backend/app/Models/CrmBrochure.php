<?php

namespace App\Models;

use App\Support\CrmShortCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CrmBrochure extends Model
{
    protected $fillable = ['name', 'machine_type', 'file_path', 'file_name', 'mime', 'size', 'share_token', 'short_code', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
        'size' => 'integer',
    ];

    protected $hidden = ['file_path'];

    protected $appends = ['share_url', 'file_url'];

    protected static function booted(): void
    {
        static::creating(function (CrmBrochure $b) {
            $b->share_token = $b->share_token ?: Str::random(40);
            $b->short_code = $b->short_code ?: CrmShortCode::uniqueFor(self::class);
        });
    }

    /** Short link sent to customers, e.g. https://oreksglobal.com/b/K7P2QXMA. */
    public function getShareUrlAttribute(): string
    {
        return CrmShortCode::base() . '/b/' . CrmShortCode::ensure($this);
    }

    /** Link on this system itself, for staff previews. */
    public function getFileUrlAttribute(): string
    {
        return url('/b/' . $this->share_token);
    }
}
