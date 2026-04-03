<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'code',
        'name',
        'label',
        'sequence',
        'requires_verification',
        'is_public',
        'can_be_reviewed',
        'is_active',
        'remark',
    ];

    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'requires_verification' => 'boolean',
            'is_public' => 'boolean',
            'can_be_reviewed' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('verified', 'verified_at', 'last_accessed_at')
            ->withTimestamps();
    }
}
