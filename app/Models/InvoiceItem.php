<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    protected $fillable = ['billing_id', 'description', 'quantity', 'unit_price', 'total_price'];

    public function billing()
    {
        return $this->belongsTo(Billing::class);
    }
}
