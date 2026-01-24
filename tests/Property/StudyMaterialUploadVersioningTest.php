<?php

namespace Tests\Property;

use Tests\TestCase;
use App\Models\User;
use App\Models\Branch;
use App\Models\Batch;
use App\Models\StudyMaterial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

/**
 * **Feature: education-management-system, Property 13: File Upload and Versioning**
 * 
 * Property: For any study material upload, the system should properly store the file, 
 * link it to the correct batch, and maintain version history by date.
 * 
 * **Validates: Requirements 10.1, 10.3, 10.4**
 */
class StudyMaterialUploadVersioningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create roles and permissions
        $this->createRolesAndPermissions();
        
        // Set up fake storage
        Storage::fake('public');
    }

    private function createRolesAndPermissions()
    {
        // Create permissions
        $permissions = [
            'materials.view',
            'materials.upload',
            'materials.edit',
            'materials.delete',
            'materials.download',
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }

        // Create roles
        $owner = Role::create(['name' => 'owner']);
        $admin = Role::create(['name' => 'admin']);
        $teacher = Role::create(['name' => 'teacher']);

        // Assign permissions
        $owner->syncPermissions(Permission::all());
        $admin->syncPermissions(Permission::all());
        $teacher->syncPermissions([
            'materials.view',
            'materials.upload',
            'materials.edit',
            'materials.download',
        ]);
    }

    /**
     * Property Test: File Upload and Versioning Integrity
     * 
     * Tests that for any valid study material upload:
     * 1. File is properly stored with versioned filename
     * 2. Material is correctly linked to the specified batch
     * 3. Version history is maintained by date
     * 4. File organization follows batch system structure
     */
    public function test_file_upload_and_versioning_property()
    {
        // Run property test with multiple iterations
        for ($i = 0; $i < 10; $i++) {
            $this->runSinglePropertyTest();
        }
    }

    private function runSinglePropertyTest()
    {
        // Generate test data
        $branch = Branch::factory()->create();
        $batch = Batch::factory()->create(['branch_id' => $branch->id]);
        $teacher = User::factory()->create(['branch_id' => $branch->id]);
        $teacher->assignRole('teacher');
        $batch->update(['teacher_id' => $teacher->id]);

        // Generate random file data
        $fileTypes = ['pdf', 'document', 'presentation', 'image'];
        $fileType = $fileTypes[array_rand($fileTypes)];
        $extensions = [
            'pdf' => 'pdf',
            'document' => 'docx',
            'presentation' => 'pptx',
            'image' => 'jpg'
        ];
        $extension = $extensions[$fileType];
        
        $originalFilename = 'test_material_' . uniqid() . '.' . $extension;
        $title = 'Test Material ' . uniqid();
        $description = 'Test description ' . uniqid();
        
        // Create fake file
        $file = UploadedFile::fake()->create($originalFilename, rand(100, 1000));

        // Act as teacher and upload material
        $this->actingAs($teacher);

        $response = $this->post(route('study-materials.store'), [
            'title' => $title,
            'description' => $description,
            'batch_id' => $batch->id,
            'type' => $fileType,
            'file' => $file,
            'status' => 'active'
        ]);

        // Assert successful creation
        $response->assertStatus(302);
        
        // Retrieve the created material
        $material = StudyMaterial::where('title', $title)->first();
        $this->assertNotNull($material, 'Study material should be created');

        // **Property Assertion 1: File is properly stored with versioned filename**
        $this->assertNotNull($material->file_path, 'File path should be set');
        $this->assertStringStartsWith('study-materials/batch_' . $batch->id . '/', $material->file_path, 
            'File should be stored in batch-specific directory');
        $this->assertStringContainsString(pathinfo($originalFilename, PATHINFO_FILENAME), $material->file_path,
            'File path should contain original filename');
        $this->assertStringEndsWith('.' . $extension, $material->file_path,
            'File should maintain original extension');
        
        // Verify file exists in storage
        Storage::disk('public')->assertExists($material->file_path);

        // **Property Assertion 2: Material is correctly linked to the specified batch**
        $this->assertEquals($batch->id, $material->batch_id, 'Material should be linked to correct batch');
        $this->assertEquals($teacher->id, $material->teacher_id, 'Material should be linked to uploading teacher');

        // **Property Assertion 3: Version information is maintained**
        $this->assertNotNull($material->version, 'Version should be set');
        $this->assertNotNull($material->original_filename, 'Original filename should be preserved');
        $this->assertEquals($originalFilename, $material->original_filename, 'Original filename should match uploaded file');
        $this->assertNotNull($material->file_size, 'File size should be recorded');
        $this->assertGreaterThan(0, $material->file_size, 'File size should be positive');

        // **Property Assertion 4: File organization follows batch system structure**
        $expectedPathPattern = '/^study-materials\/batch_' . $batch->id . '\/.*_\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2}\.' . $extension . '$/';
        $this->assertMatchesRegularExpression($expectedPathPattern, $material->file_path,
            'File path should follow versioned naming convention with batch organization');

        // Test version history functionality
        $this->testVersionHistory($material, $teacher, $batch, $fileType, $extension);
    }

    private function testVersionHistory(StudyMaterial $originalMaterial, User $teacher, Batch $batch, string $fileType, string $extension)
    {
        // Upload a new version of the same material (same title, same batch)
        $newFilename = 'updated_material_' . uniqid() . '.' . $extension;
        $newFile = UploadedFile::fake()->create($newFilename, rand(100, 1000));

        $this->actingAs($teacher);

        $response = $this->post(route('study-materials.store'), [
            'title' => $originalMaterial->title, // Same title to create version
            'description' => 'Updated description ' . uniqid(),
            'batch_id' => $batch->id,
            'type' => $fileType,
            'file' => $newFile,
            'status' => 'active'
        ]);

        $response->assertStatus(302);

        // Get the new version
        $newMaterial = StudyMaterial::where('title', $originalMaterial->title)
            ->where('id', '!=', $originalMaterial->id)
            ->first();

        $this->assertNotNull($newMaterial, 'New version should be created');

        // **Property Assertion 5: Version history is maintained**
        $versions = StudyMaterial::where('batch_id', $batch->id)
            ->where('title', $originalMaterial->title)
            ->orderBy('created_at', 'desc')
            ->get();

        $this->assertGreaterThanOrEqual(2, $versions->count(), 'Should have at least 2 versions');

        // Verify each version has unique file paths and version timestamps
        $filePaths = $versions->pluck('file_path')->toArray();
        $this->assertEquals(count($filePaths), count(array_unique($filePaths)), 
            'Each version should have unique file path');

        $versionTimestamps = $versions->pluck('version')->filter()->toArray();
        $this->assertGreaterThan(0, count($versionTimestamps), 'Versions should have timestamps');

        // Verify files are stored separately
        foreach ($versions as $version) {
            if ($version->file_path) {
                Storage::disk('public')->assertExists($version->file_path);
            }
        }

        // **Property Assertion 6: Version methods work correctly**
        $allVersions = $originalMaterial->getVersions();
        $this->assertGreaterThan(0, $allVersions->count(), 'Should find other versions');

        // Test latest version detection
        $latestVersion = $versions->first();
        $this->assertTrue($latestVersion->isLatestVersion(), 'Latest version should be identified correctly');
        
        if ($versions->count() > 1) {
            $olderVersion = $versions->last();
            $this->assertFalse($olderVersion->isLatestVersion(), 'Older version should not be identified as latest');
        }
    }

    /**
     * Property Test: External Link Materials
     * 
     * Tests that external link materials are properly handled without file storage
     */
    public function test_external_link_materials_property()
    {
        for ($i = 0; $i < 5; $i++) {
            $this->runExternalLinkPropertyTest();
        }
    }

    private function runExternalLinkPropertyTest()
    {
        // Generate test data
        $branch = Branch::factory()->create();
        $batch = Batch::factory()->create(['branch_id' => $branch->id]);
        $teacher = User::factory()->create(['branch_id' => $branch->id]);
        $teacher->assignRole('teacher');
        $batch->update(['teacher_id' => $teacher->id]);

        $title = 'External Link Material ' . uniqid();
        $externalLink = 'https://example.com/resource/' . uniqid();

        $this->actingAs($teacher);

        $response = $this->post(route('study-materials.store'), [
            'title' => $title,
            'description' => 'External link description',
            'batch_id' => $batch->id,
            'type' => 'link',
            'external_link' => $externalLink,
            'status' => 'active'
        ]);

        $response->assertStatus(302);

        $material = StudyMaterial::where('title', $title)->first();
        $this->assertNotNull($material);

        // **Property Assertion: External links are handled correctly**
        $this->assertEquals('link', $material->type);
        $this->assertEquals($externalLink, $material->external_link);
        $this->assertNull($material->file_path, 'Link materials should not have file path');
        $this->assertNull($material->file_size, 'Link materials should not have file size');
        $this->assertEquals($batch->id, $material->batch_id, 'Should be linked to correct batch');
    }

    /**
     * Property Test: File Organization Structure
     * 
     * Tests that files are organized properly by batch system
     */
    public function test_file_organization_structure_property()
    {
        for ($i = 0; $i < 10; $i++) {
            $this->runFileOrganizationPropertyTest();
        }
    }

    private function runFileOrganizationPropertyTest()
    {
        $branch = Branch::factory()->create();
        $batch = Batch::factory()->create(['branch_id' => $branch->id]);
        $teacher = User::factory()->create(['branch_id' => $branch->id]);
        $teacher->assignRole('teacher');
        $batch->update(['teacher_id' => $teacher->id]);

        $material = new StudyMaterial([
            'batch_id' => $batch->id,
            'teacher_id' => $teacher->id,
            'title' => 'Test Material',
            'type' => 'pdf'
        ]);

        $originalFilename = 'test-document-' . uniqid() . '.pdf';
        $versionedFilename = $material->generateVersionedFilename($originalFilename, $batch->id);

        // **Property Assertion: File organization follows batch system structure**
        $this->assertStringStartsWith("batch_{$batch->id}/", $versionedFilename,
            'Versioned filename should start with batch directory');
        
        $this->assertStringContainsString(pathinfo($originalFilename, PATHINFO_FILENAME), $versionedFilename,
            'Versioned filename should contain original filename');
        
        $this->assertMatchesRegularExpression('/\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2}/', $versionedFilename,
            'Versioned filename should contain timestamp');
        
        $this->assertStringEndsWith('.pdf', $versionedFilename,
            'Versioned filename should preserve extension');
    }
}