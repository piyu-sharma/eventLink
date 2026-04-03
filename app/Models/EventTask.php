<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventTask extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'event_id',
        'stage_id',
        'task_category_id',
        'team_id',
        'owner_id',
        'closed_by',
        'parent_id',
        'title',
        'description',
        'status',
        'priority',
        'plan_start_date',
        'plan_end_date',
        'actual_start_date',
        'actual_end_date',
        'sequence',
        'approval_complexity',
        'approval_requirements',
        'approval_work_quality',
        'approval_data_accuracy',
        'approval_comment',
        'approved_by',
        'approved_at',
        'revision_comment',
        'revision_due_date',
        'revision_requested_by',
        'revision_requested_at',
    ];

    protected function casts(): array
    {
        return [
            'plan_start_date' => 'datetime',
            'plan_end_date' => 'datetime',
            'actual_start_date' => 'datetime',
            'actual_end_date' => 'datetime',
            'approved_at' => 'datetime',
            'revision_due_date' => 'datetime',
            'revision_requested_at' => 'datetime',
            'sequence' => 'integer',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TaskCategory::class, 'task_category_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(EventTask::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(EventTask::class, 'parent_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(EventTaskAssignment::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(EventTaskLog::class);
    }

    public function folders(): HasMany
    {
        return $this->hasMany(TaskFolder::class, 'event_task_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TaskComment::class, 'event_task_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function revisionRequestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revision_requested_by');
    }

    public function revisionAttachments(): HasMany
    {
        return $this->hasMany(TaskRevisionAttachment::class, 'event_task_id');
    }
}
