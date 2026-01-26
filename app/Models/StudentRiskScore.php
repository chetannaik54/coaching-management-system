<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentRiskScore extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'attendance_risk',
        'performance_risk',
        'payment_risk',
        'overall_risk',
        'risk_factors',
        'calculated_at',
        'previous_score',
        'trend',
    ];

    protected $casts = [
        'attendance_risk' => 'decimal:2',
        'performance_risk' => 'decimal:2',
        'payment_risk' => 'decimal:2',
        'overall_risk' => 'decimal:2',
        'previous_score' => 'decimal:2',
        'risk_factors' => 'array',
        'calculated_at' => 'datetime',
    ];

    /**
     * Get the student that owns this risk score
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Scope to get high risk students
     */
    public function scopeHighRisk($query)
    {
        return $query->where('overall_risk', '>=', 0.7);
    }

    /**
     * Scope to get medium risk students
     */
    public function scopeMediumRisk($query)
    {
        return $query->whereBetween('overall_risk', [0.4, 0.69]);
    }

    /**
     * Scope to get low risk students
     */
    public function scopeLowRisk($query)
    {
        return $query->where('overall_risk', '<', 0.4);
    }

    /**
     * Scope to get students with increasing risk
     */
    public function scopeIncreasingRisk($query)
    {
        return $query->where('trend', 'increasing');
    }

    /**
     * Get risk level as string
     */
    public function getRiskLevel(): string
    {
        if ($this->overall_risk >= 0.8) {
            return 'critical';
        } elseif ($this->overall_risk >= 0.6) {
            return 'high';
        } elseif ($this->overall_risk >= 0.4) {
            return 'medium';
        } else {
            return 'low';
        }
    }

    /**
     * Get risk color for UI
     */
    public function getRiskColor(): string
    {
        return match ($this->getRiskLevel()) {
            'critical' => 'red',
            'high' => 'orange',
            'medium' => 'yellow',
            'low' => 'green',
            default => 'gray',
        };
    }

    /**
     * Get primary risk factors
     */
    public function getPrimaryRiskFactors(): array
    {
        $factors = [];
        
        if ($this->attendance_risk >= 0.6) {
            $factors[] = 'Poor Attendance';
        }
        
        if ($this->performance_risk >= 0.6) {
            $factors[] = 'Declining Performance';
        }
        
        if ($this->payment_risk >= 0.6) {
            $factors[] = 'Payment Issues';
        }
        
        return $factors;
    }

    /**
     * Calculate trend based on previous score
     */
    public function calculateTrend(): string
    {
        if (!$this->previous_score) {
            return 'stable';
        }
        
        $difference = $this->overall_risk - $this->previous_score;
        
        if ($difference > 0.1) {
            return 'increasing';
        } elseif ($difference < -0.1) {
            return 'decreasing';
        } else {
            return 'stable';
        }
    }

    /**
     * Update risk score with trend calculation
     */
    public function updateScore(array $scores): void
    {
        $this->update([
            'previous_score' => $this->overall_risk,
            'attendance_risk' => $scores['attendance_risk'],
            'performance_risk' => $scores['performance_risk'],
            'payment_risk' => $scores['payment_risk'],
            'overall_risk' => $scores['overall_risk'],
            'risk_factors' => $scores['risk_factors'],
            'calculated_at' => now(),
            'trend' => $this->calculateTrend(),
        ]);
    }
}