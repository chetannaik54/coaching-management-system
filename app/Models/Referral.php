<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Referral extends Model
{
    use HasFactory;

    protected $fillable = [
        'referrer_id',
        'referred_student_id',
        'referral_code',
        'referred_email',
        'referral_bonus',
        'status',
        'expiry_date',
    ];

    protected $casts = [
        'referral_bonus' => 'decimal:2',
        'expiry_date' => 'date',
    ];

    public function referrer()
    {
        return $this->belongsTo(Student::class, 'referrer_id');
    }

    public function referredStudent()
    {
        return $this->belongsTo(Student::class, 'referred_student_id');
    }

    public function isPending()
    {
        return $this->status === 'pending';
    }

    public function isConverted()
    {
        return $this->status === 'converted';
    }

    public function isExpired()
    {
        return $this->expiry_date->isPast();
    }
}
