<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\ExcelImportService;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ExcelImportServiceTest extends TestCase
{
    use RefreshDatabase;

    protected $importService;
    protected $branch;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->importService = new ExcelImportService();
        
        // Create a test branch
        $this->branch = Branch::create([
            'name' => 'Test Branch',
            'address' => 'Test Address',
            'phone' => '1234567890',
            'email' => 'test@branch.com',
            'status' => 'active'
        ]);
    }

    public function test_can_get_required_headers_for_students()
    {
        $headers = $this->importService->getRequiredHeaders('students', $this->branch->id);
        
        $this->assertIsArray($headers);
        $this->assertArrayHasKey('name', $headers);
        $this->assertArrayHasKey('email', $headers);
        $this->assertArrayHasKey('phone', $headers);
    }

    public function test_can_get_required_headers_for_batches()
    {
        $headers = $this->importService->getRequiredHeaders('batches', $this->branch->id);
        
        $this->assertIsArray($headers);
        $this->assertArrayHasKey('name', $headers);
        $this->assertArrayHasKey('start_time', $headers);
        $this->assertArrayHasKey('end_time', $headers);
        $this->assertArrayHasKey('days_of_week', $headers);
    }

    public function test_can_get_required_headers_for_fees()
    {
        $headers = $this->importService->getRequiredHeaders('fees', $this->branch->id);
        
        $this->assertIsArray($headers);
        $this->assertArrayHasKey('name', $headers);
        $this->assertArrayHasKey('amount', $headers);
    }

    public function test_can_get_required_headers_for_fee_records()
    {
        $headers = $this->importService->getRequiredHeaders('fee_records', $this->branch->id);
        
        $this->assertIsArray($headers);
        $this->assertArrayHasKey('student_email', $headers);
        $this->assertArrayHasKey('fee_name', $headers);
    }

    public function test_can_generate_sample_file()
    {
        Storage::fake('local');
        
        $filePath = $this->importService->generateSampleFile('students', $this->branch->id);
        
        $this->assertFileExists($filePath);
        $this->assertStringContainsString('sample_students_import.xlsx', $filePath);
        
        // Clean up
        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }

    public function test_validate_file_rejects_invalid_extension()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid file format');
        
        $file = UploadedFile::fake()->create('test.txt', 100);
        
        // Use reflection to call the protected method
        $reflection = new \ReflectionClass($this->importService);
        $method = $reflection->getMethod('validateFile');
        $method->setAccessible(true);
        
        $method->invoke($this->importService, $file);
    }

    public function test_validate_file_rejects_oversized_file()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('File size exceeds maximum');
        
        // Create a file larger than 10MB
        $file = UploadedFile::fake()->create('test.xlsx', 11 * 1024); // 11MB
        
        // Use reflection to call the protected method
        $reflection = new \ReflectionClass($this->importService);
        $method = $reflection->getMethod('validateFile');
        $method->setAccessible(true);
        
        $method->invoke($this->importService, $file);
    }

    public function test_cleanup_temp_files()
    {
        // Create a temporary directory and file
        $tempDir = storage_path('app/temp');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
        
        $tempFile = $tempDir . '/old_file.xlsx';
        file_put_contents($tempFile, 'test content');
        
        // Set the file modification time to 2 hours ago
        touch($tempFile, time() - 7200);
        
        $this->importService->cleanupTempFiles();
        
        // File should be deleted
        $this->assertFileDoesNotExist($tempFile);
        
        // Clean up directory if empty
        if (is_dir($tempDir) && count(scandir($tempDir)) == 2) {
            rmdir($tempDir);
        }
    }
}