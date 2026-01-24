<?php

namespace App\Imports;

use App\Models\Batch;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;

class BatchesImport implements ToCollection, WithHeadingRow, SkipsOnError, SkipsOnFailure
{
    use Importable, SkipsErrors, SkipsFailures;

    protected $branchId;
    protected $importedCount = 0;
    protected $skippedCount = 0;
    protected $errors = [];

    public function __construct($branchId)
    {
        $this->branchId = $branchId;
    }

    public function collection(Collection $rows)
    {
        foreach ($rows as $index => $row) {
            try {
                // Validate the row data
                $validator = $this->validateRow($row->toArray(), $index + 2);
                
                if ($validator->fails()) {
                    $this->errors[] = [
                        'row' => $index + 2,
                        'errors' => $validator->errors()->all(),
                        'data' => $row->toArray()
                    ];
                    $this->skippedCount++;
                    continue;
                }

                // Check if batch already exists
                $existingBatch = Batch::where('name', $row['name'])
                    ->where('branch_id', $this->branchId)
                    ->first();

                if ($existingBatch) {
                    $this->errors[] = [
                        'row' => $index + 2,
                        'errors' => ['Batch already exists with this name in the branch'],
                        'data' => $row->toArray()
                    ];
                    $this->skippedCount++;
                    continue;
                }

                // Find teacher by email
                $teacher = null;
                if (!empty($row['teacher_email'])) {
                    $teacher = User::where('email', $row['teacher_email'])
                        ->where('branch_id', $this->branchId)
                        ->whereHas('roles', function ($query) {
                            $query->where('name', 'teacher');
                        })
                        ->first();

                    if (!$teacher) {
                        $this->errors[] = [
                            'row' => $index + 2,
                            'errors' => ['Teacher not found with email: ' . $row['teacher_email']],
                            'data' => $row->toArray()
                        ];
                        $this->skippedCount++;
                        continue;
                    }
                }

                // Parse days of week
                $daysOfWeek = $this->parseDaysOfWeek($row['days_of_week'] ?? '');

                // Check for time conflicts with existing batches for the same teacher
                if ($teacher && $this->hasTimeConflict($teacher->id, $row['start_time'], $row['end_time'], $daysOfWeek)) {
                    $this->errors[] = [
                        'row' => $index + 2,
                        'errors' => ['Teacher has a time conflict with existing batch'],
                        'data' => $row->toArray()
                    ];
                    $this->skippedCount++;
                    continue;
                }

                // Create the batch
                Batch::create([
                    'branch_id' => $this->branchId,
                    'name' => $row['name'],
                    'teacher_id' => $teacher ? $teacher->id : null,
                    'subject' => $row['subject'] ?? null,
                    'room' => $row['room'] ?? null,
                    'start_time' => $this->parseTime($row['start_time']),
                    'end_time' => $this->parseTime($row['end_time']),
                    'days_of_week' => $daysOfWeek,
                    'start_date' => $this->parseDate($row['start_date'] ?? null),
                    'end_date' => $this->parseDate($row['end_date'] ?? null),
                    'max_students' => $row['max_students'] ?? 30,
                    'fee_amount' => $row['fee_amount'] ?? 0,
                    'status' => $row['status'] ?? 'active',
                    'description' => $row['description'] ?? null,
                ]);

                $this->importedCount++;

            } catch (\Exception $e) {
                $this->errors[] = [
                    'row' => $index + 2,
                    'errors' => ['Unexpected error: ' . $e->getMessage()],
                    'data' => $row->toArray()
                ];
                $this->skippedCount++;
            }
        }
    }

    protected function validateRow(array $row, int $rowNumber)
    {
        return Validator::make($row, [
            'name' => 'required|string|max:255',
            'teacher_email' => 'nullable|email|max:255',
            'subject' => 'nullable|string|max:255',
            'room' => 'nullable|string|max:100',
            'start_time' => 'required|string',
            'end_time' => 'required|string',
            'days_of_week' => 'required|string',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'max_students' => 'nullable|integer|min:1|max:200',
            'fee_amount' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:active,inactive,completed',
            'description' => 'nullable|string|max:1000',
        ]);
    }

    protected function parseTime($time)
    {
        if (empty($time)) {
            return null;
        }

        try {
            // Handle various time formats
            $time = trim($time);
            
            // Remove AM/PM and convert to 24-hour format
            $time = preg_replace('/\s*(AM|PM)\s*/i', '', $time);
            
            // Add seconds if not present
            if (substr_count($time, ':') === 1) {
                $time .= ':00';
            }
            
            // Validate time format
            if (preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]:[0-5][0-9]$/', $time)) {
                return $time;
            }
            
            // Try to parse with DateTime
            $dateTime = \DateTime::createFromFormat('H:i', substr($time, 0, 5));
            if ($dateTime) {
                return $dateTime->format('H:i:s');
            }
            
            return null;
        } catch (\Exception $e) {
            return null;
        }
    }

    protected function parseDate($date)
    {
        if (empty($date)) {
            return null;
        }

        try {
            // Handle Excel date formats
            if (is_numeric($date)) {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($date)->format('Y-m-d');
            }
            
            // Try to parse various date formats
            $formats = ['Y-m-d', 'd/m/Y', 'm/d/Y', 'd-m-Y', 'm-d-Y'];
            
            foreach ($formats as $format) {
                $parsed = \DateTime::createFromFormat($format, $date);
                if ($parsed && $parsed->format($format) === $date) {
                    return $parsed->format('Y-m-d');
                }
            }
            
            // Fallback to strtotime
            $timestamp = strtotime($date);
            if ($timestamp !== false) {
                return date('Y-m-d', $timestamp);
            }
            
            return null;
        } catch (\Exception $e) {
            return null;
        }
    }

    protected function parseDaysOfWeek($daysString)
    {
        if (empty($daysString)) {
            return [];
        }

        $days = array_map('trim', explode(',', strtolower($daysString)));
        $validDays = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        
        // Map short forms to full names
        $dayMap = [
            'mon' => 'monday',
            'tue' => 'tuesday', 
            'wed' => 'wednesday',
            'thu' => 'thursday',
            'fri' => 'friday',
            'sat' => 'saturday',
            'sun' => 'sunday'
        ];

        $result = [];
        foreach ($days as $day) {
            $day = strtolower(trim($day));
            
            // Check if it's a short form
            if (isset($dayMap[$day])) {
                $day = $dayMap[$day];
            }
            
            // Check if it's a valid day
            if (in_array($day, $validDays)) {
                $result[] = ucfirst($day);
            }
        }

        return array_unique($result);
    }

    protected function hasTimeConflict($teacherId, $startTime, $endTime, $daysOfWeek)
    {
        if (empty($daysOfWeek)) {
            return false;
        }

        $existingBatches = Batch::where('teacher_id', $teacherId)
            ->where('status', 'active')
            ->get();

        $newStart = $this->parseTime($startTime);
        $newEnd = $this->parseTime($endTime);

        if (!$newStart || !$newEnd) {
            return false;
        }

        foreach ($existingBatches as $batch) {
            $batchDays = $batch->getDaysOfWeekArray();
            $commonDays = array_intersect(
                array_map('strtolower', $daysOfWeek),
                array_map('strtolower', $batchDays)
            );

            if (!empty($commonDays)) {
                $batchStart = $batch->start_time->format('H:i:s');
                $batchEnd = $batch->end_time->format('H:i:s');

                // Check for time overlap
                if (!($newEnd <= $batchStart || $newStart >= $batchEnd)) {
                    return true;
                }
            }
        }

        return false;
    }

    public function getImportedCount(): int
    {
        return $this->importedCount;
    }

    public function getSkippedCount(): int
    {
        return $this->skippedCount;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function hasErrors(): bool
    {
        return !empty($this->errors);
    }

    public function getRequiredHeaders(): array
    {
        return [
            'name' => 'Batch Name (Required)',
            'teacher_email' => 'Teacher Email (Optional)',
            'subject' => 'Subject (Optional)',
            'room' => 'Room (Optional)',
            'start_time' => 'Start Time (Required, format: HH:MM)',
            'end_time' => 'End Time (Required, format: HH:MM)',
            'days_of_week' => 'Days of Week (Required, comma-separated: Monday,Tuesday,etc.)',
            'start_date' => 'Start Date (Optional, format: YYYY-MM-DD)',
            'end_date' => 'End Date (Optional, format: YYYY-MM-DD)',
            'max_students' => 'Max Students (Optional, default: 30)',
            'fee_amount' => 'Fee Amount (Optional, default: 0)',
            'status' => 'Status (Optional: active, inactive, completed, default: active)',
            'description' => 'Description (Optional)',
        ];
    }
}