<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Tab extends Model
{
    public const STATUS_OPEN = 'open';
    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'dining_table_id',
        'identifier',
        'status',
        'split_count',
        'total_amount',
        'opened_at',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'dining_table_id' => 'integer',
            'split_count' => 'integer',
            'total_amount' => 'decimal:2',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function diningTable(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->orderByDesc('launched_at');
    }

    public function items(): HasManyThrough
    {
        return $this->hasManyThrough(OrderItem::class, Order::class);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_OPEN);
    }

    public function scopeClosed(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_CLOSED);
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function recalculateTotal(): float
    {
        $sum = (float) OrderItem::query()
            ->whereHas('order', function (Builder $query) {
                $query->where('tab_id', $this->id)
                    ->where('status', '!=', Order::STATUS_CANCELLED);
            })
            ->sum('subtotal');

        $total = round($sum, 2);
        $this->update(['total_amount' => $total]);

        return $total;
    }

    public function amountPerPerson(?int $people = null): float
    {
        $divisor = max(1, $people ?? (int) $this->split_count);

        return round(((float) $this->total_amount) / $divisor, 2);
    }
}
