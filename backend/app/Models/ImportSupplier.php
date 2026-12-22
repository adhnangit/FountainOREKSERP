<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A company in India that machines are imported from. */
class ImportSupplier extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'contact_person', 'phone', 'whatsapp', 'email', 'city', 'state', 'country',
        'gst_no', 'website', 'address', 'bank_details', 'notes', 'is_active', 'created_by',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function orders(): HasMany
    {
        return $this->hasMany(ImportOrder::class, 'supplier_id');
    }
}
