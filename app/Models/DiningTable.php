<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DiningTable extends Model
{
    protected $fillable = [
        'number',
        'label',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function tabs(): HasMany
    {
        return $this->hasMany(Tab::class);
    }

    public function openTabs(): HasMany
    {
        return $this->hasMany(Tab::class)
            ->where('status', Tab::STATUS_OPEN)
            ->orderBy('opened_at');
    }

    public function closedTabs(): HasMany
    {
        return $this->hasMany(Tab::class)
            ->where('status', Tab::STATUS_CLOSED)
            ->orderByDesc('closed_at');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function openTotal(): float
    {
        if ($this->relationLoaded('openTabs')) {
            return round((float) $this->openTabs->sum('total_amount'), 2);
        }

        return round((float) $this->openTabs()->sum('total_amount'), 2);
    }
}
