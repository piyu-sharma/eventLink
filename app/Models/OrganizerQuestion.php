<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrganizerQuestion extends Model
{
    /** @use HasFactory<\Database\Factories\OrganizerQuestionFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'event_id',
        'question_text_en',
        'question_text_th',
        'field_type',
        'field_options',
        'validation_rules',
        'sequence',
        'is_required',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'field_options' => 'array',
            'validation_rules' => 'array',
            'sequence' => 'integer',
            'is_required' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(OrganizerQuestionResponse::class);
    }
}
