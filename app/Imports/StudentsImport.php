<?php

namespace App\Imports;

use App\Models\Student;
use App\Models\Branch;
use App\Services\DuplicatePreventionService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;

class StudentsImport implements ToCollection, WithHeadingRow, SkipsOnError, SkipsOnFailure
{
    use Importable, SkipsErrors, SkipsFailures;

    protected $branchId;
    protected $importedCount = 0;
    protected $skippedCount = 0;
    protected $errors = [];
    protected DuplicatePreventionService $duplicateService;

    public function __construct($branchId)
    {
        $this->branchId = $branchId;
        $this->duplicateService = app(DuplicatePreventionService::class);
    }

    public function collection(Collection $rows)
    {
        foreach ($rows as $index => $row) {
            try {
                // Validate the row data
                $validator = $this->validateRow($row->toArray(), $index + 2); // +2 for header and 0-based index
                
                if ($validator->fails()) {
                    $this->errors[] = [
                        'row' => $index + 2,
                        'errors' => $validator->errors()->all(),
                        'data' => $row->toArray()
                    ];
                    $this->skippedCount++;
                    continue;
                }

                // Prepare student data
                $studentData = [
                    'branch_id' => $this->branchId,
                    'name' => $row['name'],
                    'email' => $row['email'],
                    'phone' => $row['phone'],
                    'address' => $row['address'] ?? null,
                    'guardian_name' => $row['guardian_name'] ?? null,
                    'guardian_phone' => $row['guardian_phone'] ?? null,
                    'guardian_email' => $row['guardian_email'] ?? null,
                    'date_of_birth' => $this->parseDate($row['date_of_birth'] ?? null),
                    'gender' => $row['gender'] ?? null,
                    'status' => $row['status'] ?? 'active',
                    'notes' => $row['notes'] ?? null,
                ];

                // Check for duplicates using the comprehensive service
                $duplicateCheck = $this->duplicateService->checkDuplicateStudent($studentData);

                if ($duplicateCheck['has_duplicates']) {
                    $duplicateMessages = [];
                    foreach ($duplicateCheck['duplicates'] as $duplicate) {
                        $duplicateMessages[] = $duplicate['message'] . " (Existing ID: {$duplicate['existing_record']->id})";
                    }
                    
                    $this->errors[] = [
                        'row' => $index + 2,
                        'errors' => $duplicateMessages,
                        'data' => $row->toArray(),
                        'duplicate_details' => $duplicateCheck['duplicates']
                    ];
                    $this->skippedCount++;
                    continue;
                }

                // Create the student
                Student::create($studentData);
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
            'email' => 'nullable|email|max:255', // Made nullable to allow students without email
            'phone' => 'required|string|max:20',
            'address' => 'nullable|string|max:500',
            'guardian_name' => 'nullable|string|max:255',
            'guardian_phone' => 'nullable|string|max:20',
            'guardian_email' => 'nullable|email|max:255',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|in:male,female,other',
            'status' => 'nullable|in:active,inactive',
            'notes' => 'nullable|string|max:1000',
        ]);
    }

    protected function parseDate($date)
    {
        if (empty($date)) {
            return null;
        }

        try {
            // Handle Excel date formats
            if (is_numeric($date)) {
                // Excel serial date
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
            'name' => 'Student Name (Required)',
            'email' => 'Email Address (Optional, but must be unique if provided)',
            'phone' => 'Phone Number (Required, must be unique within branch)',
            'address' => 'Address (Optional)',
            'guardian_name' => 'Guardian Name (Optional)',
            'guardian_phone' => 'Guardian Phone (Optional)',
            'guardian_email' => 'Guardian Email (Optional)',
            'date_of_birth' => 'Date of Birth (Optional, format: YYYY-MM-DD)',
            'gender' => 'Gender (Optional: male, female, other)',
            'status' => 'Status (Optional: active, inactive, default: active)',
            'notes' => 'Notes (Optional)',
        ];
    }

    /**
     * Get duplicate prevention summary
     */
    public function getDuplicatePreventionSummary(): array
    {
        $duplicateErrors = array_filter($this->errors, function ($error) {
            return isset($error['duplicate_details']);
        });

        $summary = [
            'total_duplicates_detected' => count($duplicateErrors),
            'duplicate_types' => []
        ];

        foreach ($duplicateErrors as $error) {
            foreach ($error['duplicate_details'] as $duplicate) {
                $type = $duplicate['type'];
                if (!isset($summary['duplicate_types'][$type])) {
                    $summary['duplicate_types'][$type] = 0;
                }
                $summary['duplicate_types'][$type]++;
            }
        }

        return $summary;
    }
}