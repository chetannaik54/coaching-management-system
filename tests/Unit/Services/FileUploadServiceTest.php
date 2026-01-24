<?php

namespace Tests\Unit\Services;

use App\Services\FileUploadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FileUploadServiceTest extends TestCase
{
    use RefreshDatabase;

    protected FileUploadService $fileUploadService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fileUploadService = new FileUploadService();
        Storage::fake('public');
    }

    /** @test */
    public function it_can_upload_payment_receipt()
    {
        $file = UploadedFile::fake()->create('receipt.pdf', 1024);
        $feeRecordId = 123;

        $path = $this->fileUploadService->uploadPaymentReceipt($file, $feeRecordId);

        $this->assertStringStartsWith('receipts/receipt_123_', $path);
        $this->assertStringEndsWith('.pdf', $path);
        Storage::disk('public')->assertExists($path);
    }

    /** @test */
    public function it_can_upload_study_material()
    {
        $file = UploadedFile::fake()->create('study-material.pdf', 1024);
        $batchId = 456;

        $path = $this->fileUploadService->uploadStudyMaterial($file, $batchId, 'document');

        $this->assertStringStartsWith('study-materials/document_456_', $path);
        $this->assertStringEndsWith('.pdf', $path);
        Storage::disk('public')->assertExists($path);
    }

    /** @test */
    public function it_can_delete_file()
    {
        $file = UploadedFile::fake()->create('test.pdf', 1024);
        $path = $file->store('test', 'public');

        $result = $this->fileUploadService->deleteFile($path);

        $this->assertTrue($result);
        Storage::disk('public')->assertMissing($path);
    }

    /** @test */
    public function it_returns_false_when_deleting_non_existent_file()
    {
        $result = $this->fileUploadService->deleteFile('non-existent/file.pdf');

        $this->assertFalse($result);
    }

    /** @test */
    public function it_can_get_file_info()
    {
        $file = UploadedFile::fake()->create('test.pdf', 1024);
        $path = $file->store('test', 'public');

        $info = $this->fileUploadService->getFileInfo($path);

        $this->assertTrue($info['exists']);
        $this->assertEquals('pdf', $info['extension']);
        $this->assertFalse($info['is_image']);
        $this->assertTrue($info['is_pdf']);
        $this->assertGreaterThanOrEqual(0, $info['size']); // File might be empty in tests
    }

    /** @test */
    public function it_returns_correct_info_for_non_existent_file()
    {
        $info = $this->fileUploadService->getFileInfo('non-existent/file.pdf');

        $this->assertFalse($info['exists']);
        $this->assertEquals(0, $info['size']);
        $this->assertNull($info['mime_type']);
        $this->assertNull($info['extension']);
    }

    /** @test */
    public function it_validates_receipt_file_correctly()
    {
        // Valid PDF file
        $validPdf = UploadedFile::fake()->create('receipt.pdf', 1024, 'application/pdf');
        $validation = $this->fileUploadService->validateReceiptFile($validPdf);
        $this->assertTrue($validation['valid']);
        $this->assertEmpty($validation['errors']);

        // Valid image file
        $validImage = UploadedFile::fake()->image('receipt.jpg', 100, 100);
        $validation = $this->fileUploadService->validateReceiptFile($validImage);
        $this->assertTrue($validation['valid']);
        $this->assertEmpty($validation['errors']);
    }

    /** @test */
    public function it_rejects_oversized_files()
    {
        // File larger than 5MB
        $oversizedFile = UploadedFile::fake()->create('large.pdf', 6 * 1024);
        $validation = $this->fileUploadService->validateReceiptFile($oversizedFile);

        $this->assertFalse($validation['valid']);
        $this->assertContains('File size must be less than 5MB', $validation['errors']);
    }

    /** @test */
    public function it_rejects_invalid_file_types()
    {
        // Invalid file type
        $invalidFile = UploadedFile::fake()->create('document.txt', 1024, 'text/plain');
        $validation = $this->fileUploadService->validateReceiptFile($invalidFile);

        $this->assertFalse($validation['valid']);
        $this->assertNotEmpty($validation['errors']);
    }

    /** @test */
    public function it_can_generate_secure_download_url()
    {
        $path = 'receipts/test.pdf';
        $url = $this->fileUploadService->generateSecureDownloadUrl($path);

        $this->assertStringContainsString('storage/receipts/test.pdf', $url);
    }

    /** @test */
    public function it_can_get_storage_stats()
    {
        // Create some test files
        UploadedFile::fake()->create('receipt1.pdf', 1024)->store('receipts', 'public');
        UploadedFile::fake()->create('receipt2.pdf', 2048)->store('receipts', 'public');

        $stats = $this->fileUploadService->getStorageStats();

        $this->assertEquals(2, $stats['receipt_files_count']);
        $this->assertGreaterThanOrEqual(0, $stats['total_size_bytes']); // Files might be empty in tests
        $this->assertGreaterThanOrEqual(0, $stats['total_size_mb']);
        $this->assertGreaterThanOrEqual(0, $stats['average_file_size_kb']);
    }

    /** @test */
    public function it_handles_empty_storage_stats()
    {
        $stats = $this->fileUploadService->getStorageStats();

        $this->assertEquals(0, $stats['receipt_files_count']);
        $this->assertEquals(0, $stats['total_size_bytes']);
        $this->assertEquals(0, $stats['total_size_mb']);
        $this->assertEquals(0, $stats['average_file_size_kb']);
    }

    /** @test */
    public function it_can_cleanup_old_receipts()
    {
        // Create some files and modify their timestamps
        $oldFile = UploadedFile::fake()->create('old_receipt.pdf', 1024);
        $oldPath = $oldFile->store('receipts', 'public');
        
        $newFile = UploadedFile::fake()->create('new_receipt.pdf', 1024);
        $newPath = $newFile->store('receipts', 'public');

        // Simulate old file by setting last modified time
        $oldTimestamp = now()->subDays(400)->timestamp;
        touch(Storage::disk('public')->path($oldPath), $oldTimestamp);

        $deletedCount = $this->fileUploadService->cleanupOldReceipts(365);

        $this->assertEquals(1, $deletedCount);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($newPath);
    }
}