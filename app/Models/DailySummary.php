<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailySummary extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'summary_date',
        'attendance_percentage',
        'fees_collected_amount',
        'fees_collected_count',
        'fees_overdue_count',
        'fees_overdue_amount',
        'students_at_risk_count',
        'pending_tasks_count',
        'summary_data',
        'health_score',
        'key_alerts',
        'action_items',
    ];

    protected $casts = [
        'summary_date' => 'date',
        'attendance_percentage' => 'decimal:2',
        'fees_collected_amount' => 'decimal:2',
        'fees_overdue_amount' => 'decimal:2',
        'fees_collected_count' => 'integer',
        'fees_overdue_count' => 'integer',
        'students_at_risk_count' => 'integer',
        'pending_tasks_count' => 'integer',
        'health_score' => 'decimal:2',
        'summary_data' => 'array',
        'key_alerts' => 'array',
        'action_items' => 'array',
    ];

    /**
     * Get the branch that owns this summary
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Scope to get summaries for a specific date
     */
    public function scopeForDate($query, $date)
    {
        return $query->where('summary_date', $date);
    }

    /**
     * Scope to get recent summaries
     */
    public function scopeRecent($query, int $days = 7)
    {
        return $query->where('summary_date', '>=', now()->subDays($days));
    }

    /**
     * Scope to get summaries with low health scores
     */
    public function scopeLowHealth($query)
    {
        return $query->where('health_score', '<', 0.6);
    }

    /**
     * Get health status as string
     */
    public function getHealthStatus(): string
    {
        if ($this->health_score >= 0.8) {
            return 'excellent';
        } elseif ($this->health_score >= 0.6) {
            return 'good';
        } elseif ($this->health_score >= 0.4) {
            return 'fair';
        } else {
            return 'poor';
        }
    }

    /**
     * Get health color for UI
     */
    public function getHealthColor(): string
    {
        return match ($this->getHealthStatus()) {
            'excellent' => 'green',
            'good' => 'blue',
            'fair' => 'yellow',
            'poor' => 'red',
            default => 'gray',
        };
    }

    /**
     * Get comparison with previous day
     */
    public function getComparison(): array
    {
        $previousSummary = static::where('branch_id', $this->branch_id)
            ->where('summary_date', $this->summary_date->subDay())
            ->first();

        if (!$previousSummary) {
            return [];
        }

        return [
            'attendance_change' => $this->attendance_percentage - $previousSummary->attendance_percentage,
            'fees_collected_change' => $this->fees_collected_amount - $previousSummary->fees_collected_amount,
            'overdue_change' => $this->fees_overdue_count - $previousSummary->fees_overdue_count,
            'risk_students_change' => $this->students_at_risk_count - $previousSummary->students_at_risk_count,
            'health_score_change' => $this->health_score - $previousSummary->health_score,
        ];
    }

    /**
     * Get formatted summary for WhatsApp
     */
    public function getWhatsAppSummary(): string
    {
        $status = $this->getHealthStatus();
        $statusEmoji = match ($status) {
            'excellent' => '🟢',
            'good' => '🔵',
            'fair' => '🟡',
            'poor' => '🔴',
            default => '⚪',
        };

        $summary = "📊 *Daily Institute Summary* - " . $this->summary_date->format('d M Y') . "\n\n";
        $summary .= "{$statusEmoji} *Health Score:* " . round($this->health_score * 100) . "% ({$status})\n\n";
        
        $summary .= "📈 *Today's Metrics:*\n";
        $summary .= "• Attendance: " . round($this->attendance_percentage) . "%\n";
        $summary .= "• Fees Collected: ₹" . number_format($this->fees_collected_amount) . " ({$this->fees_collected_count} payments)\n";
        $summary .= "• Overdue Fees: {$this->fees_overdue_count} students (₹" . number_format($this->fees_overdue_amount) . ")\n";
        $summary .= "• Students at Risk: {$this->students_at_risk_count}\n";
        $summary .= "• Pending Tasks: {$this->pending_tasks_count}\n\n";

        if (!empty($this->key_alerts)) {
            $summary .= "⚠️ *Key Alerts:*\n";
            foreach ($this->key_alerts as $alert) {
                $summary .= "• {$alert}\n";
            }
            $summary .= "\n";
        }

        if (!empty($this->action_items)) {
            $summary .= "✅ *Action Items:*\n";
            foreach ($this->action_items as $item) {
                $summary .= "• {$item}\n";
            }
        }

        return $summary;
    }

    /**
     * Generate action items based on data
     */
    public function generateActionItems(): array
    {
        $items = [];

        if ($this->attendance_percentage < 75) {
            $items[] = "Review attendance patterns - below 75%";
        }

        if ($this->fees_overdue_count > 10) {
            $items[] = "Follow up on {$this->fees_overdue_count} overdue payments";
        }

        if ($this->students_at_risk_count > 5) {
            $items[] = "Schedule counselling for {$this->students_at_risk_count} at-risk students";
        }

        if ($this->pending_tasks_count > 20) {
            $items[] = "Review and prioritize {$this->pending_tasks_count} pending tasks";
        }

        return $items;
    }
}