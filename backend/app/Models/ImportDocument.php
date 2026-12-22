<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A file on an import PO: proforma invoice, payment proof, packing image,
 * transport/port receipt, cargo bill. Stored on the private `local` disk and
 * only ever streamed through the authenticated API (never a public URL) —
 * these are bank and supplier documents.
 */
class ImportDocument extends Model
{
    public const CATEGORIES = ['proforma', 'payment_proof', 'packing_image', 'transport', 'port', 'cargo_bill', 'delivery', 'other'];

    public const DISK = 'local';

    protected $fillable = ['order_id', 'item_id', 'payment_id', 'category', 'file_path', 'file_name', 'mime', 'size', 'uploaded_by'];

    protected $hidden = ['file_path'];

    protected $appends = ['url', 'is_image'];

    protected static function booted(): void
    {
        // Rows also go by FK cascade; callers that remove items/payments delete
        // through Eloquent first so the files don't outlive their rows.
        static::deleted(function (ImportDocument $doc) {
            Storage::disk(self::DISK)->delete($doc->file_path);
        });
    }

    public function getUrlAttribute(): string
    {
        return url('/api/imports/documents/' . $this->id . '/file');
    }

    public function getIsImageAttribute(): bool
    {
        return str_starts_with((string) $this->mime, 'image/');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
