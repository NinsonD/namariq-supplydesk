<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaterialRequest extends Model
{
    protected $table = 'requests';

    protected $fillable = [
        'reference', 'branch_id', 'created_by', 'submission_key', 'branch_snapshot',
        'requested_by', 'priority', 'status', 'remarks', 'approval_remarks', 'submitted_at', 'approved_at', 'completed_at',
    ];

    protected $hidden = ['submission_key'];

    protected function casts(): array
    {
        return [
            'branch_snapshot' => 'array',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(RequestItem::class, 'request_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(RequestLog::class, 'request_id')->orderBy('id');
    }

    public function dispatches(): HasMany
    {
        return $this->hasMany(Dispatch::class, 'request_id');
    }

    public function issues(): HasMany
    {
        return $this->hasMany(DeliveryIssue::class, 'request_id');
    }
}
