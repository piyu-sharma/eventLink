<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamAuthorization extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'team_id',
        'authorization_id',
        'is_active',
        'permission_level',
        'remark',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'permission_level' => 'string',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function authorization(): BelongsTo
    {
        return $this->belongsTo(OrganizationAuthorization::class, 'authorization_id');
    }
}
