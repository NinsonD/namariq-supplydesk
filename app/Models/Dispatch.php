<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Dispatch extends Model
{
    protected $fillable = [
        'reference', 'dispatch_date', 'prepared_by', 'dispatched_by', 'delivery_method',
        'driver_name', 'vehicle_number', 'tracking_reference', 'expected_delivery_date', 'remarks',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(DispatchItem::class);
    }

    public function receipt(): HasOne
    {
        return $this->hasOne(Receipt::class);
    }

    public function dispatcher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispatched_by');
    }
}
