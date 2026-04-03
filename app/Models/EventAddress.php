<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventAddress extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'event_id',
        'is_primary',
        'sequence',
        'address_no',
        'sub_district_id',
        'district_id',
        'province_id',
        'gmap_url',
        'latitude',
        'longitude',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'sequence' => 'integer',
            'latitude' => 'decimal:8',
            'longitude' => 'decimal:8',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
