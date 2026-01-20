<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'created_by',
        'title',
        'content',
        'type',
        'target_batches',
        'expires_at',
        'status',
    ];

    protected $casts = [
        'target_batches' => 'array',
        'expires_at' => 'datetime',
    ];

    // Relationships
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Helper methods
    public function isActive()
    {
        return $this->status === 'active' && 
               (!$this->expires_at || $this->expires_at->isFuture());
    }

    public function isForBatch($batchId)
    {
        return !$this->target_batches || in_array($batchId, $this->target_batches);
    }
}