<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ContactLink extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'contact_links';

    protected $fillable = [
        'linkable_id',
        'linkable_type',
        'platform',
        'url',
    ];

    public function linkable(): MorphTo
    {
        return $this->morphTo();
    }
}
