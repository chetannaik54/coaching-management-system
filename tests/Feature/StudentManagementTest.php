<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Branch;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Spatie\Permission\Models\Role;

class StudentManagementTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Seed roles and permissions
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    }

    /**
     * Property 3: Data Completeness Validation
     * Validates: Requirements 2.1, 3.1, 6.2, 9.2, 12.1
     * 
     * Tests that student data is properly validated and stored with all required fields
     */
    public function test_student_data_completeness_validation()
    {
        // Create test branch and admin user
        $branch = Branch::factory()->create();
        $admin = User::factory()->create([
            'branch_id' => $branch->id,
            'status' => 'active'
        ]);
        $admin->assignRole('admin');

        $this->actingAs($admin);

        // Test with complete valid data
        $completeData = [
            'name' => $this->faker->name,
            'email' => $this->faker->unique()->safeEmail,
            'phone' => $this->faker->phoneNumber,
            'address' => $this->faker->address,
            'guardian_name' => $this->faker->name,
            'guardian_phone' => $this->faker->phoneNumber,
            'guardian_email' => $this->faker->safeEmail,
            'date_of_birth' => $this->faker->date('Y-m-d', '-10 years'),
            'gender' => $this->faker->randomElement(['male', 'female', 'other']),
            'status' => 'active',
            'notes' => $this->faker->paragraph,
        ];

        $response = $this->post(route('students.store'), $completeData);
        $response->assertRedirect();
        
        $student = Student::where('email', $completeData['email'])->first();
        $this->assertNotNull($student);
        
        // Verify all data is stored correctly
        $this->assertEquals($completeData['name'], $student->name);
        $this->assertEquals($completeData['email'], $student->email);
        // Phone numbers are cleaned by the request validation
        $this->assertEquals(preg_replace('/[^0-9+\-\s]/', '', $completeData['phone']), $student->phone);
        $this->assertEquals($completeData['guardian_name'], $student->guardian_name);
        $this->assertEquals(preg_replace('/[^0-9+\-\s]/', '', $completeData['guardian_phone']), $student->guardian_phone);
        $this->assertEquals($branch->id, $student->branch_id);

        // Test with minimal required data
        $minimalData = [
            'name' => $this->faker->name,
            'phone' => $this->faker->phoneNumber,
            'guardian_name' => $this->faker->name,
            'guardian_phone' => $this->faker->phoneNumber,
            'status' => 'active',
        ];

        $response = $this->post(route('students.store'), $minimalData);
        $response->assertRedirect();
        
        $student = Student::where('name', $minimalData['name'])->first();
        $this->assertNotNull($student);
        $this->assertEquals($minimalData['name'], $student->name);
        $this->assertEquals($branch->id, $student->branch_id);

        // Test validation failures for required fields
        $invalidData = [
            'email' => $this->faker->safeEmail,
            'phone' => $this->faker->phoneNumber,
        ];

        $response = $this->post(route('students.store'), $invalidData);
        $response->assertSessionHasErrors(['name', 'guardian_name', 'guardian_phone']);
    }

    /**
     * Property 7: Data Preservation on Removal
     * Validates: Requirements 2.3
     * 
     * Tests that student data is preserved when "deleted" (soft delete)
     */
    public function test_student_data_preservation_on_removal()
    {
        // Create test data
        $branch = Branch::factory()->create();
        $admin = User::factory()->create([
            'branch_id' => $branch->id,
            'status' => 'active'
        ]);
        $admin->assignRole('admin');
        
        $student = Student::factory()->create([
            'branch_id' => $branch->id,
            'name' => 'Test Student',
            'email' => 'test@example.com',
            'status' => 'active'
        ]);

        $this->actingAs($admin);

        // Store original data
        $originalData = $student->toArray();
        $studentId = $student->id;

        // Delete the student
        $response = $this->delete(route('students.destroy', $student));
        $response->assertRedirect(route('students.index'));

        // Verify student is soft deleted (not in normal queries)
        $this->assertNull(Student::find($studentId));
        
        // Verify student data is preserved in database
        $deletedStudent = Student::withTrashed()->find($studentId);
        $this->assertNotNull($deletedStudent);
        $this->assertNotNull($deletedStudent->deleted_at);
        
        // Verify all original data is preserved
        $this->assertEquals($originalData['name'], $deletedStudent->name);
        $this->assertEquals($originalData['email'], $deletedStudent->email);
        $this->assertEquals($originalData['phone'], $deletedStudent->phone);
        $this->assertEquals($originalData['guardian_name'], $deletedStudent->guardian_name);
        $this->assertEquals($originalData['guardian_phone'], $deletedStudent->guardian_phone);
        $this->assertEquals($originalData['branch_id'], $deletedStudent->branch_id);

        // Test that we can still access historical data
        $this->assertEquals('Test Student', $deletedStudent->name);
        $this->assertEquals('test@example.com', $deletedStudent->email);
    }

    /**
     * Property 5: Status Field Validation
     * Validates: Requirements 2.4, 12.2, 12.3
     * 
     * Tests that student status changes work correctly and maintain data integrity
     */
    public function test_student_status_validation()
    {
        // Create test data
        $branch = Branch::factory()->create();
        $admin = User::factory()->create([
            'branch_id' => $branch->id,
            'status' => 'active'
        ]);
        $admin->assignRole('admin');
        
        $student = Student::factory()->create([
            'branch_id' => $branch->id,
            'status' => 'active'
        ]);

        $this->actingAs($admin);

        // Test valid status values during creation
        $validStatuses = ['active', 'inactive'];
        
        foreach ($validStatuses as $status) {
            $studentData = [
                'name' => $this->faker->name,
                'phone' => $this->faker->phoneNumber,
                'guardian_name' => $this->faker->name,
                'guardian_phone' => $this->faker->phoneNumber,
                'status' => $status,
            ];

            $response = $this->post(route('students.store'), $studentData);
            $response->assertRedirect();
            
            $createdStudent = Student::where('name', $studentData['name'])->first();
            $this->assertEquals($status, $createdStudent->status);
        }

        // Test invalid status values
        $invalidData = [
            'name' => $this->faker->name,
            'phone' => $this->faker->phoneNumber,
            'guardian_name' => $this->faker->name,
            'guardian_phone' => $this->faker->phoneNumber,
            'status' => 'invalid_status',
        ];

        $response = $this->post(route('students.store'), $invalidData);
        $response->assertSessionHasErrors(['status']);

        // Test status toggle functionality
        $this->assertEquals('active', $student->status);
        
        $response = $this->patch(route('students.toggle-status', $student));
        $response->assertRedirect();
        
        $student->refresh();
        $this->assertEquals('inactive', $student->status);
        
        // Toggle back
        $response = $this->patch(route('students.toggle-status', $student));
        $response->assertRedirect();
        
        $student->refresh();
        $this->assertEquals('active', $student->status);

        // Test status update through edit form
        $updateData = [
            'name' => $student->name,
            'phone' => $student->phone,
            'guardian_name' => $student->guardian_name,
            'guardian_phone' => $student->guardian_phone,
            'status' => 'inactive',
        ];

        $response = $this->put(route('students.update', $student), $updateData);
        $response->assertRedirect();
        
        $student->refresh();
        $this->assertEquals('inactive', $student->status);
    }

    /**
     * Test branch isolation for students
     */
    public function test_student_branch_isolation()
    {
        // Create two branches
        $branch1 = Branch::factory()->create(['name' => 'Branch 1']);
        $branch2 = Branch::factory()->create(['name' => 'Branch 2']);

        // Create admin users for each branch
        $admin1 = User::factory()->create([
            'branch_id' => $branch1->id,
            'status' => 'active'
        ]);
        $admin1->assignRole('admin');
        
        $admin2 = User::factory()->create([
            'branch_id' => $branch2->id,
            'status' => 'active'
        ]);
        $admin2->assignRole('admin');

        // Create students in each branch
        $student1 = Student::factory()->create(['branch_id' => $branch1->id]);
        $student2 = Student::factory()->create(['branch_id' => $branch2->id]);

        // Test that admin1 can only see students from branch1
        $this->actingAs($admin1);
        $response = $this->get(route('students.index'));
        $response->assertStatus(200);
        
        // Admin1 should see student1 but not student2
        $students = Student::all();
        $this->assertTrue($students->contains($student1));
        $this->assertFalse($students->contains($student2));

        // Test that admin2 can only see students from branch2
        $this->actingAs($admin2);
        $students = Student::all();
        $this->assertFalse($students->contains($student1));
        $this->assertTrue($students->contains($student2));

        // Test that owner can see all students
        $owner = User::factory()->create(['status' => 'active']);
        $owner->assignRole('owner');
        
        $this->actingAs($owner);
        $students = Student::all();
        $this->assertTrue($students->contains($student1));
        $this->assertTrue($students->contains($student2));
    }

    /**
     * Test student CRUD operations with proper permissions
     */
    public function test_student_crud_operations_with_permissions()
    {
        $branch = Branch::factory()->create();
        $admin = User::factory()->create([
            'branch_id' => $branch->id,
            'status' => 'active'
        ]);
        $admin->assignRole('admin');
        
        $teacher = User::factory()->create([
            'branch_id' => $branch->id,
            'status' => 'active'
        ]);
        $teacher->assignRole('teacher');

        $this->actingAs($admin);

        // Test create
        $studentData = [
            'name' => 'Test Student',
            'phone' => '1234567890',
            'guardian_name' => 'Test Guardian',
            'guardian_phone' => '0987654321',
            'status' => 'active',
        ];

        $response = $this->post(route('students.store'), $studentData);
        $response->assertRedirect();
        
        $student = Student::where('name', 'Test Student')->first();
        $this->assertNotNull($student);

        // Test read
        $response = $this->get(route('students.show', $student));
        $response->assertStatus(200);

        // Test update
        $updateData = array_merge($studentData, ['name' => 'Updated Student']);
        $response = $this->put(route('students.update', $student), $updateData);
        $response->assertRedirect();
        
        $student->refresh();
        $this->assertEquals('Updated Student', $student->name);

        // Test delete
        $response = $this->delete(route('students.destroy', $student));
        $response->assertRedirect();
        
        $this->assertSoftDeleted($student);

        // Test that teacher has limited access
        $this->actingAs($teacher);
        
        $newStudent = Student::factory()->create(['branch_id' => $branch->id]);
        
        // Teacher can view
        $response = $this->get(route('students.show', $newStudent));
        $response->assertStatus(200);
        
        // Teacher cannot create (should be forbidden)
        $response = $this->post(route('students.store'), $studentData);
        $response->assertStatus(403);
    }
}