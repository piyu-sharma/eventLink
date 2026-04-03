<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationCollaboration extends Model
{
    /** @use HasFactory<\Database\Factories\OrganizationCollaborationFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'organization_id',
        'collaborator_organization_id',
        'status',
        'invited_by',
        'accepted_at',
        'rejected_at',
    ];

    protected function casts(): array
    {
        return [
            'accepted_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }

    public function collaboratorOrganization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'collaborator_organization_id');
    }

    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }
}
