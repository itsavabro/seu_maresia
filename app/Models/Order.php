<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PREPARING = 'preparing';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'tab_id',
        'created_by',
        'status',
        'notes',
        'launched_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'tab_id' => 'integer',
            'created_by' => 'integer',
            'launched_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function tab(): BelongsTo
    {
        return $this->belongsTo(Tab::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeActiveForKitchen(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_PENDING, self::STATUS_PREPARING])
            ->orderBy('launched_at')
            ->orderBy('id');
    }

    public function totalAmount(): float
    {
        if ($this->relationLoaded('items')) {
            return round((float) $this->items->sum('subtotal'), 2);
        }

        return round((float) $this->items()->sum('subtotal'), 2);
    }
}
