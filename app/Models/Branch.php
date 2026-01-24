<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'address',
        'phone',
        'email',
        'status',
    ];

    protected $casts = [
        'status' => 'string',
    ];

    // Relationships
    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function students()
    {
        return $this->hasMany(Student::class);
    }

    public function batches()
    {
        return $this->hasMany(Batch::class);
    }

    public function leads()
    {
        return $this->hasMany(Lead::class);
    }

    public function fees()
    {
        return $this->hasMany(Fee::class);
    }

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }

    public function feeStructures()
    {
        return $this->hasMany(FeeStructure::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeInactive($query)
    {
        return $query->where('status', 'inactive');
    }

    // Hierarchical data access methods
    public function getActiveBatches()
    {
        return $this->batches()->where('status', 'active')->get();
    }

    public function getActiveEmployees()
    {
        return $this->employees()->where('status', 'active')->get();
    }

    public function getTotalStudents()
    {
        return $this->students()->count();
    }

    public function getTotalExpenses($startDate = null, $endDate = null)
    {
        $query = $this->expenses();
        
        if ($startDate && $endDate) {
            $query->whereBetween('expense_date', [$startDate, $endDate]);
        }
        
        return $query->sum('amount');
    }

    public function getCurrentFeeStructures()
    {
        return $this->feeStructures()
                   ->active()
                   ->current()
                   ->get();
    }
}