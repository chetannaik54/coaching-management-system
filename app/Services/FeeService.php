<?php

namespace App\Services;

use App\Models\Fee;
use App\Models\FeeRecord;
use App\Models\Student;
use App\Models\Batch;
use App\Models\Enrollment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class FeeService
{
    /**
     * Assign a fee to a student
     */
    public function assignFeeToStudent(Fee $fee, Student $student, array $options = []): FeeRecord
    {
        // Check if fee record already exists
        $existingRecord = FeeRecord::where('student_id', $student->id)
            ->where('fee_id', $fee->id)
            ->first();

        if ($existingRecord) {
            throw new \Exception('Fee already assigned to this student');
        }

        // Calculate due date based on fee type
        $dueDate = $this->calculateDueDate($fee, $options['due_date'] ?? null);

        return FeeRecord::create([
            'student_id' => $student->id,
            'fee_id' => $fee->id,
            'amount' => $options['amount'] ?? $fee->amount,
            'due_date' => $dueDate,
            'status' => 'pending',
            'recorded_by' => auth()->id(),
            'notes' => $options['notes'] ?? null,
        ]);
    }

    /**
     * Assign fee to all students in a batch
     */
    public function assignFeeToBatch(Fee $fee, Batch $batch, array $options = []): array
    {
        $results = [];
        $errors = [];

        // Get all active students in the batch
        $students = $batch->students()
            ->where('students.status', 'active')
            ->get();

        DB::beginTransaction();
        
        try {
            foreach ($students as $student) {
                try {
                    $feeRecord = $this->assignFeeToStudent($fee, $student, $options);
                    $results[] = $feeRecord;
                } catch (\Exception $e) {
                    $errors[] = [
                        'student_id' => $student->id,
                        'student_name' => $student->name,
                        'error' => $e->getMessage()
                    ];
                }
            }

            DB::commit();

            Log::info('Bulk fee assignment completed', [
                'fee_id' => $fee->id,
                'batch_id' => $batch->id,
                'successful_assignments' => count($results),
                'errors' => count($errors)
            ]);

            return [
                'successful' => $results,
                'errors' => $errors,
                'total_students' => $students->count(),
                'successful_count' => count($results),
                'error_count' => count($errors)
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Bulk fee assignment failed', [
                'fee_id' => $fee->id,
                'batch_id' => $batch->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Assign fee to multiple students
     */
    public function assignFeeToStudents(Fee $fee, array $studentIds, array $options = []): array
    {
        $results = [];
        $errors = [];

        $students = Student::whereIn('id', $studentIds)
            ->where('status', 'active')
            ->get();

        DB::beginTransaction();
        
        try {
            foreach ($students as $student) {
                try {
                    $feeRecord = $this->assignFeeToStudent($fee, $student, $options);
                    $results[] = $feeRecord;
                } catch (\Exception $e) {
                    $errors[] = [
                        'student_id' => $student->id,
                        'student_name' => $student->name,
                        'error' => $e->getMessage()
                    ];
                }
            }

            DB::commit();

            Log::info('Multiple fee assignment completed', [
                'fee_id' => $fee->id,
                'student_count' => count($studentIds),
                'successful_assignments' => count($results),
                'errors' => count($errors)
            ]);

            return [
                'successful' => $results,
                'errors' => $errors,
                'total_students' => count($studentIds),
                'successful_count' => count($results),
                'error_count' => count($errors)
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Multiple fee assignment failed', [
                'fee_id' => $fee->id,
                'student_ids' => $studentIds,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Auto-assign fees to new student based on their batch enrollments
     */
    public function autoAssignFeesToStudent(Student $student): array
    {
        $results = [];
        $errors = [];

        // Get all active fees applicable to the student's batches
        $batchIds = $student->batches()->pluck('batches.id');
        
        $fees = Fee::where('status', 'active')
            ->where(function ($query) use ($batchIds) {
                $query->where('applicable_to', 'student')
                      ->orWhere(function ($q) use ($batchIds) {
                          $q->where('applicable_to', 'batch')
                            ->whereIn('batch_id', $batchIds);
                      });
            })
            ->get();

        foreach ($fees as $fee) {
            try {
                // Check if already assigned
                $existingRecord = FeeRecord::where('student_id', $student->id)
                    ->where('fee_id', $fee->id)
                    ->first();

                if (!$existingRecord) {
                    $feeRecord = $this->assignFeeToStudent($fee, $student);
                    $results[] = $feeRecord;
                }
            } catch (\Exception $e) {
                $errors[] = [
                    'fee_id' => $fee->id,
                    'fee_name' => $fee->name,
                    'error' => $e->getMessage()
                ];
            }
        }

        Log::info('Auto fee assignment completed', [
            'student_id' => $student->id,
            'successful_assignments' => count($results),
            'errors' => count($errors)
        ]);

        return [
            'successful' => $results,
            'errors' => $errors,
            'successful_count' => count($results),
            'error_count' => count($errors)
        ];
    }

    /**
     * Record a payment for a fee record
     */
    public function recordPayment(FeeRecord $feeRecord, array $paymentData): FeeRecord
    {
        $amount = $paymentData['amount'];
        $paymentMethod = $paymentData['payment_method'] ?? 'cash';
        $transactionId = $paymentData['transaction_id'] ?? null;
        $notes = $paymentData['notes'] ?? null;
        $receiptPath = $paymentData['receipt_path'] ?? null;

        // Validate payment amount
        $remainingAmount = $feeRecord->getRemainingAmount();
        if ($amount > $remainingAmount) {
            throw new \Exception('Payment amount exceeds remaining fee amount');
        }

        DB::beginTransaction();
        
        try {
            // Update fee record
            $newPaidAmount = $feeRecord->paid_amount + $amount;
            
            $status = 'pending';
            $paidDate = $feeRecord->paid_date;
            
            if ($newPaidAmount >= $feeRecord->amount) {
                $status = 'paid';
                $paidDate = now();
            } elseif ($newPaidAmount > 0) {
                $status = 'partial';
                $paidDate = $paidDate ?: now();
            }

            $feeRecord->update([
                'paid_amount' => $newPaidAmount,
                'paid_date' => $paidDate,
                'status' => $status,
                'payment_method' => $paymentMethod,
                'transaction_id' => $transactionId,
                'receipt_path' => $receiptPath,
                'notes' => $notes,
                'recorded_by' => auth()->id(),
            ]);

            DB::commit();

            Log::info('Payment recorded successfully', [
                'fee_record_id' => $feeRecord->id,
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'new_status' => $status
            ]);

            return $feeRecord->fresh();

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Payment recording failed', [
                'fee_record_id' => $feeRecord->id,
                'amount' => $amount,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Calculate due date based on fee type
     */
    protected function calculateDueDate(Fee $fee, $customDueDate = null): Carbon
    {
        if ($customDueDate) {
            return Carbon::parse($customDueDate);
        }

        $now = now();
        
        switch ($fee->type) {
            case 'monthly':
                return $now->addMonth();
            case 'quarterly':
                return $now->addMonths(3);
            case 'yearly':
                return $now->addYear();
            case 'one-time':
            default:
                return $now->addDays(30); // Default 30 days
        }
    }

    /**
     * Get fee summary for a student
     */
    public function getStudentFeeSummary(Student $student): array
    {
        $feeRecords = FeeRecord::where('student_id', $student->id)
            ->with('fee')
            ->get();

        $summary = [
            'total_fees' => $feeRecords->sum('amount'),
            'total_paid' => $feeRecords->sum('paid_amount'),
            'total_pending' => $feeRecords->where('status', '!=', 'paid')->sum(function ($record) {
                return $record->amount - $record->paid_amount;
            }),
            'overdue_amount' => $feeRecords->where('status', 'overdue')->sum(function ($record) {
                return $record->amount - $record->paid_amount;
            }),
            'pending_count' => $feeRecords->where('status', 'pending')->count(),
            'overdue_count' => $feeRecords->where('status', 'overdue')->count(),
            'paid_count' => $feeRecords->where('status', 'paid')->count(),
            'partial_count' => $feeRecords->where('status', 'partial')->count(),
        ];

        return $summary;
    }

    /**
     * Get fee collection summary for a batch
     */
    public function getBatchFeeSummary(Batch $batch): array
    {
        $students = $batch->students()->where('students.status', 'active')->get();
        $studentIds = $students->pluck('id');

        $feeRecords = FeeRecord::whereIn('student_id', $studentIds)
            ->with(['fee', 'student'])
            ->get();

        $summary = [
            'total_students' => $students->count(),
            'total_fees' => $feeRecords->sum('amount'),
            'total_collected' => $feeRecords->sum('paid_amount'),
            'total_pending' => $feeRecords->where('status', '!=', 'paid')->sum(function ($record) {
                return $record->amount - $record->paid_amount;
            }),
            'collection_percentage' => $feeRecords->sum('amount') > 0 
                ? round(($feeRecords->sum('paid_amount') / $feeRecords->sum('amount')) * 100, 2)
                : 0,
            'students_with_dues' => $feeRecords->where('status', '!=', 'paid')
                ->pluck('student_id')
                ->unique()
                ->count(),
        ];

        return $summary;
    }

    /**
     * Update overdue fee records
     */
    public function updateOverdueFees(): int
    {
        $overdueCount = FeeRecord::where('due_date', '<', now())
            ->whereIn('status', ['pending', 'partial'])
            ->update(['status' => 'overdue']);

        Log::info('Updated overdue fees', ['count' => $overdueCount]);

        return $overdueCount;
    }

    /**
     * Calculate and update all fee statuses automatically
     */
    public function calculateAndUpdateAllFeeStatuses(): array
    {
        $results = [
            'updated_to_overdue' => 0,
            'updated_to_paid' => 0,
            'updated_to_partial' => 0,
            'total_processed' => 0,
            'errors' => []
        ];

        try {
            DB::beginTransaction();

            // Update overdue records
            $results['updated_to_overdue'] = $this->updateOverdueFees();

            // Get all fee records that need status recalculation
            $feeRecords = FeeRecord::whereIn('status', ['pending', 'partial', 'overdue'])
                ->get();

            foreach ($feeRecords as $feeRecord) {
                try {
                    $oldStatus = $feeRecord->status;
                    $newStatus = $this->calculateFeeStatus($feeRecord);
                    
                    if ($oldStatus !== $newStatus) {
                        $feeRecord->update(['status' => $newStatus]);
                        
                        switch ($newStatus) {
                            case 'paid':
                                $results['updated_to_paid']++;
                                break;
                            case 'partial':
                                $results['updated_to_partial']++;
                                break;
                        }
                    }
                    
                    $results['total_processed']++;
                    
                } catch (\Exception $e) {
                    $results['errors'][] = [
                        'fee_record_id' => $feeRecord->id,
                        'student_name' => $feeRecord->student->name ?? 'Unknown',
                        'error' => $e->getMessage()
                    ];
                }
            }

            DB::commit();

            Log::info('Fee status calculation completed', $results);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Fee status calculation failed', ['error' => $e->getMessage()]);
            throw $e;
        }

        return $results;
    }

    /**
     * Calculate the correct status for a fee record
     */
    public function calculateFeeStatus(FeeRecord $feeRecord): string
    {
        // If fully paid
        if ($feeRecord->paid_amount >= $feeRecord->amount) {
            return 'paid';
        }
        
        // If partially paid
        if ($feeRecord->paid_amount > 0) {
            return 'partial';
        }
        
        // If overdue (no payment and past due date)
        if ($feeRecord->due_date < now()) {
            return 'overdue';
        }
        
        // Default to pending
        return 'pending';
    }

    /**
     * Get comprehensive fee summary for owner dashboard
     */
    public function getOwnerDashboardFeeSummary(int $branchId = null): array
    {
        $query = FeeRecord::with(['student', 'fee']);
        
        if ($branchId) {
            $query->whereHas('student', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            });
        }

        $feeRecords = $query->get();

        $today = now()->startOfDay();
        $thisMonth = now()->startOfMonth();
        $thisYear = now()->startOfYear();

        $summary = [
            // Overall totals
            'total_fees_amount' => $feeRecords->sum('amount'),
            'total_collected' => $feeRecords->sum('paid_amount'),
            'total_pending' => $feeRecords->where('status', '!=', 'paid')->sum(function ($record) {
                return $record->amount - $record->paid_amount;
            }),
            'total_overdue' => $feeRecords->where('status', 'overdue')->sum(function ($record) {
                return $record->amount - $record->paid_amount;
            }),

            // Collection percentage
            'collection_percentage' => 0,

            // Status counts
            'pending_count' => $feeRecords->where('status', 'pending')->count(),
            'paid_count' => $feeRecords->where('status', 'paid')->count(),
            'overdue_count' => $feeRecords->where('status', 'overdue')->count(),
            'partial_count' => $feeRecords->where('status', 'partial')->count(),

            // Today's collections
            'today_collections' => $feeRecords->where('paid_date', $today)->sum('paid_amount'),
            'today_payments_count' => $feeRecords->where('paid_date', $today)->count(),

            // This month's collections
            'month_collections' => $feeRecords->where('paid_date', '>=', $thisMonth)->sum('paid_amount'),
            'month_payments_count' => $feeRecords->where('paid_date', '>=', $thisMonth)->count(),

            // This year's collections
            'year_collections' => $feeRecords->where('paid_date', '>=', $thisYear)->sum('paid_amount'),

            // Due this week
            'due_this_week' => $feeRecords->whereBetween('due_date', [
                now()->startOfWeek(),
                now()->endOfWeek()
            ])->whereIn('status', ['pending', 'partial'])->sum(function ($record) {
                return $record->amount - $record->paid_amount;
            }),

            // Due this month
            'due_this_month' => $feeRecords->whereBetween('due_date', [
                now()->startOfMonth(),
                now()->endOfMonth()
            ])->whereIn('status', ['pending', 'partial'])->sum(function ($record) {
                return $record->amount - $record->paid_amount;
            }),

            // Students with outstanding dues
            'students_with_dues' => $feeRecords->whereIn('status', ['pending', 'partial', 'overdue'])
                ->pluck('student_id')
                ->unique()
                ->count(),
        ];

        // Calculate collection percentage
        if ($summary['total_fees_amount'] > 0) {
            $summary['collection_percentage'] = round(
                ($summary['total_collected'] / $summary['total_fees_amount']) * 100, 
                2
            );
        }

        return $summary;
    }

    /**
     * Get detailed fee collection report
     */
    public function getFeeCollectionReport(array $filters = []): array
    {
        $query = FeeRecord::with(['student', 'fee', 'recordedBy']);

        // Apply filters
        if (isset($filters['branch_id'])) {
            $query->whereHas('student', function ($q) use ($filters) {
                $q->where('branch_id', $filters['branch_id']);
            });
        }

        if (isset($filters['batch_id'])) {
            $query->whereHas('fee', function ($q) use ($filters) {
                $q->where('batch_id', $filters['batch_id']);
            });
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['date_from'])) {
            $query->where('due_date', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->where('due_date', '<=', $filters['date_to']);
        }

        if (isset($filters['payment_date_from'])) {
            $query->where('paid_date', '>=', $filters['payment_date_from']);
        }

        if (isset($filters['payment_date_to'])) {
            $query->where('paid_date', '<=', $filters['payment_date_to']);
        }

        $feeRecords = $query->orderBy('due_date', 'desc')->get();

        // Group by different criteria for reporting
        $report = [
            'records' => $feeRecords,
            'summary' => [
                'total_records' => $feeRecords->count(),
                'total_amount' => $feeRecords->sum('amount'),
                'total_collected' => $feeRecords->sum('paid_amount'),
                'total_pending' => $feeRecords->sum(function ($record) {
                    return $record->amount - $record->paid_amount;
                }),
            ],
            'by_status' => $feeRecords->groupBy('status')->map(function ($group) {
                return [
                    'count' => $group->count(),
                    'total_amount' => $group->sum('amount'),
                    'total_collected' => $group->sum('paid_amount'),
                    'pending_amount' => $group->sum(function ($record) {
                        return $record->amount - $record->paid_amount;
                    }),
                ];
            }),
            'by_month' => $feeRecords->groupBy(function ($record) {
                return $record->due_date->format('Y-m');
            })->map(function ($group) {
                return [
                    'count' => $group->count(),
                    'total_amount' => $group->sum('amount'),
                    'total_collected' => $group->sum('paid_amount'),
                ];
            }),
            'by_fee_type' => $feeRecords->groupBy('fee.type')->map(function ($group) {
                return [
                    'count' => $group->count(),
                    'total_amount' => $group->sum('amount'),
                    'total_collected' => $group->sum('paid_amount'),
                ];
            }),
        ];

        return $report;
    }

    /**
     * Get fee analytics for business insights
     */
    public function getFeeAnalytics(int $branchId = null): array
    {
        $query = FeeRecord::with(['student', 'fee']);
        
        if ($branchId) {
            $query->whereHas('student', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            });
        }

        $feeRecords = $query->get();

        $analytics = [
            // Collection trends (last 12 months)
            'monthly_collections' => [],
            
            // Payment method distribution
            'payment_methods' => $feeRecords->where('status', 'paid')
                ->groupBy('payment_method')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'amount' => $group->sum('paid_amount'),
                    ];
                }),

            // Average payment time (days from due date to payment)
            'average_payment_delay' => 0,
            
            // Top defaulters (students with most overdue amounts)
            'top_defaulters' => [],
            
            // Fee type performance
            'fee_type_performance' => [],
            
            // Collection efficiency by month
            'collection_efficiency' => [],
        ];

        // Calculate monthly collections for last 12 months
        for ($i = 11; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $monthKey = $month->format('Y-m');
            $monthRecords = $feeRecords->filter(function ($record) use ($month) {
                return $record->paid_date && 
                       $record->paid_date->format('Y-m') === $month->format('Y-m');
            });
            
            $analytics['monthly_collections'][$monthKey] = [
                'month' => $month->format('M Y'),
                'amount' => $monthRecords->sum('paid_amount'),
                'count' => $monthRecords->count(),
            ];
        }

        // Calculate average payment delay
        $paidRecords = $feeRecords->where('status', 'paid')->filter(function ($record) {
            return $record->paid_date && $record->due_date;
        });

        if ($paidRecords->count() > 0) {
            $totalDelay = $paidRecords->sum(function ($record) {
                return $record->paid_date->diffInDays($record->due_date, false);
            });
            $analytics['average_payment_delay'] = round($totalDelay / $paidRecords->count(), 1);
        }

        // Top defaulters
        $overdueByStudent = $feeRecords->where('status', 'overdue')
            ->groupBy('student_id')
            ->map(function ($group) {
                $student = $group->first()->student;
                return [
                    'student_id' => $student->id,
                    'student_name' => $student->name,
                    'overdue_amount' => $group->sum(function ($record) {
                        return $record->amount - $record->paid_amount;
                    }),
                    'overdue_count' => $group->count(),
                ];
            })
            ->sortByDesc('overdue_amount')
            ->take(10)
            ->values();

        $analytics['top_defaulters'] = $overdueByStudent;

        return $analytics;
    }

    /**
     * Generate fee reminders for due/overdue payments
     */
    public function generateFeeReminders(array $options = []): array
    {
        $reminderType = $options['type'] ?? 'due_soon'; // due_soon, overdue, all
        $daysAhead = $options['days_ahead'] ?? 7;

        $query = FeeRecord::with(['student', 'fee']);

        switch ($reminderType) {
            case 'due_soon':
                $query->where('due_date', '<=', now()->addDays($daysAhead))
                      ->where('due_date', '>=', now())
                      ->whereIn('status', ['pending', 'partial']);
                break;
            
            case 'overdue':
                $query->where('status', 'overdue');
                break;
            
            case 'all':
                $query->whereIn('status', ['pending', 'partial', 'overdue']);
                break;
        }

        $feeRecords = $query->get();

        $reminders = $feeRecords->map(function ($feeRecord) {
            return [
                'fee_record_id' => $feeRecord->id,
                'student_id' => $feeRecord->student_id,
                'student_name' => $feeRecord->student->name,
                'student_phone' => $feeRecord->student->phone,
                'student_email' => $feeRecord->student->email,
                'fee_name' => $feeRecord->fee->name,
                'amount_due' => $feeRecord->getRemainingAmount(),
                'due_date' => $feeRecord->due_date,
                'days_overdue' => $feeRecord->due_date < now() ? 
                    now()->diffInDays($feeRecord->due_date) : 0,
                'status' => $feeRecord->status,
                'reminder_message' => $this->generateReminderMessage($feeRecord),
            ];
        });

        Log::info('Fee reminders generated', [
            'type' => $reminderType,
            'count' => $reminders->count(),
            'days_ahead' => $daysAhead
        ]);

        return [
            'reminders' => $reminders,
            'count' => $reminders->count(),
            'type' => $reminderType,
            'generated_at' => now(),
        ];
    }

    /**
     * Generate reminder message for a fee record
     */
    protected function generateReminderMessage(FeeRecord $feeRecord): string
    {
        $studentName = $feeRecord->student->name;
        $feeName = $feeRecord->fee->name;
        $amount = number_format($feeRecord->getRemainingAmount(), 2);
        $dueDate = $feeRecord->due_date->format('d M Y');

        if ($feeRecord->status === 'overdue') {
            $daysOverdue = now()->diffInDays($feeRecord->due_date);
            return "Dear {$studentName}, your {$feeName} payment of ₹{$amount} is overdue by {$daysOverdue} days (due: {$dueDate}). Please make the payment at the earliest.";
        } else {
            return "Dear {$studentName}, your {$feeName} payment of ₹{$amount} is due on {$dueDate}. Please ensure timely payment.";
        }
    }
}