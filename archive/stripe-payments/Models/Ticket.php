<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    /** @use HasFactory<\Database\Factories\TicketFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'event_id',
        'name',
        'description',
        'price',
        'quantity',
        'max_per_user',
        'quantity_sold',
        'is_active',
        'sales_start_at',
        'sales_end_at',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'quantity' => 'integer',
            'max_per_user' => 'integer',
            'quantity_sold' => 'integer',
            'is_active' => 'boolean',
            'sales_start_at' => 'datetime',
            'sales_end_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function promotions(): HasMany
    {
        return $this->hasMany(Promotion::class);
    }

    public function isAvailable(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->quantity !== null && $this->quantity_sold >= $this->quantity) {
            return false;
        }

        return true;
    }

    public function getRemainingQuantity(): ?int
    {
        if ($this->quantity === null) {
            return null;
        }

        return max(0, $this->quantity - $this->quantity_sold);
    }

    public function hasUserPurchased(string $userId): bool
    {
        return $this->orderItems()
            ->whereHas('order', function ($query) use ($userId) {
                $query->where('user_id', $userId)
                    ->where('status', '!=', 'cancelled');
            })
            ->exists();
    }

    public function getUserPurchasedQuantity(string $userId): int
    {
        return $this->orderItems()
            ->whereHas('order', function ($query) use ($userId) {
                $query->where('user_id', $userId)
                    ->where('status', '!=', 'cancelled');
            })
            ->sum('quantity');
    }

    public function canUserPurchase(string $userId, int $requestedQuantity = 1): bool
    {
        if (! $this->isAvailable()) {
            return false;
        }

        if ($this->max_per_user !== null) {
            $currentUserQuantity = $this->getUserPurchasedQuantity($userId);
            if ($currentUserQuantity + $requestedQuantity > $this->max_per_user) {
                return false;
            }
        }

        $remainingQuantity = $this->getRemainingQuantity();
        if ($remainingQuantity !== null && $requestedQuantity > $remainingQuantity) {
            return false;
        }

        return true;
    }
}
