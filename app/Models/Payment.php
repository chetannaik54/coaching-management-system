<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'fee_id',
        'student_id',
        'razorpay_order_id',
        'razorpay_payment_id',
        'razorpay_signature',
        'amount',
        'paid_amount',
        'currency',
        'status',
        'payment_method',
        'payment_details',
        'notes',
        'paid_at',
        'receipt_number',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'payment_details' => 'array',
        'paid_at' => 'datetime',
    ];

    // Relationships
    public function fee()
    {
        return $this->belongsTo(Fee::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    // Scopes
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    public function scopeByStudent($query, $studentId)
    {
        return $query->where('student_id', $studentId);
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }

    // Helper methods
    public function isCompleted()
    {
        return $this->status === 'completed';
    }

    public function isPending()
    {
        return $this->status === 'pending';
    }

    public function isFailed()
    {
        return $this->status === 'failed';
    }

    public function isRefunded()
    {
        return $this->status === 'refunded';
    }

    public function generateReceiptNumber()
    {
        $prefix = 'RCP';
        $date = now()->format('Ymd');
        $sequence = str_pad($this->id, 4, '0', STR_PAD_LEFT);
        
        return $prefix . $date . $sequence;
    }

    public function getFormattedAmountAttribute()
    {
        return '₹' . number_format($this->amount, 2);
    }

    public function getFormattedPaidAmountAttribute()
    {
        return '₹' . number_format($this->paid_amount, 2);
    }

    public function getStatusBadgeAttribute()
    {
        $badges = [
            'pending' => 'bg-yellow-100 text-yellow-800',
            'processing' => 'bg-blue-100 text-blue-800',
            'completed' => 'bg-green-100 text-green-800',
            'failed' => 'bg-red-100 text-red-800',
            'refunded' => 'bg-gray-100 text-gray-800',
        ];

        return $badges[$this->status] ?? 'bg-gray-100 text-gray-800';
    }

    public function getPaymentMethodBadgeAttribute()
    {
        $badges = [
            'razorpay' => 'bg-purple-100 text-purple-800',
            'cash' => 'bg-green-100 text-green-800',
            'bank_transfer' => 'bg-blue-100 text-blue-800',
            'cheque' => 'bg-orange-100 text-orange-800',
        ];

        return $badges[$this->payment_method] ?? 'bg-gray-100 text-gray-800';
    }

    // Boot method to generate receipt number
    protected static function boot()
    {
        parent::boot();

        static::created(function ($payment) {
            if (!$payment->receipt_number) {
                $payment->update([
                    'receipt_number' => $payment->generateReceiptNumber()
                ]);
            }
        });
    }
}
