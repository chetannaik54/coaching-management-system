<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Services\ProfileService;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\Branch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class ProfileServiceTest extends TestCase
{
    use RefreshDatabase;

    protected ProfileService $profileService;
    protected User $user;
    protected Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->profileService = app(ProfileService::class);
        
        // Create a branch
        $this->branch = Branch::factory()->create();
        
        // Create roles
        Role::create(['name' => 'student']);
        Role::create(['name' => 'teacher']);
        Role::create(['name' => 'admin']);
        Role::create(['name' => 'owner']);
    }

    public function test_get_profile_fields_for_student()
    {
        // Create a student user
        $user = User::factory()->create([
            'branch_id' => $this->branch->id
        ]);
        $user->assignRole('student');

        $fields = $this->profileService->getProfileFields($user);

        // Assert basic structure
        $this->assertIsArray($fields);
        $this->assertArrayHasKey('personal_info', $fields);
        $this->assertArrayHasKey('contact_info', $fields);
        $this->assertArrayHasKey('emergency_contacts', $fields);
        $this->assertArrayHasKey('parent_info', $fields);
        $this->assertArrayHasKey('medical_info', $fields);

        // Assert student-specific fields
        $this->assertArrayHasKey('emergency_contact_name', $fields['emergency_contacts']);
        $this->assertArrayHasKey('parent_name', $fields['parent_info']);
        $this->assertArrayHasKey('medical_conditions', $fields['medical_info']);

        // Assert field structure
        $nameField = $fields['personal_info']['name'];
        $this->assertArrayHasKey('label', $nameField);
        $this->assertArrayHasKey('type', $nameField);
        $this->assertArrayHasKey('value', $nameField);
        $this->assertArrayHasKey('required', $nameField);
        $this->assertArrayHasKey('validation', $nameField);
    }

    public function test_get_profile_fields_for_teacher()
    {
        // Create a teacher user
        $user = User::factory()->create([
            'branch_id' => $this->branch->id
        ]);
        $user->assignRole('teacher');

        $fields = $this->profileService->getProfileFields($user);

        // Assert basic structure
        $this->assertIsArray($fields);
        $this->assertArrayHasKey('personal_info', $fields);
        $this->assertArrayHasKey('emergency_contacts', $fields);
        $this->assertArrayHasKey('professional_info', $fields);

        // Assert teacher-specific fields
        $this->assertArrayHasKey('emergency_contact_name', $fields['emergency_contacts']);
        $this->assertArrayHasKey('social_media_links', $fields['professional_info']);

        // Assert no student-specific fields
        $this->assertArrayNotHasKey('parent_info', $fields);
        $this->assertArrayNotHasKey('medical_info', $fields);
    }

    public function test_get_profile_fields_for_admin()
    {
        // Create an admin user
        $user = User::factory()->create([
            'branch_id' => $this->branch->id
        ]);
        $user->assignRole('admin');

        $fields = $this->profileService->getProfileFields($user);

        // Assert basic structure
        $this->assertIsArray($fields);
        $this->assertArrayHasKey('personal_info', $fields);
        $this->assertArrayHasKey('emergency_contacts', $fields);

        // Assert admin has emergency contacts but not parent info
        $this->assertArrayHasKey('emergency_contact_name', $fields['emergency_contacts']);
        $this->assertArrayNotHasKey('parent_info', $fields);
    }

    public function test_update_profile_with_valid_data()
    {
        $user = User::factory()->create([
            'branch_id' => $this->branch->id
        ]);
        $user->assignRole('student');

        $profileData = [
            'name' => 'Updated Name',
            'phone' => '1234567890',
            'address' => '123 Test Street',
            'emergency_contact_name' => 'Emergency Contact',
            'emergency_contact_phone' => '0987654321',
            'parent_name' => 'Parent Name',
            'parent_phone' => '1122334455'
        ];

        $result = $this->profileService->updateProfile($user, $profileData);

        $this->assertTrue($result);

        // Verify user data was updated
        $user->refresh();
        $this->assertEquals('Updated Name', $user->name);

        // Verify profile data was created/updated
        $profile = $user->profile;
        $this->assertNotNull($profile);
        $this->assertEquals('1234567890', $profile->phone);
        $this->assertEquals('123 Test Street', $profile->address);
        $this->assertEquals('Emergency Contact', $profile->emergency_contact_name);
        $this->assertEquals('0987654321', $profile->emergency_contact_phone);
        $this->assertEquals('Parent Name', $profile->parent_name);
        $this->assertEquals('1122334455', $profile->parent_phone);
    }

    public function test_update_profile_with_invalid_data_throws_validation_exception()
    {
        $user = User::factory()->create([
            'branch_id' => $this->branch->id
        ]);
        $user->assignRole('student');

        $invalidData = [
            'email' => 'invalid-email', // Invalid email format
            'phone' => '', // Required field empty
        ];

        $this->expectException(ValidationException::class);
        $this->profileService->updateProfile($user, $invalidData);
    }

    public function test_get_emergency_contacts_for_student_with_profile()
    {
        $user = User::factory()->create([
            'branch_id' => $this->branch->id
        ]);
        $user->assignRole('student');

        // Create profile with emergency contacts
        UserProfile::factory()->create([
            'user_id' => $user->id,
            'emergency_contact_name' => 'Emergency Contact',
            'emergency_contact_phone' => '0987654321',
            'emergency_contact_relationship' => 'parent',
            'parent_name' => 'Parent Name',
            'parent_phone' => '1122334455',
            'parent_email' => 'parent@example.com'
        ]);

        $contacts = $this->profileService->getEmergencyContacts($user);

        $this->assertCount(2, $contacts);

        $emergencyContact = $contacts->first();
        $this->assertEquals('emergency', $emergencyContact['type']);
        $this->assertEquals('Emergency Contact', $emergencyContact['name']);
        $this->assertEquals('0987654321', $emergencyContact['phone']);
        $this->assertEquals('parent', $emergencyContact['relationship']);

        $parentContact = $contacts->last();
        $this->assertEquals('parent', $parentContact['type']);
        $this->assertEquals('Parent Name', $parentContact['name']);
        $this->assertEquals('1122334455', $parentContact['phone']);
        $this->assertEquals('parent@example.com', $parentContact['email']);
    }

    public function test_get_emergency_contacts_for_user_without_profile()
    {
        $user = User::factory()->create([
            'branch_id' => $this->branch->id
        ]);
        $user->assignRole('student');

        $contacts = $this->profileService->getEmergencyContacts($user);

        $this->assertCount(0, $contacts);
    }

    public function test_update_emergency_contacts_with_valid_data()
    {
        $user = User::factory()->create([
            'branch_id' => $this->branch->id
        ]);
        $user->assignRole('student');

        $contactData = [
            'emergency_contact_name' => 'New Emergency Contact',
            'emergency_contact_phone' => '5555555555',
            'emergency_contact_relationship' => 'sibling',
            'parent_name' => 'New Parent',
            'parent_phone' => '6666666666',
            'parent_email' => 'newparent@example.com'
        ];

        $result = $this->profileService->updateEmergencyContacts($user, $contactData);

        $this->assertTrue($result);

        $profile = $user->profile;
        $this->assertNotNull($profile);
        $this->assertEquals('New Emergency Contact', $profile->emergency_contact_name);
        $this->assertEquals('5555555555', $profile->emergency_contact_phone);
        $this->assertEquals('sibling', $profile->emergency_contact_relationship);
        $this->assertEquals('New Parent', $profile->parent_name);
        $this->assertEquals('6666666666', $profile->parent_phone);
        $this->assertEquals('newparent@example.com', $profile->parent_email);
    }

    public function test_update_emergency_contacts_with_invalid_data_throws_validation_exception()
    {
        $user = User::factory()->create([
            'branch_id' => $this->branch->id
        ]);
        $user->assignRole('student');

        $invalidData = [
            'emergency_contact_name' => '', // Required field empty
            'emergency_contact_phone' => '123', // Too short
            'parent_email' => 'invalid-email' // Invalid email format
        ];

        $this->expectException(ValidationException::class);
        $this->profileService->updateEmergencyContacts($user, $invalidData);
    }

    public function test_get_validation_rules_returns_correct_rules()
    {
        $user = User::factory()->create([
            'branch_id' => $this->branch->id
        ]);
        $user->assignRole('student');

        $rules = $this->profileService->getValidationRules($user);

        $this->assertIsArray($rules);
        $this->assertArrayHasKey('name', $rules);
        $this->assertArrayHasKey('email', $rules);
        $this->assertArrayHasKey('phone', $rules);
        $this->assertArrayHasKey('emergency_contact_name', $rules);
        $this->assertArrayHasKey('parent_name', $rules);

        // Check specific validation rules
        $this->assertStringContainsString('required', $rules['name']);
        $this->assertStringContainsString('email', $rules['email']);
        $this->assertStringContainsString('required', $rules['emergency_contact_name']);
    }

    public function test_profile_fields_are_cached()
    {
        $user = User::factory()->create([
            'branch_id' => $this->branch->id
        ]);
        $user->assignRole('student');

        // Clear cache first
        Cache::flush();

        // First call should cache the result
        $fields1 = $this->profileService->getProfileFields($user);
        
        // Second call should return cached result
        $fields2 = $this->profileService->getProfileFields($user);

        $this->assertEquals($fields1, $fields2);
    }

    public function test_medical_conditions_string_conversion()
    {
        $user = User::factory()->create([
            'branch_id' => $this->branch->id
        ]);
        $user->assignRole('student');

        $profileData = [
            'medical_conditions' => 'Asthma, Diabetes, Allergies'
        ];

        $this->profileService->updateProfile($user, $profileData);

        $profile = $user->profile;
        $this->assertIsArray($profile->medical_conditions);
        $this->assertContains('Asthma', $profile->medical_conditions);
        $this->assertContains('Diabetes', $profile->medical_conditions);
        $this->assertContains('Allergies', $profile->medical_conditions);
    }

    public function test_social_media_links_json_conversion()
    {
        $user = User::factory()->create([
            'branch_id' => $this->branch->id
        ]);
        $user->assignRole('teacher');

        $socialMediaJson = json_encode([
            'linkedin' => 'https://linkedin.com/in/teacher',
            'website' => 'https://teacher-website.com'
        ]);

        $profileData = [
            'social_media_links' => $socialMediaJson
        ];

        $this->profileService->updateProfile($user, $profileData);

        $profile = $user->profile;
        $this->assertIsArray($profile->social_media_links);
        $this->assertEquals('https://linkedin.com/in/teacher', $profile->social_media_links['linkedin']);
        $this->assertEquals('https://teacher-website.com', $profile->social_media_links['website']);
    }
}