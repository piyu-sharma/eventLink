<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizerQuestionResponse extends Model
{
    /** @use HasFactory<\Database\Factories\OrganizerQuestionResponseFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'organizer_question_id',
        'order_id',
        'response_value',
    ];

    public function question(): BelongsTo
    {
        return $this->belongsTo(OrganizerQuestion::class, 'organizer_question_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
