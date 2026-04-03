<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class EventAttachment extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'attachable_id',
        'attachable_type',
        'file_name',
        'file_size',
        'file_type',
        'url',
        'description',
        'is_public',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'float',
            'is_public' => 'boolean',
        ];
    }

    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }
}
