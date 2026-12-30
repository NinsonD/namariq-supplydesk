<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReceiptItem extends Model
{
    protected $fillable = ['dispatch_item_id', 'received_quantity', 'damaged_quantity', 'missing_quantity'];

    public function dispatchItem(): BelongsTo
    {
        return $this->belongsTo(DispatchItem::class);
    }
}
