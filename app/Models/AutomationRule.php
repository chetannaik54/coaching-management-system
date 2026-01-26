<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AutomationRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'trigger_type',
        'conditions',
        'actions',
        'is_active',
        'branch_id',
        'priority',
        'description',
    ];

    protected $casts = [
        'conditions' => 'array',
        'actions' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Get the branch that owns the automation rule
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Get the automation logs for this rule
     */
    public function logs(): HasMany
    {
        return $this->hasMany(AutomationLog::class, 'rule_id');
    }

    /**
     * Scope to get active rules
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get rules by trigger type
     */
    public function scopeByTriggerType($query, string $triggerType)
    {
        return $query->where('trigger_type', $triggerType);
    }

    /**
     * Scope to get rules by branch
     */
    public function scopeByBranch($query, ?int $branchId)
    {
        if ($branchId) {
            return $query->where('branch_id', $branchId);
        }
        return $query->whereNull('branch_id'); // Global rules
    }

    /**
     * Check if the rule conditions are met
     */
    public function evaluateConditions(array $data): bool
    {
        $conditions = $this->conditions;
        
        foreach ($conditions as $condition) {
            if (!$this->evaluateCondition($condition, $data)) {
                return false;
            }
        }
        
        return true;
    }

    /**
     * Evaluate a single condition
     */
    private function evaluateCondition(array $condition, array $data): bool
    {
        $field = $condition['field'];
        $operator = $condition['operator'];
        $value = $condition['value'];
        
        if (!isset($data[$field])) {
            return false;
        }
        
        $dataValue = $data[$field];
        
        return match ($operator) {
            '=' => $dataValue == $value,
            '!=' => $dataValue != $value,
            '>' => $dataValue > $value,
            '>=' => $dataValue >= $value,
            '<' => $dataValue < $value,
            '<=' => $dataValue <= $value,
            'in' => in_array($dataValue, (array) $value),
            'not_in' => !in_array($dataValue, (array) $value),
            'contains' => str_contains($dataValue, $value),
            'starts_with' => str_starts_with($dataValue, $value),
            'ends_with' => str_ends_with($dataValue, $value),
            default => false,
        };
    }

    /**
     * Get the actions to execute
     */
    public function getActions(): array
    {
        return $this->actions ?? [];
    }
}