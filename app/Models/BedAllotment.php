<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BedAllotment extends Model
{
    // Bed allotment fields that can be saved from the allotment form.
    protected $fillable = [
        'bed_id',
        'patient_id',
        'allotment_date',
        'discharge_date',
        'status',
    ];

    // Each allotment belongs to one bed.
    public function bed(): BelongsTo
    {
        return $this->belongsTo(Bed::class);
    }

    // Each allotment belongs to one patient.
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    // Each bed allotment has one billing record.
    public function billing(): HasOne
    {
        return $this->hasOne(Billing::class);
    }
}
