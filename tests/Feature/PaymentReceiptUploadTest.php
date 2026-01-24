<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Fee;
use App\Models\FeeRecord;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PaymentReceiptUploadTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Branch $branch;
    protected Student $student;
    protected Fee $fee;
    protected FeeRecord $feeRecord;

    protected function setUp(): void
    {
        parent::setUp();
        
        Storage::fake('public');
        
        // Create roles and permissions
        $adminRole = Role::create(['name' => 'admin']);
        $ownerRole = Role::create(['name' => 'owner']);
        
        // Create permissions
        $permissions = [
            'payments.record',
            'payments.view',
            'fees.manage',
            'students.view',
        ];
        
        foreach ($permissions as $permission) {
            \Spatie\Permission\Models\Permission::create(['name' => $permission]);
        }
        
        // Assign permissions to roles
        $adminRole->givePermissionTo($permissions);
        $ownerRole->givePermissionTo($permissions);
        
        // Create test data
        $this->branch = Branch::factory()->create();
        $this->admin = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->admin->assignRole('admin');
        
        $this->student = Student::factory()->create(['branch_id' => $this->branch->id]);
        $this->fee = Fee::factory()->create(['branch_id' => $this->branch->id]);
        $this->feeRecord = FeeRecord::factory()->create([
            'student_id' => $this->student->id,
            'fee_id' => $this->fee->id,
            'amount' => 1000,
            'paid_amount' => 0,
            'status' => 'pending',
        ]);
    }

    /** @test */
    public function admin_can_upload_receipt_when_recording_payment()
    {
        $this->actingAs($this->admin);
        
        $receiptFile = UploadedFile::fake()->create('receipt.pdf', 1024, 'application/pdf');
        
        $response = $this->post(route('payments.record.store', $this->feeRecord), [
            'amount' => 500,
            'payment_method' => 'cash',
            'payment_date' => now()->format('Y-m-d'),
            'notes' => 'Test payment with receipt',
            'receipt_file' => $receiptFile,
        ]);
        
        $response->assertRedirect();
        $response->assertSessionHas('success');
        
        $this->feeRecord->refresh();
        $this->assertNotNull($this->feeRecord->receipt_path);
        $this->assertEquals(500, $this->feeRecord->paid_amount);
        
        Storage::disk('public')->assertExists($this->feeRecord->receipt_path);
    }

    /** @test */
    public function admin_can_record_payment_without_receipt()
    {
        $this->actingAs($this->admin);
        
        $response = $this->post(route('payments.record.store', $this->feeRecord), [
            'amount' => 500,
            'payment_method' => 'cash',
            'payment_date' => now()->format('Y-m-d'),
            'notes' => 'Test payment without receipt',
        ]);
        
        $response->assertRedirect();
        $response->assertSessionHas('success');
        
        $this->feeRecord->refresh();
        $this->assertNull($this->feeRecord->receipt_path);
        $this->assertEquals(500, $this->feeRecord->paid_amount);
    }

    /** @test */
    public function receipt_upload_validates_file_type()
    {
        $this->actingAs($this->admin);
        
        $invalidFile = UploadedFile::fake()->create('document.txt', 1024, 'text/plain');
        
        $response = $this->post(route('payments.record.store', $this->feeRecord), [
            'amount' => 500,
            'payment_method' => 'cash',
            'payment_date' => now()->format('Y-m-d'),
            'receipt_file' => $invalidFile,
        ]);
        
        $response->assertSessionHasErrors('receipt_file');
        
        $this->feeRecord->refresh();
        $this->assertNull($this->feeRecord->receipt_path);
        $this->assertEquals(0, $this->feeRecord->paid_amount);
    }

    /** @test */
    public function receipt_upload_validates_file_size()
    {
        $this->actingAs($this->admin);
        
        // Create a file larger than 5MB
        $oversizedFile = UploadedFile::fake()->create('large.pdf', 6 * 1024, 'application/pdf');
        
        $response = $this->post(route('payments.record.store', $this->feeRecord), [
            'amount' => 500,
            'payment_method' => 'cash',
            'payment_date' => now()->format('Y-m-d'),
            'receipt_file' => $oversizedFile,
        ]);
        
        $response->assertSessionHasErrors('receipt_file');
    }

    /** @test */
    public function admin_can_view_payment_with_receipt()
    {
        $this->actingAs($this->admin);
        
        // Upload a receipt first
        $receiptFile = UploadedFile::fake()->create('receipt.pdf', 1024, 'application/pdf');
        $receiptPath = $receiptFile->store('receipts', 'public');
        
        $this->feeRecord->update([
            'paid_amount' => 500,
            'status' => 'partial',
            'receipt_path' => $receiptPath,
            'payment_method' => 'cash',
            'paid_date' => now(),
        ]);
        
        $response = $this->get(route('payments.record.show', $this->feeRecord));
        
        $response->assertOk();
        $response->assertSee('Payment Receipt');
        $response->assertSee('Download Receipt');
    }

    /** @test */
    public function admin_can_download_receipt()
    {
        $this->actingAs($this->admin);
        
        // Create and store a receipt file
        $receiptFile = UploadedFile::fake()->create('receipt.pdf', 1024, 'application/pdf');
        $receiptPath = $receiptFile->store('receipts', 'public');
        
        $this->feeRecord->update(['receipt_path' => $receiptPath]);
        
        $response = $this->get(route('payments.record.receipt', $this->feeRecord));
        
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    /** @test */
    public function download_receipt_returns_error_for_missing_file()
    {
        $this->actingAs($this->admin);
        
        $this->feeRecord->update(['receipt_path' => 'receipts/non-existent.pdf']);
        
        $response = $this->get(route('payments.record.receipt', $this->feeRecord));
        
        $response->assertRedirect();
        $response->assertSessionHas('error', 'Receipt file not found');
    }

    /** @test */
    public function admin_can_update_existing_receipt()
    {
        $this->actingAs($this->admin);
        
        // Create initial receipt
        $oldReceiptFile = UploadedFile::fake()->create('old_receipt.pdf', 1024, 'application/pdf');
        $oldReceiptPath = $oldReceiptFile->store('receipts', 'public');
        
        $this->feeRecord->update([
            'paid_amount' => 500,
            'receipt_path' => $oldReceiptPath,
        ]);
        
        // Upload new receipt
        $newReceiptFile = UploadedFile::fake()->create('new_receipt.pdf', 1024, 'application/pdf');
        
        $response = $this->post(route('payments.record.receipt.update', $this->feeRecord), [
            'receipt_file' => $newReceiptFile,
        ]);
        
        $response->assertRedirect();
        $response->assertSessionHas('success');
        
        $this->feeRecord->refresh();
        $this->assertNotEquals($oldReceiptPath, $this->feeRecord->receipt_path);
        
        // Old file should be deleted
        Storage::disk('public')->assertMissing($oldReceiptPath);
        // New file should exist
        Storage::disk('public')->assertExists($this->feeRecord->receipt_path);
    }

    /** @test */
    public function admin_can_delete_receipt()
    {
        $this->actingAs($this->admin);
        
        // Create receipt
        $receiptFile = UploadedFile::fake()->create('receipt.pdf', 1024, 'application/pdf');
        $receiptPath = $receiptFile->store('receipts', 'public');
        
        $this->feeRecord->update([
            'paid_amount' => 500,
            'receipt_path' => $receiptPath,
        ]);
        
        $response = $this->delete(route('payments.record.receipt.delete', $this->feeRecord));
        
        $response->assertRedirect();
        $response->assertSessionHas('success');
        
        $this->feeRecord->refresh();
        $this->assertNull($this->feeRecord->receipt_path);
        
        Storage::disk('public')->assertMissing($receiptPath);
    }

    /** @test */
    public function unauthorized_user_cannot_access_receipt_functions()
    {
        $unauthorizedUser = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->actingAs($unauthorizedUser);
        
        // Try to record payment with receipt
        $receiptFile = UploadedFile::fake()->create('receipt.pdf', 1024, 'application/pdf');
        
        $response = $this->post(route('payments.record.store', $this->feeRecord), [
            'amount' => 500,
            'payment_method' => 'cash',
            'payment_date' => now()->format('Y-m-d'),
            'receipt_file' => $receiptFile,
        ]);
        
        $response->assertForbidden();
    }

    /** @test */
    public function receipt_file_names_are_unique_and_secure()
    {
        $this->actingAs($this->admin);
        
        $receiptFile1 = UploadedFile::fake()->create('receipt.pdf', 1024, 'application/pdf');
        $receiptFile2 = UploadedFile::fake()->create('receipt.pdf', 1024, 'application/pdf');
        
        // Record first payment
        $this->post(route('payments.record.store', $this->feeRecord), [
            'amount' => 500,
            'payment_method' => 'cash',
            'payment_date' => now()->format('Y-m-d'),
            'receipt_file' => $receiptFile1,
        ]);
        
        $firstReceiptPath = $this->feeRecord->fresh()->receipt_path;
        
        // Create another fee record and payment
        $anotherFeeRecord = FeeRecord::factory()->create([
            'student_id' => $this->student->id,
            'fee_id' => $this->fee->id,
            'amount' => 1000,
            'paid_amount' => 0,
            'status' => 'pending',
        ]);
        
        $this->post(route('payments.record.store', $anotherFeeRecord), [
            'amount' => 500,
            'payment_method' => 'cash',
            'payment_date' => now()->format('Y-m-d'),
            'receipt_file' => $receiptFile2,
        ]);
        
        $secondReceiptPath = $anotherFeeRecord->fresh()->receipt_path;
        
        // File paths should be different
        $this->assertNotEquals($firstReceiptPath, $secondReceiptPath);
        
        // Both files should exist
        Storage::disk('public')->assertExists($firstReceiptPath);
        Storage::disk('public')->assertExists($secondReceiptPath);
        
        // File names should contain fee record IDs for security
        $this->assertStringContainsString((string)$this->feeRecord->id, $firstReceiptPath);
        $this->assertStringContainsString((string)$anotherFeeRecord->id, $secondReceiptPath);
    }

    /** @test */
    public function image_receipts_can_be_previewed()
    {
        $this->actingAs($this->admin);
        
        // Upload an image receipt
        $imageFile = UploadedFile::fake()->image('receipt.jpg', 100, 100);
        
        $this->post(route('payments.record.store', $this->feeRecord), [
            'amount' => 500,
            'payment_method' => 'cash',
            'payment_date' => now()->format('Y-m-d'),
            'receipt_file' => $imageFile,
        ]);
        
        $response = $this->get(route('payments.record.show', $this->feeRecord));
        
        $response->assertOk();
        $response->assertSee('Preview'); // Preview button should be visible for images
    }
}