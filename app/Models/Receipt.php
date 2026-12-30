<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Receipt extends Model
{
    protected $fillable = ['recorded_by', 'received_by', 'receipt_date', 'remarks'];

    public function items(): HasMany
    {
        return $this->hasMany(ReceiptItem::class);
    }
}
