<?php

namespace App\Models;

use App\Events\FeePaymentReceived;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FeeRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'fee_id',
        'amount',
        'due_date',
        'paid_amount',
        'paid_date',
        'status',
        'payment_method',
        'transaction_id',
        'receipt_path',
        'notes',
        'recorded_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_date' => 'date',
        'paid_date' => 'date',
        'status' => 'string',
    ];

    protected static function booted()
    {
        static::updated(function ($feeRecord) {
            if ($feeRecord->wasChanged('paid_amount') && $feeRecord->paid_amount > $feeRecord->getOriginal('paid_amount')) {
                event(new FeePaymentReceived($feeRecord));
            }
        });
    }

    // Relationships
    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function fee()
    {
        return $this->belongsTo(Fee::class);
    }

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    public function scopeOverdue($query)
    {
        return $query->where('status', 'overdue');
    }

    public function scopePartial($query)
    {
        return $query->where('status', 'partial');
    }

    public function scopeByStudent($query, $studentId)
    {
        return $query->where('student_id', $studentId);
    }

    public function scopeByFee($query, $feeId)
    {
        return $query->where('fee_id', $feeId);
    }

    public function scopeDueBetween($query, $startDate, $endDate)
    {
        return $query->whereBetween('due_date', [$startDate, $endDate]);
    }

    public function scopeOverdueRecords($query)
    {
        return $query->where('due_date', '<', now())
                    ->whereIn('status', ['pending', 'partial']);
    }

    // Helper methods
    public function isPaid()
    {
        return $this->status === 'paid';
    }

    public function isPending()
    {
        return $this->status === 'pending';
    }

    public function isOverdue()
    {
        return $this->status === 'overdue' || 
               ($this->due_date < now() && in_array($this->status, ['pending', 'partial']));
    }

    public function isPartial()
    {
        return $this->status === 'partial';
    }

    public function getRemainingAmount()
    {
        return $this->amount - $this->paid_amount;
    }

    public function getPaymentPercentage()
    {
        return $this->amount > 0 ? round(($this->paid_amount / $this->amount) * 100, 2) : 0;
    }

    public function recordPayment($amount, $paymentMethod = null, $transactionId = null, $notes = null)
    {
        $newPaidAmount = $this->paid_amount + $amount;
        
        if ($newPaidAmount >= $this->amount) {
            $status = 'paid';
            $paidDate = now();
        } elseif ($newPaidAmount > 0) {
            $status = 'partial';
            $paidDate = $this->paid_date ?: now();
        } else {
            $status = 'pending';
            $paidDate = null;
        }

        $this->update([
            'paid_amount' => $newPaidAmount,
            'paid_date' => $paidDate,
            'status' => $status,
            'payment_method' => $paymentMethod ?: $this->payment_method,
            'transaction_id' => $transactionId ?: $this->transaction_id,
            'notes' => $notes ?: $this->notes,
            'recorded_by' => auth()->id(),
        ]);

        return $this;
    }

    public function updateStatus()
    {
        if ($this->paid_amount >= $this->amount) {
            $this->status = 'paid';
        } elseif ($this->paid_amount > 0) {
            $this->status = 'partial';
        } elseif ($this->due_date < now()) {
            $this->status = 'overdue';
        } else {
            $this->status = 'pending';
        }

        $this->save();
        return $this;
    }
}