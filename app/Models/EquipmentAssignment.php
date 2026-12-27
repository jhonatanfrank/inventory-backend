<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EquipmentAssignment extends Model
{
    protected $fillable = [
        'equipment_id',
        'employee_id',
        'assigned_by',
        'assigned_at',
        'returned_at',
        'observation_handover',
        'observation_return',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function assigningUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(EquipmentAssignmentDocument::class);
    }
}
