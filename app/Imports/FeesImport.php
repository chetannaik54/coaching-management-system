<?php

namespace App\Imports;

use App\Models\Fee;
use App\Models\FeeRecord;
use App\Models\Student;
use App\Models\Batch;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;

class FeesImport implements ToCollection, WithHeadingRow, SkipsOnError, SkipsOnFailure
{
    use Importable, SkipsErrors, SkipsFailures;

    protected $branchId;
    protected $importedCount = 0;
    protected $skippedCount = 0;
    protected $errors = [];
    protected $importType; // 'fees' or 'fee_records'

    public function __construct($branchId, $importType = 'fees')
    {
        $this->branchId = $branchId;
        $this->importType = $importType;
    }

    public function collection(Collection $rows)
    {
        foreach ($rows as $index => $row) {
            try {
                if ($this->importType === 'fee_records') {
                    $this->processFeeRecord($row, $index + 2);
                } else {
                    $this->processFee($row, $index + 2);
                }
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

    protected function processFee($row, $rowNumber)
    {
        // Validate the row data for fee
        $validator = $this->validateFeeRow($row->toArray(), $rowNumber);
        
        if ($validator->fails()) {
            $this->errors[] = [
                'row' => $rowNumber,
                'errors' => $validator->errors()->all(),
                'data' => $row->toArray()
            ];
            $this->skippedCount++;
            return;
        }

        // Check if fee already exists
        $existingFee = Fee::where('name', $row['name'])
            ->where('branch_id', $this->branchId)
            ->first();

        if ($existingFee) {
            $this->errors[] = [
                'row' => $rowNumber,
                'errors' => ['Fee already exists with this name in the branch'],
                'data' => $row->toArray()
            ];
            $this->skippedCount++;
            return;
        }

        // Find batch if specified
        $batch = null;
        if (!empty($row['batch_name']) && $row['applicable_to'] === 'batch') {
            $batch = Batch::where('name', $row['batch_name'])
                ->where('branch_id', $this->branchId)
                ->first();

            if (!$batch) {
                $this->errors[] = [
                    'row' => $rowNumber,
                    'errors' => ['Batch not found with name: ' . $row['batch_name']],
                    'data' => $row->toArray()
                ];
                $this->skippedCount++;
                return;
            }
        }

        // Create the fee
        Fee::create([
            'branch_id' => $this->branchId,
            'name' => $row['name'],
            'description' => $row['description'] ?? null,
            'amount' => $row['amount'],
            'type' => $row['type'] ?? 'tuition',
            'applicable_to' => $row['applicable_to'] ?? 'student',
            'batch_id' => $batch ? $batch->id : null,
            'is_mandatory' => $this->parseBoolean($row['is_mandatory'] ?? 'true'),
            'status' => $row['status'] ?? 'active',
        ]);

        $this->importedCount++;
    }

    protected function processFeeRecord($row, $rowNumber)
    {
        // Validate the row data for fee record
        $validator = $this->validateFeeRecordRow($row->toArray(), $rowNumber);
        
        if ($validator->fails()) {
            $this->errors[] = [
                'row' => $rowNumber,
                'errors' => $validator->errors()->all(),
                'data' => $row->toArray()
            ];
            $this->skippedCount++;
            return;
        }

        // Find student
        $student = Student::where('email', $row['student_email'])
            ->where('branch_id', $this->branchId)
            ->first();

        if (!$student) {
            $this->errors[] = [
                'row' => $rowNumber,
                'errors' => ['Student not found with email: ' . $row['student_email']],
                'data' => $row->toArray()
            ];
            $this->skippedCount++;
            return;
        }

        // Find fee
        $fee = Fee::where('name', $row['fee_name'])
            ->where('branch_id', $this->branchId)
            ->first();

        if (!$fee) {
            $this->errors[] = [
                'row' => $rowNumber,
                'errors' => ['Fee not found with name: ' . $row['fee_name']],
                'data' => $row->toArray()
            ];
            $this->skippedCount++;
            return;
        }

        // Check if fee record already exists
        $existingRecord = FeeRecord::where('student_id', $student->id)
            ->where('fee_id', $fee->id)
            ->first();

        if ($existingRecord) {
            $this->errors[] = [
                'row' => $rowNumber,
                'errors' => ['Fee record already exists for this student and fee'],
                'data' => $row->toArray()
            ];
            $this->skippedCount++;
            return;
        }

        // Create the fee record
        $paidAmount = $row['paid_amount'] ?? 0;
        $amount = $row['amount'] ?? $fee->amount;
        
        // Determine status
        $status = 'pending';
        if ($paidAmount >= $amount) {
            $status = 'paid';
        } elseif ($paidAmount > 0) {
            $status = 'partial';
        } elseif (!empty($row['due_date']) && $this->parseDate($row['due_date']) < now()) {
            $status = 'overdue';
        }

        FeeRecord::create([
            'student_id' => $student->id,
            'fee_id' => $fee->id,
            'amount' => $amount,
            'due_date' => $this->parseDate($row['due_date'] ?? null),
            'paid_amount' => $paidAmount,
            'paid_date' => $paidAmount > 0 ? $this->parseDate($row['paid_date'] ?? null) : null,
            'status' => $status,
            'payment_method' => $row['payment_method'] ?? null,
            'transaction_id' => $row['transaction_id'] ?? null,
            'notes' => $row['notes'] ?? null,
            'recorded_by' => auth()->id(),
        ]);

        $this->importedCount++;
    }

    protected function validateFeeRow(array $row, int $rowNumber)
    {
        return Validator::make($row, [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'amount' => 'required|numeric|min:0',
            'type' => 'nullable|string|max:100',
            'applicable_to' => 'nullable|in:student,batch',
            'batch_name' => 'nullable|string|max:255',
            'is_mandatory' => 'nullable|string',
            'status' => 'nullable|in:active,inactive',
        ]);
    }

    protected function validateFeeRecordRow(array $row, int $rowNumber)
    {
        return Validator::make($row, [
            'student_email' => 'required|email|max:255',
            'fee_name' => 'required|string|max:255',
            'amount' => 'nullable|numeric|min:0',
            'due_date' => 'nullable|date',
            'paid_amount' => 'nullable|numeric|min:0',
            'paid_date' => 'nullable|date',
            'payment_method' => 'nullable|string|max:100',
            'transaction_id' => 'nullable|string|max:255',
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

    protected function parseBoolean($value)
    {
        if (is_bool($value)) {
            return $value;
        }
        
        $value = strtolower(trim($value));
        return in_array($value, ['true', '1', 'yes', 'y', 'on']);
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
        if ($this->importType === 'fee_records') {
            return [
                'student_email' => 'Student Email (Required)',
                'fee_name' => 'Fee Name (Required)',
                'amount' => 'Amount (Optional, uses fee amount if not specified)',
                'due_date' => 'Due Date (Optional, format: YYYY-MM-DD)',
                'paid_amount' => 'Paid Amount (Optional, default: 0)',
                'paid_date' => 'Paid Date (Optional, format: YYYY-MM-DD)',
                'payment_method' => 'Payment Method (Optional)',
                'transaction_id' => 'Transaction ID (Optional)',
                'notes' => 'Notes (Optional)',
            ];
        }

        return [
            'name' => 'Fee Name (Required)',
            'description' => 'Description (Optional)',
            'amount' => 'Amount (Required)',
            'type' => 'Type (Optional, default: tuition)',
            'applicable_to' => 'Applicable To (Optional: student, batch, default: student)',
            'batch_name' => 'Batch Name (Required if applicable_to is batch)',
            'is_mandatory' => 'Is Mandatory (Optional: true, false, default: true)',
            'status' => 'Status (Optional: active, inactive, default: active)',
        ];
    }
}