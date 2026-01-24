<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Doubt extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'batch_id',
        'subject',
        'question',
        'attachments',
        'answer',
        'answered_by',
        'answered_at',
        'status',
    ];

    protected $casts = [
        'attachments' => 'array',
        'answered_at' => 'datetime',
    ];

    // Relationships
    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function batch()
    {
        return $this->belongsTo(Batch::class);
    }

    public function answeredBy()
    {
        return $this->belongsTo(User::class, 'answered_by');
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeAnswered($query)
    {
        return $query->where('status', 'answered');
    }

    public function scopeArchived($query)
    {
        return $query->where('status', 'archived');
    }

    public function scopeByStudent($query, $studentId)
    {
        return $query->where('student_id', $studentId);
    }

    public function scopeByBatch($query, $batchId)
    {
        return $query->where('batch_id', $batchId);
    }

    public function scopeBySubject($query, $subject)
    {
        return $query->where('subject', 'like', "%{$subject}%");
    }

    public function scopeRecent($query, $days = 7)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    public function scopeUnansweredForDays($query, $days = 3)
    {
        return $query->where('status', 'pending')
                    ->where('created_at', '<=', now()->subDays($days));
    }

    // Helper methods
    public function isPending()
    {
        return $this->status === 'pending';
    }

    public function isAnswered()
    {
        return $this->status === 'answered';
    }

    // Computed properties and accessor methods
    public function isArchived()
    {
        return $this->status === 'archived';
    }

    public function canBeAnswered()
    {
        return $this->status === 'pending';
    }

    public function canBeArchived()
    {
        return $this->status === 'answered';
    }

    public function getDaysWaitingForAnswer()
    {
        if ($this->isAnswered()) {
            return $this->created_at->diffInDays($this->answered_at);
        }

        return $this->created_at->diffInDays(now());
    }

    public function getFormattedQuestion()
    {
        return nl2br(e($this->question));
    }

    public function getFormattedAnswer()
    {
        return $this->answer ? nl2br(e($this->answer)) : null;
    }

    public function getStatusColor()
    {
        return match($this->status) {
            'pending' => 'yellow',
            'answered' => 'green',
            'archived' => 'gray',
            default => 'gray'
        };
    }

    public function getStatusLabel()
    {
        return match($this->status) {
            'pending' => 'Pending',
            'answered' => 'Answered',
            'archived' => 'Archived',
            default => 'Unknown'
        };
    }

    public function getPriorityLevel()
    {
        $daysWaiting = $this->getDaysWaitingForAnswer();
        
        if ($daysWaiting >= 7) {
            return 'high';
        } elseif ($daysWaiting >= 3) {
            return 'medium';
        } else {
            return 'low';
        }
    }

    public function getPriorityColor()
    {
        return match($this->getPriorityLevel()) {
            'high' => 'red',
            'medium' => 'yellow',
            'low' => 'green',
            default => 'gray'
        };
    }

    public function getAttachmentUrls()
    {
        if (!$this->attachments || !is_array($this->attachments)) {
            return [];
        }

        return array_map(function ($attachment) {
            return asset('storage/' . $attachment);
        }, $this->attachments);
    }

    public function hasAttachments()
    {
        return !empty($this->attachments) && is_array($this->attachments) && count($this->attachments) > 0;
    }

    public function answerDoubt(User $teacher, string $answer)
    {
        $this->update([
            'answer' => $answer,
            'answered_by' => $teacher->id,
            'answered_at' => now(),
            'status' => 'answered'
        ]);

        return $this;
    }

    public function archiveDoubt()
    {
        $this->update(['status' => 'archived']);
        return $this;
    }

    public function reopenDoubt()
    {
        $this->update([
            'status' => 'pending',
            'answer' => null,
            'answered_by' => null,
            'answered_at' => null
        ]);

        return $this;
    }

    public function getResponseTime()
    {
        if (!$this->answered_at) {
            return null;
        }

        return $this->created_at->diffForHumans($this->answered_at, true);
    }

    public static function getUrgentDoubts($days = 3)
    {
        return static::unansweredForDays($days)
            ->with(['student', 'batch'])
            ->orderBy('created_at')
            ->get();
    }

    public static function getDoubtStats($startDate = null, $endDate = null)
    {
        $query = static::query();

        if ($startDate) {
            $query->where('created_at', '>=', $startDate);
        }

        if ($endDate) {
            $query->where('created_at', '<=', $endDate);
        }

        $doubts = $query->get();

        return [
            'total' => $doubts->count(),
            'pending' => $doubts->where('status', 'pending')->count(),
            'answered' => $doubts->where('status', 'answered')->count(),
            'archived' => $doubts->where('status', 'archived')->count(),
            'average_response_time' => $doubts->where('answered_at', '!=', null)
                ->avg(function ($doubt) {
                    return $doubt->created_at->diffInHours($doubt->answered_at);
                })
        ];
    }
}