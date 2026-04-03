<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Channel extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'code',
        'name',
        'logo',
        'api_key_1',
        'api_key_2',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_channels')
            ->using(UserChannel::class)
            ->withPivot('channel_key')
            ->withTimestamps();
    }
}
