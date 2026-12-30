<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Material extends Model
{
    public const UNITS = ['Piece', 'Box', 'Pack', 'Ream', 'Roll', 'Bottle', 'Set', 'Carton'];

    protected $fillable = [
        'category_id', 'code', 'name', 'description', 'unit', 'image_path',
        'is_active', 'max_quantity', 'display_order',
    ];

    protected $hidden = ['image_path'];

    protected $appends = ['image_url'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeRequestable(Builder $query): Builder
    {
        return $query->where('is_active', true)->whereHas('category', fn (Builder $category) => $category->where('is_active', true));
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path ? route('catalogue.image', $this, false) : null;
    }
}
