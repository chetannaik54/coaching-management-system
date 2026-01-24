<?php

namespace App\Services;

use App\Models\Student;
use App\Models\Batch;
use App\Models\Lead;
use App\Models\User;
use App\Models\Branch;
use App\Models\Enrollment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DuplicatePreventionService
{
    /**
     * Check for duplicate students based on multiple criteria
     */
    public function checkDuplicateStudent(array $data, ?int $excludeId = null): array
    {
        $duplicates = [];
        $branchId = $data['branch_id'] ?? null;

        // Check for email duplicates (if email provided)
        if (!empty($data['email'])) {
            $emailQuery = Student::where('email', $data['email']);
            if ($branchId) {
                $emailQuery->where('branch_id', $branchId);
            }
            if ($excludeId) {
                $emailQuery->where('id', '!=', $excludeId);
            }
            
            $emailDuplicate = $emailQuery->first();
            if ($emailDuplicate) {
                $duplicates[] = [
                    'type' => 'email',
                    'field' => 'email',
                    'value' => $data['email'],
                    'existing_record' => $emailDuplicate,
                    'message' => 'A student with this email already exists'
                ];
            }
        }

        // Check for phone duplicates
        if (!empty($data['phone'])) {
            $phoneQuery = Student::where('phone', $data['phone']);
            if ($branchId) {
                $phoneQuery->where('branch_id', $branchId);
            }
            if ($excludeId) {
                $phoneQuery->where('id', '!=', $excludeId);
            }
            
            $phoneDuplicate = $phoneQuery->first();
            if ($phoneDuplicate) {
                $duplicates[] = [
                    'type' => 'phone',
                    'field' => 'phone',
                    'value' => $data['phone'],
                    'existing_record' => $phoneDuplicate,
                    'message' => 'A student with this phone number already exists'
                ];
            }
        }

        // Check for name + guardian phone combination (fuzzy match)
        if (!empty($data['name']) && !empty($data['guardian_phone'])) {
            $namePhoneQuery = Student::where('guardian_phone', $data['guardian_phone'])
                ->where('name', 'LIKE', '%' . trim($data['name']) . '%');
            if ($branchId) {
                $namePhoneQuery->where('branch_id', $branchId);
            }
            if ($excludeId) {
                $namePhoneQuery->where('id', '!=', $excludeId);
            }
            
            $namePhoneDuplicate = $namePhoneQuery->first();
            if ($namePhoneDuplicate) {
                $duplicates[] = [
                    'type' => 'name_guardian_phone',
                    'field' => 'name + guardian_phone',
                    'value' => $data['name'] . ' + ' . $data['guardian_phone'],
                    'existing_record' => $namePhoneDuplicate,
                    'message' => 'A student with similar name and same guardian phone already exists'
                ];
            }
        }

        return [
            'has_duplicates' => !empty($duplicates),
            'duplicates' => $duplicates,
            'duplicate_count' => count($duplicates)
        ];
    }

    /**
     * Check for duplicate batches based on multiple criteria
     */
    public function checkDuplicateBatch(array $data, ?int $excludeId = null): array
    {
        $duplicates = [];
        $branchId = $data['branch_id'] ?? null;

        // Check for exact name duplicates within branch
        if (!empty($data['name']) && $branchId) {
            $nameQuery = Batch::where('name', $data['name'])
                ->where('branch_id', $branchId);
            if ($excludeId) {
                $nameQuery->where('id', '!=', $excludeId);
            }
            
            $nameDuplicate = $nameQuery->first();
            if ($nameDuplicate) {
                $duplicates[] = [
                    'type' => 'name',
                    'field' => 'name',
                    'value' => $data['name'],
                    'existing_record' => $nameDuplicate,
                    'message' => 'A batch with this name already exists in this branch'
                ];
            }
        }

        // Check for teacher schedule conflicts
        if (!empty($data['teacher_id']) && !empty($data['start_time']) && 
            !empty($data['end_time']) && !empty($data['days_of_week'])) {
            
            $conflictingBatches = $this->findTeacherScheduleConflicts(
                $data['teacher_id'],
                $data['start_time'],
                $data['end_time'],
                $data['days_of_week'],
                $excludeId
            );

            foreach ($conflictingBatches as $conflictingBatch) {
                $duplicates[] = [
                    'type' => 'teacher_schedule_conflict',
                    'field' => 'teacher_id + schedule',
                    'value' => 'Teacher schedule conflict',
                    'existing_record' => $conflictingBatch,
                    'message' => 'Teacher has a scheduling conflict with batch: ' . $conflictingBatch->name
                ];
            }
        }

        // Check for room conflicts (if room is specified)
        if (!empty($data['room']) && !empty($data['start_time']) && 
            !empty($data['end_time']) && !empty($data['days_of_week']) && $branchId) {
            
            $conflictingRoomBatches = $this->findRoomScheduleConflicts(
                $branchId,
                $data['room'],
                $data['start_time'],
                $data['end_time'],
                $data['days_of_week'],
                $excludeId
            );

            foreach ($conflictingRoomBatches as $conflictingBatch) {
                $duplicates[] = [
                    'type' => 'room_schedule_conflict',
                    'field' => 'room + schedule',
                    'value' => 'Room schedule conflict',
                    'existing_record' => $conflictingBatch,
                    'message' => 'Room is already booked for this time slot by batch: ' . $conflictingBatch->name
                ];
            }
        }

        return [
            'has_duplicates' => !empty($duplicates),
            'duplicates' => $duplicates,
            'duplicate_count' => count($duplicates)
        ];
    }

    /**
     * Check for duplicate leads based on multiple criteria
     */
    public function checkDuplicateLead(array $data, ?int $excludeId = null): array
    {
        $duplicates = [];
        $branchId = $data['branch_id'] ?? null;

        // Check for phone duplicates within branch
        if (!empty($data['phone']) && $branchId) {
            $phoneQuery = Lead::where('phone', $data['phone'])
                ->where('branch_id', $branchId)
                ->whereNotIn('status', ['converted', 'lost']); // Only check active leads
            if ($excludeId) {
                $phoneQuery->where('id', '!=', $excludeId);
            }
            
            $phoneDuplicate = $phoneQuery->first();
            if ($phoneDuplicate) {
                $duplicates[] = [
                    'type' => 'phone',
                    'field' => 'phone',
                    'value' => $data['phone'],
                    'existing_record' => $phoneDuplicate,
                    'message' => 'An active lead with this phone number already exists'
                ];
            }
        }

        // Check for email duplicates (if email provided)
        if (!empty($data['email']) && $branchId) {
            $emailQuery = Lead::where('email', $data['email'])
                ->where('branch_id', $branchId)
                ->whereNotIn('status', ['converted', 'lost']);
            if ($excludeId) {
                $emailQuery->where('id', '!=', $excludeId);
            }
            
            $emailDuplicate = $emailQuery->first();
            if ($emailDuplicate) {
                $duplicates[] = [
                    'type' => 'email',
                    'field' => 'email',
                    'value' => $data['email'],
                    'existing_record' => $emailDuplicate,
                    'message' => 'An active lead with this email already exists'
                ];
            }
        }

        // Check if lead already converted to student
        if (!empty($data['phone']) || !empty($data['email'])) {
            $studentQuery = Student::where('branch_id', $branchId);
            
            if (!empty($data['phone'])) {
                $studentQuery->where(function($q) use ($data) {
                    $q->where('phone', $data['phone'])
                      ->orWhere('guardian_phone', $data['phone']);
                });
            }
            
            if (!empty($data['email'])) {
                $studentQuery->orWhere('email', $data['email']);
            }
            
            $existingStudent = $studentQuery->first();
            if ($existingStudent) {
                $duplicates[] = [
                    'type' => 'already_student',
                    'field' => 'phone/email',
                    'value' => $data['phone'] ?? $data['email'],
                    'existing_record' => $existingStudent,
                    'message' => 'This person is already registered as a student'
                ];
            }
        }

        return [
            'has_duplicates' => !empty($duplicates),
            'duplicates' => $duplicates,
            'duplicate_count' => count($duplicates)
        ];
    }

    /**
     * Check for duplicate users based on email
     */
    public function checkDuplicateUser(array $data, ?int $excludeId = null): array
    {
        $duplicates = [];

        // Check for email duplicates
        if (!empty($data['email'])) {
            $emailQuery = User::where('email', $data['email']);
            if ($excludeId) {
                $emailQuery->where('id', '!=', $excludeId);
            }
            
            $emailDuplicate = $emailQuery->first();
            if ($emailDuplicate) {
                $duplicates[] = [
                    'type' => 'email',
                    'field' => 'email',
                    'value' => $data['email'],
                    'existing_record' => $emailDuplicate,
                    'message' => 'A user with this email already exists'
                ];
            }
        }

        return [
            'has_duplicates' => !empty($duplicates),
            'duplicates' => $duplicates,
            'duplicate_count' => count($duplicates)
        ];
    }

    /**
     * Check for duplicate enrollments
     */
    public function checkDuplicateEnrollment(int $studentId, int $batchId, ?int $excludeId = null): array
    {
        $duplicates = [];

        $enrollmentQuery = Enrollment::where('student_id', $studentId)
            ->where('batch_id', $batchId)
            ->where('status', 'active');
        if ($excludeId) {
            $enrollmentQuery->where('id', '!=', $excludeId);
        }
        
        $existingEnrollment = $enrollmentQuery->first();
        if ($existingEnrollment) {
            $duplicates[] = [
                'type' => 'enrollment',
                'field' => 'student_id + batch_id',
                'value' => "Student ID: {$studentId}, Batch ID: {$batchId}",
                'existing_record' => $existingEnrollment,
                'message' => 'Student is already enrolled in this batch'
            ];
        }

        return [
            'has_duplicates' => !empty($duplicates),
            'duplicates' => $duplicates,
            'duplicate_count' => count($duplicates)
        ];
    }

    /**
     * Find teacher schedule conflicts
     */
    protected function findTeacherScheduleConflicts(int $teacherId, string $startTime, string $endTime, array $daysOfWeek, ?int $excludeId = null): Collection
    {
        $query = Batch::where('teacher_id', $teacherId)
            ->where('status', 'active');
        
        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        $existingBatches = $query->get();

        return $existingBatches->filter(function ($batch) use ($startTime, $endTime, $daysOfWeek) {
            return $batch->hasTimeConflictWith($startTime, $endTime, $daysOfWeek);
        });
    }

    /**
     * Find room schedule conflicts
     */
    protected function findRoomScheduleConflicts(int $branchId, string $room, string $startTime, string $endTime, array $daysOfWeek, ?int $excludeId = null): Collection
    {
        $query = Batch::where('branch_id', $branchId)
            ->where('room', $room)
            ->where('status', 'active');
        
        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        $existingBatches = $query->get();

        return $existingBatches->filter(function ($batch) use ($startTime, $endTime, $daysOfWeek) {
            return $batch->hasTimeConflictWith($startTime, $endTime, $daysOfWeek);
        });
    }

    /**
     * Perform comprehensive duplicate check for any model
     */
    public function checkDuplicates(string $modelType, array $data, ?int $excludeId = null): array
    {
        switch (strtolower($modelType)) {
            case 'student':
                return $this->checkDuplicateStudent($data, $excludeId);
            case 'batch':
                return $this->checkDuplicateBatch($data, $excludeId);
            case 'lead':
                return $this->checkDuplicateLead($data, $excludeId);
            case 'user':
                return $this->checkDuplicateUser($data, $excludeId);
            default:
                return [
                    'has_duplicates' => false,
                    'duplicates' => [],
                    'duplicate_count' => 0
                ];
        }
    }

    /**
     * Get similar records based on fuzzy matching
     */
    public function findSimilarRecords(string $modelType, array $data, int $limit = 5): Collection
    {
        switch (strtolower($modelType)) {
            case 'student':
                return $this->findSimilarStudents($data, $limit);
            case 'lead':
                return $this->findSimilarLeads($data, $limit);
            default:
                return collect();
        }
    }

    /**
     * Find similar students using fuzzy matching
     */
    protected function findSimilarStudents(array $data, int $limit): Collection
    {
        $query = Student::query();
        $branchId = $data['branch_id'] ?? null;

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        // Search by name similarity
        if (!empty($data['name'])) {
            $nameParts = explode(' ', trim($data['name']));
            $query->where(function ($q) use ($nameParts) {
                foreach ($nameParts as $part) {
                    if (strlen($part) > 2) {
                        $q->orWhere('name', 'LIKE', '%' . $part . '%');
                    }
                }
            });
        }

        // Search by phone similarity
        if (!empty($data['phone'])) {
            $cleanPhone = preg_replace('/[^0-9]/', '', $data['phone']);
            if (strlen($cleanPhone) >= 6) {
                $phonePattern = '%' . substr($cleanPhone, -6) . '%';
                $query->orWhere('phone', 'LIKE', $phonePattern)
                      ->orWhere('guardian_phone', 'LIKE', $phonePattern);
            }
        }

        return $query->limit($limit)->get();
    }

    /**
     * Find similar leads using fuzzy matching
     */
    protected function findSimilarLeads(array $data, int $limit): Collection
    {
        $query = Lead::query();
        $branchId = $data['branch_id'] ?? null;

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        // Search by name similarity
        if (!empty($data['name'])) {
            $nameParts = explode(' ', trim($data['name']));
            $query->where(function ($q) use ($nameParts) {
                foreach ($nameParts as $part) {
                    if (strlen($part) > 2) {
                        $q->orWhere('name', 'LIKE', '%' . $part . '%');
                    }
                }
            });
        }

        // Search by phone similarity
        if (!empty($data['phone'])) {
            $cleanPhone = preg_replace('/[^0-9]/', '', $data['phone']);
            if (strlen($cleanPhone) >= 6) {
                $phonePattern = '%' . substr($cleanPhone, -6) . '%';
                $query->orWhere('phone', 'LIKE', $phonePattern);
            }
        }

        return $query->whereNotIn('status', ['converted', 'lost'])
                    ->limit($limit)
                    ->get();
    }

    /**
     * Generate duplicate prevention report
     */
    public function generateDuplicateReport(int $branchId): array
    {
        $report = [
            'branch_id' => $branchId,
            'generated_at' => now(),
            'summary' => [],
            'details' => []
        ];

        // Check for duplicate students
        $studentDuplicates = $this->findDuplicateStudents($branchId);
        $report['summary']['students'] = [
            'total_duplicates' => $studentDuplicates->count(),
            'duplicate_groups' => $studentDuplicates->groupBy('duplicate_key')->count()
        ];
        $report['details']['students'] = $studentDuplicates;

        // Check for duplicate leads
        $leadDuplicates = $this->findDuplicateLeads($branchId);
        $report['summary']['leads'] = [
            'total_duplicates' => $leadDuplicates->count(),
            'duplicate_groups' => $leadDuplicates->groupBy('duplicate_key')->count()
        ];
        $report['details']['leads'] = $leadDuplicates;

        // Check for batch conflicts
        $batchConflicts = $this->findBatchConflicts($branchId);
        $report['summary']['batches'] = [
            'total_conflicts' => $batchConflicts->count()
        ];
        $report['details']['batches'] = $batchConflicts;

        return $report;
    }

    /**
     * Find duplicate students in a branch
     */
    protected function findDuplicateStudents(int $branchId): Collection
    {
        $duplicates = collect();

        // Find email duplicates
        $emailDuplicates = Student::where('branch_id', $branchId)
            ->whereNotNull('email')
            ->select('email', DB::raw('COUNT(*) as count'), DB::raw('GROUP_CONCAT(id) as ids'))
            ->groupBy('email')
            ->having('count', '>', 1)
            ->get();

        foreach ($emailDuplicates as $duplicate) {
            $ids = explode(',', $duplicate->ids);
            $students = Student::whereIn('id', $ids)->get();
            $duplicates = $duplicates->merge($students->map(function ($student) {
                $student->duplicate_key = 'email:' . $student->email;
                $student->duplicate_type = 'email';
                return $student;
            }));
        }

        // Find phone duplicates
        $phoneDuplicates = Student::where('branch_id', $branchId)
            ->select('phone', DB::raw('COUNT(*) as count'), DB::raw('GROUP_CONCAT(id) as ids'))
            ->groupBy('phone')
            ->having('count', '>', 1)
            ->get();

        foreach ($phoneDuplicates as $duplicate) {
            $ids = explode(',', $duplicate->ids);
            $students = Student::whereIn('id', $ids)->get();
            $duplicates = $duplicates->merge($students->map(function ($student) {
                $student->duplicate_key = 'phone:' . $student->phone;
                $student->duplicate_type = 'phone';
                return $student;
            }));
        }

        return $duplicates->unique('id');
    }

    /**
     * Find duplicate leads in a branch
     */
    protected function findDuplicateLeads(int $branchId): Collection
    {
        $duplicates = collect();

        // Find phone duplicates among active leads
        $phoneDuplicates = Lead::where('branch_id', $branchId)
            ->whereNotIn('status', ['converted', 'lost'])
            ->select('phone', DB::raw('COUNT(*) as count'), DB::raw('GROUP_CONCAT(id) as ids'))
            ->groupBy('phone')
            ->having('count', '>', 1)
            ->get();

        foreach ($phoneDuplicates as $duplicate) {
            $ids = explode(',', $duplicate->ids);
            $leads = Lead::whereIn('id', $ids)->get();
            $duplicates = $duplicates->merge($leads->map(function ($lead) {
                $lead->duplicate_key = 'phone:' . $lead->phone;
                $lead->duplicate_type = 'phone';
                return $lead;
            }));
        }

        return $duplicates->unique('id');
    }

    /**
     * Find batch scheduling conflicts in a branch
     */
    protected function findBatchConflicts(int $branchId): Collection
    {
        $conflicts = collect();
        $batches = Batch::where('branch_id', $branchId)
            ->where('status', 'active')
            ->get();

        foreach ($batches as $batch) {
            // Check teacher conflicts
            $teacherConflicts = $this->findTeacherScheduleConflicts(
                $batch->teacher_id,
                $batch->start_time->format('H:i'),
                $batch->end_time->format('H:i'),
                $batch->getDaysOfWeekArray(),
                $batch->id
            );

            foreach ($teacherConflicts as $conflict) {
                $conflicts->push([
                    'type' => 'teacher_conflict',
                    'batch1' => $batch,
                    'batch2' => $conflict,
                    'message' => "Teacher conflict between {$batch->name} and {$conflict->name}"
                ]);
            }

            // Check room conflicts
            if ($batch->room) {
                $roomConflicts = $this->findRoomScheduleConflicts(
                    $branchId,
                    $batch->room,
                    $batch->start_time->format('H:i'),
                    $batch->end_time->format('H:i'),
                    $batch->getDaysOfWeekArray(),
                    $batch->id
                );

                foreach ($roomConflicts as $conflict) {
                    $conflicts->push([
                        'type' => 'room_conflict',
                        'batch1' => $batch,
                        'batch2' => $conflict,
                        'message' => "Room conflict between {$batch->name} and {$conflict->name}"
                    ]);
                }
            }
        }

        return $conflicts;
    }

    /**
     * Log duplicate prevention activity
     */
    public function logDuplicateCheck(string $modelType, array $data, array $result): void
    {
        if ($result['has_duplicates']) {
            Log::warning('Duplicate records detected', [
                'model_type' => $modelType,
                'duplicate_count' => $result['duplicate_count'],
                'duplicates' => $result['duplicates'],
                'data' => $data
            ]);
        }
    }
}