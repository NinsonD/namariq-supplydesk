<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryIssue extends Model
{
    protected $fillable = ['receipt_item_id', 'status', 'resolution', 'resolved_at', 'resolved_by', 'resolution_remarks'];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    public function receiptItem(): BelongsTo
    {
        return $this->belongsTo(ReceiptItem::class);
    }
}
