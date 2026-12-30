<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Branch extends Model
{
    protected $fillable = [
        'code', 'name', 'legal_entity', 'email', 'contact_person',
        'contact_number', 'delivery_address', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function account(): HasOne
    {
        return $this->hasOne(User::class);
    }
}
