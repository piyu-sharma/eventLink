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

    // Relationships
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    // Helper methods
    public function isAvailable(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $now = now();

        if ($this->sales_start_at && $now->isBefore($this->sales_start_at)) {
            return false;
        }

        if ($this->sales_end_at && $now->isAfter($this->sales_end_at)) {
            return false;
        }

        if ($this->quantity !== null && $this->quantity_sold >= $this->quantity) {
            return false;
        }

        return true;
    }

    public function remainingQuantity(): ?int
    {
        if ($this->quantity === null) {
            return null;
        }

        return max(0, $this->quantity - $this->quantity_sold);
    }
}
