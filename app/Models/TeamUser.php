<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class TeamUser extends Pivot
{
    use HasUuids;

    protected $table = 'team_user';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'team_id',
        'user_id',
        'email',
        'invite_expire_date',
        'role',
        'joined_at',
        'is_active',
        'remark',
    ];

    protected function casts(): array
    {
        return [
            'invite_expire_date' => 'datetime',
            'joined_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
