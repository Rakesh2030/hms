<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Billing extends Model
{
    // Billing fields that can be mass assigned.
    protected $fillable = [
        'patient_id',
        'amount',
        'payment_status',
        'billing_date',
        'notes',
        'invoice_number',
        'bed_allotment_id',
        'gateway',
        'gateway_order_id',
        'transaction_id',
        'paid_at',
    ];

    // Attribute casting.
    protected $casts = [
        'paid_at' => 'datetime',
        'amount' => 'decimal:2',
    ];

    // Each bill belongs to one patient.
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    // Each bill can have multiple invoice items.
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    // Each bill belongs to one bed allotment.
    public function bedAllotment(): BelongsTo
    {
        return $this->belongsTo(BedAllotment::class);
    }
}
