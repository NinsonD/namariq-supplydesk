<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class RequestItem extends Model
{
    protected $fillable = [
        'material_id', 'category_id', 'material_name', 'unit', 'requested_quantity',
        'approved_quantity', 'approval_remarks', 'closed_quantity',
    ];

    public function dispatchItems(): HasMany
    {
        return $this->hasMany(DispatchItem::class);
    }

    public function receiptItems(): HasManyThrough
    {
        return $this->hasManyThrough(ReceiptItem::class, DispatchItem::class);
    }
}
