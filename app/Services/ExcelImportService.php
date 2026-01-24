<?php

namespace App\Services;

use App\Imports\StudentsImport;
use App\Imports\BatchesImport;
use App\Imports\FeesImport;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ExcelImportService
{
    protected $allowedExtensions = ['xlsx', 'xls', 'csv'];
    protected $maxFileSize = 10 * 1024 * 1024; // 10MB

    /**
     * Import students from Excel file
     */
    public function importStudents(UploadedFile $file, int $branchId): array
    {
        $this->validateFile($file);
        
        try {
            $import = new StudentsImport($branchId);
            Excel::import($import, $file);

            $result = [
                'success' => true,
                'imported_count' => $import->getImportedCount(),
                'skipped_count' => $import->getSkippedCount(),
                'errors' => $import->getErrors(),
                'has_errors' => $import->hasErrors(),
                'message' => $this->generateImportMessage('students', $import->getImportedCount(), $import->getSkippedCount())
            ];

            Log::info('Students import completed', [
                'branch_id' => $branchId,
                'imported' => $import->getImportedCount(),
                'skipped' => $import->getSkippedCount(),
                'errors_count' => count($import->getErrors())
            ]);

            return $result;

        } catch (\Exception $e) {
            Log::error('Students import failed', [
                'branch_id' => $branchId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'imported_count' => 0,
                'skipped_count' => 0,
                'errors' => [['row' => 'N/A', 'errors' => [$e->getMessage()], 'data' => []]],
                'has_errors' => true,
                'message' => 'Import failed: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Import batches from Excel file
     */
    public function importBatches(UploadedFile $file, int $branchId): array
    {
        $this->validateFile($file);
        
        try {
            $import = new BatchesImport($branchId);
            Excel::import($import, $file);

            $result = [
                'success' => true,
                'imported_count' => $import->getImportedCount(),
                'skipped_count' => $import->getSkippedCount(),
                'errors' => $import->getErrors(),
                'has_errors' => $import->hasErrors(),
                'message' => $this->generateImportMessage('batches', $import->getImportedCount(), $import->getSkippedCount())
            ];

            Log::info('Batches import completed', [
                'branch_id' => $branchId,
                'imported' => $import->getImportedCount(),
                'skipped' => $import->getSkippedCount(),
                'errors_count' => count($import->getErrors())
            ]);

            return $result;

        } catch (\Exception $e) {
            Log::error('Batches import failed', [
                'branch_id' => $branchId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'imported_count' => 0,
                'skipped_count' => 0,
                'errors' => [['row' => 'N/A', 'errors' => [$e->getMessage()], 'data' => []]],
                'has_errors' => true,
                'message' => 'Import failed: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Import fees from Excel file
     */
    public function importFees(UploadedFile $file, int $branchId, string $importType = 'fees'): array
    {
        $this->validateFile($file);
        
        try {
            $import = new FeesImport($branchId, $importType);
            Excel::import($import, $file);

            $entityName = $importType === 'fee_records' ? 'fee records' : 'fees';
            
            $result = [
                'success' => true,
                'imported_count' => $import->getImportedCount(),
                'skipped_count' => $import->getSkippedCount(),
                'errors' => $import->getErrors(),
                'has_errors' => $import->hasErrors(),
                'message' => $this->generateImportMessage($entityName, $import->getImportedCount(), $import->getSkippedCount())
            ];

            Log::info('Fees import completed', [
                'branch_id' => $branchId,
                'import_type' => $importType,
                'imported' => $import->getImportedCount(),
                'skipped' => $import->getSkippedCount(),
                'errors_count' => count($import->getErrors())
            ]);

            return $result;

        } catch (\Exception $e) {
            Log::error('Fees import failed', [
                'branch_id' => $branchId,
                'import_type' => $importType,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'imported_count' => 0,
                'skipped_count' => 0,
                'errors' => [['row' => 'N/A', 'errors' => [$e->getMessage()], 'data' => []]],
                'has_errors' => true,
                'message' => 'Import failed: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Validate uploaded file
     */
    protected function validateFile(UploadedFile $file): void
    {
        // Check file size
        if ($file->getSize() > $this->maxFileSize) {
            throw new \InvalidArgumentException('File size exceeds maximum allowed size of 10MB');
        }

        // Check file extension
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, $this->allowedExtensions)) {
            throw new \InvalidArgumentException('Invalid file format. Only Excel (.xlsx, .xls) and CSV files are allowed');
        }

        // Check if file is readable
        if (!$file->isValid()) {
            throw new \InvalidArgumentException('Invalid or corrupted file');
        }
    }

    /**
     * Preview Excel file headers and first few rows
     */
    public function previewFile(UploadedFile $file, int $previewRows = 5): array
    {
        $this->validateFile($file);

        try {
            $spreadsheet = IOFactory::load($file->getPathname());
            $worksheet = $spreadsheet->getActiveSheet();
            
            $headers = [];
            $rows = [];
            
            // Get headers from first row
            $headerRow = $worksheet->rangeToArray('A1:' . $worksheet->getHighestColumn() . '1')[0];
            $headers = array_filter($headerRow, function($value) {
                return !is_null($value) && $value !== '';
            });

            // Get preview rows
            $highestRow = min($worksheet->getHighestRow(), $previewRows + 1);
            $highestColumn = $worksheet->getHighestColumn();
            
            for ($row = 2; $row <= $highestRow; $row++) {
                $rowData = $worksheet->rangeToArray('A' . $row . ':' . $highestColumn . $row)[0];
                $rows[] = array_combine(
                    array_keys($headers),
                    array_slice($rowData, 0, count($headers))
                );
            }

            return [
                'success' => true,
                'headers' => $headers,
                'preview_rows' => $rows,
                'total_rows' => $worksheet->getHighestRow() - 1, // Exclude header row
                'message' => 'File preview loaded successfully'
            ];

        } catch (\Exception $e) {
            Log::error('File preview failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'headers' => [],
                'preview_rows' => [],
                'total_rows' => 0,
                'message' => 'Failed to preview file: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get required headers for import type
     */
    public function getRequiredHeaders(string $importType, int $branchId = null): array
    {
        switch ($importType) {
            case 'students':
                $import = new StudentsImport($branchId);
                return $import->getRequiredHeaders();
                
            case 'batches':
                $import = new BatchesImport($branchId);
                return $import->getRequiredHeaders();
                
            case 'fees':
                $import = new FeesImport($branchId, 'fees');
                return $import->getRequiredHeaders();
                
            case 'fee_records':
                $import = new FeesImport($branchId, 'fee_records');
                return $import->getRequiredHeaders();
                
            default:
                return [];
        }
    }

    /**
     * Generate sample Excel file for import type
     */
    public function generateSampleFile(string $importType, int $branchId = null): string
    {
        $headers = $this->getRequiredHeaders($importType, $branchId);
        $sampleData = $this->getSampleData($importType);

        // Create spreadsheet
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $worksheet = $spreadsheet->getActiveSheet();

        // Set headers
        $col = 1;
        foreach ($headers as $key => $description) {
            $worksheet->setCellValueByColumnAndRow($col, 1, $key);
            $worksheet->setCellValueByColumnAndRow($col, 2, $description);
            $col++;
        }

        // Add sample data
        $row = 3;
        foreach ($sampleData as $data) {
            $col = 1;
            foreach (array_keys($headers) as $key) {
                $worksheet->setCellValueByColumnAndRow($col, $row, $data[$key] ?? '');
                $col++;
            }
            $row++;
        }

        // Style the header
        $headerRange = 'A1:' . $worksheet->getHighestColumn() . '2';
        $worksheet->getStyle($headerRange)->getFont()->setBold(true);
        $worksheet->getStyle('A1:' . $worksheet->getHighestColumn() . '1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE2E8F0');

        // Auto-size columns
        foreach (range('A', $worksheet->getHighestColumn()) as $col) {
            $worksheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Save to temporary file
        $filename = 'sample_' . $importType . '_import.xlsx';
        $tempPath = storage_path('app/temp/' . $filename);
        
        // Ensure temp directory exists
        if (!file_exists(dirname($tempPath))) {
            mkdir(dirname($tempPath), 0755, true);
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save($tempPath);

        return $tempPath;
    }

    /**
     * Get sample data for import type
     */
    protected function getSampleData(string $importType): array
    {
        switch ($importType) {
            case 'students':
                return [
                    [
                        'name' => 'John Doe',
                        'email' => 'john.doe@example.com',
                        'phone' => '1234567890',
                        'address' => '123 Main St, City',
                        'guardian_name' => 'Jane Doe',
                        'guardian_phone' => '0987654321',
                        'guardian_email' => 'jane.doe@example.com',
                        'date_of_birth' => '2000-01-15',
                        'gender' => 'male',
                        'status' => 'active',
                        'notes' => 'Sample student record'
                    ]
                ];
                
            case 'batches':
                return [
                    [
                        'name' => 'Math Grade 10',
                        'teacher_email' => 'teacher@example.com',
                        'subject' => 'Mathematics',
                        'room' => 'Room 101',
                        'start_time' => '09:00',
                        'end_time' => '10:30',
                        'days_of_week' => 'Monday,Wednesday,Friday',
                        'start_date' => '2024-01-15',
                        'end_date' => '2024-06-15',
                        'max_students' => '30',
                        'fee_amount' => '5000',
                        'status' => 'active',
                        'description' => 'Grade 10 Mathematics batch'
                    ]
                ];
                
            case 'fees':
                return [
                    [
                        'name' => 'Tuition Fee',
                        'description' => 'Monthly tuition fee',
                        'amount' => '5000',
                        'type' => 'tuition',
                        'applicable_to' => 'student',
                        'batch_name' => '',
                        'is_mandatory' => 'true',
                        'status' => 'active'
                    ]
                ];
                
            case 'fee_records':
                return [
                    [
                        'student_email' => 'john.doe@example.com',
                        'fee_name' => 'Tuition Fee',
                        'amount' => '5000',
                        'due_date' => '2024-02-01',
                        'paid_amount' => '5000',
                        'paid_date' => '2024-01-25',
                        'payment_method' => 'cash',
                        'transaction_id' => 'TXN123456',
                        'notes' => 'Payment received in full'
                    ]
                ];
                
            default:
                return [];
        }
    }

    /**
     * Generate import result message
     */
    protected function generateImportMessage(string $entityName, int $imported, int $skipped): string
    {
        $message = "Import completed: {$imported} {$entityName} imported successfully";
        
        if ($skipped > 0) {
            $message .= ", {$skipped} records skipped due to errors";
        }
        
        return $message;
    }

    /**
     * Clean up temporary files
     */
    public function cleanupTempFiles(): void
    {
        $tempDir = storage_path('app/temp');
        
        if (is_dir($tempDir)) {
            $files = glob($tempDir . '/*');
            $now = time();
            
            foreach ($files as $file) {
                if (is_file($file) && ($now - filemtime($file)) > 3600) { // 1 hour old
                    unlink($file);
                }
            }
        }
    }
}