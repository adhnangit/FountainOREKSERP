<?php

namespace App\Models;

use App\Support\CrmMedia;
use App\Support\CrmShortCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CrmQuotation extends Model
{
    public const STATUSES = ['draft', 'sent', 'accepted', 'rejected'];

    protected $fillable = [
        'quotation_no', 'lead_id', 'template_id', 'quotation_date', 'valid_until', 'title',
        'cover_image', 'intro_text', 'terms_text', 'footer_text', 'subtotal', 'discount',
        'total', 'status', 'share_token', 'short_code', 'sent_at', 'created_by',
    ];

    protected $casts = [
        'quotation_date' => 'date:Y-m-d',
        'valid_until' => 'date:Y-m-d',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'total' => 'decimal:2',
        'sent_at' => 'datetime',
    ];

    protected $appends = ['share_url', 'pdf_url', 'cover_image_url'];

    protected static function booted(): void
    {
        static::creating(function (CrmQuotation $q) {
            $q->share_token = $q->share_token ?: Str::random(40);
            $q->short_code = $q->short_code ?: CrmShortCode::uniqueFor(self::class);
        });

        static::created(function (CrmQuotation $q) {
            if (!$q->quotation_no) {
                $q->quotation_no = 'QT-' . now()->format('y') . '-' . str_pad((string) $q->id, 5, '0', STR_PAD_LEFT);
                $q->saveQuietly();
            }
        });
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(CrmLead::class, 'lead_id')->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(CrmQuotationItem::class, 'quotation_id')->orderBy('sort_order');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Public, unguessable short link — what gets sent to the customer over WhatsApp,
     * e.g. https://oreksglobal.com/q/K7P2QXMA (base set in CRM → Settings).
     */
    public function getShareUrlAttribute(): string
    {
        return CrmShortCode::base() . '/q/' . CrmShortCode::ensure($this);
    }

    /** Link on this system itself, for staff previews (works without the website redirect). */
    public function getPdfUrlAttribute(): string
    {
        return url('/q/' . $this->share_token);
    }

    public function getCoverImageUrlAttribute(): ?string
    {
        return CrmMedia::url($this->cover_image);
    }
}
