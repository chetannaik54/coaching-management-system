<?php

namespace Tests\Unit\Components;

use Tests\TestCase;
use App\Components\ProfileFormComponent;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\ProfileService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;

class ProfileFormComponentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        
        // Create roles if they don't exist
        if (!Role::where('name', 'student')->exists()) {
            Role::create(['name' => 'student']);
        }
        if (!Role::where('name', 'teacher')->exists()) {
            Role::create(['name' => 'teacher']);
        }
        if (!Role::where('name', 'admin')->exists()) {
            Role::create(['name' => 'admin']);
        }
    }

    public function test_component_renders_for_authenticated_user(): void
    {
        $user = User::factory()->create();
        $user->assignRole('student');
        UserProfile::factory()->create(['user_id' => $user->id]);
        
        Auth::login($user);
        
        $component = new ProfileFormComponent($user);
        
        $this->assertTrue($component->shouldRender());
        
        $view = $component->render();
        $this->assertNotNull($view);
    }

    public function test_component_does_not_render_without_user(): void
    {
        $component = new ProfileFormComponent(null);
        
        $this->assertFalse($component->shouldRender());
    }

    public function test_student_gets_role_specific_fields(): void
    {
        $user = User::factory()->create();
        $user->assignRole('student');
        UserProfile::factory()->create(['user_id' => $user->id]);
        
        Auth::login($user);
        
        $component = new ProfileFormComponent($user);
        $sections = $component->getFieldSections();
        
        // Students should have emergency contacts and parent info sections
        $this->assertArrayHasKey('emergency_contacts', $sections);
        $this->assertArrayHasKey('parent_info', $sections);
        $this->assertArrayHasKey('medical_info', $sections);
        
        // Should have payment section by default
        $this->assertArrayHasKey('payment_info', $sections);
    }

    public function test_teacher_gets_role_specific_fields(): void
    {
        $user = User::factory()->create();
        $user->assignRole('teacher');
        UserProfile::factory()->create(['user_id' => $user->id]);
        
        Auth::login($user);
        
        $component = new ProfileFormComponent($user);
        $sections = $component->getFieldSections();
        
        // Teachers should have emergency contacts and professional info
        $this->assertArrayHasKey('emergency_contacts', $sections);
        $this->assertArrayHasKey('professional_info', $sections);
        
        // Should have analytics section by default
        $this->assertArrayHasKey('analytics', $sections);
        
        // Should not have parent info or medical info
        $this->assertArrayNotHasKey('parent_info', $sections);
        $this->assertArrayNotHasKey('medical_info', $sections);
    }

    public function test_analytics_section_configuration(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');
        UserProfile::factory()->create(['user_id' => $user->id]);
        
        Auth::login($user);
        
        $component = new ProfileFormComponent($user, showAnalytics: true);
        $sections = $component->getFieldSections();
        
        $this->assertArrayHasKey('analytics', $sections);
        
        $analyticsFields = $sections['analytics']['fields'];
        $this->assertArrayHasKey('analytics_preferences', $analyticsFields);
        $this->assertArrayHasKey('data_sharing_consent', $analyticsFields);
        $this->assertArrayHasKey('performance_tracking', $analyticsFields);
    }

    public function test_payment_section_configuration(): void
    {
        $user = User::factory()->create();
        $user->assignRole('student');
        UserProfile::factory()->create(['user_id' => $user->id]);
        
        Auth::login($user);
        
        $component = new ProfileFormComponent($user, showPayments: true);
        $sections = $component->getFieldSections();
        
        $this->assertArrayHasKey('payment_info', $sections);
        
        $paymentFields = $sections['payment_info']['fields'];
        $this->assertArrayHasKey('payment_method_preference', $paymentFields);
        $this->assertArrayHasKey('billing_address', $paymentFields);
        $this->assertArrayHasKey('payment_notifications', $paymentFields);
    }

    public function test_validation_rules_generation(): void
    {
        $user = User::factory()->create();
        $user->assignRole('student');
        UserProfile::factory()->create(['user_id' => $user->id]);
        
        Auth::login($user);
        
        $component = new ProfileFormComponent($user);
        $validationRulesJson = $component->getValidationRulesForJs();
        
        $this->assertIsString($validationRulesJson);
        
        $rules = json_decode($validationRulesJson, true);
        $this->assertIsArray($rules);
        
        // Should have rules for required student fields
        $this->assertArrayHasKey('emergency_contact_name', $rules);
        $this->assertArrayHasKey('parent_name', $rules);
    }

    public function test_form_data_extraction(): void
    {
        $user = User::factory()->create();
        $user->assignRole('teacher');
        $profile = UserProfile::factory()->create([
            'user_id' => $user->id,
            'phone' => '1234567890',
            'emergency_contact_name' => 'John Doe',
            'analytics_preferences' => ['performance' => true],
            'data_sharing_consent' => true
        ]);
        
        Auth::login($user);
        
        $component = new ProfileFormComponent($user);
        
        // Access the protected formData property via reflection
        $reflection = new \ReflectionClass($component);
        $formDataProperty = $reflection->getProperty('formData');
        $formDataProperty->setAccessible(true);
        $formData = $formDataProperty->getValue($component);
        
        $this->assertEquals('1234567890', $formData['phone']);
        $this->assertEquals('John Doe', $formData['emergency_contact_name']);
        
        // Check if data_sharing_consent exists in form data (it should for teachers with analytics)
        if (isset($formData['data_sharing_consent'])) {
            $this->assertTrue($formData['data_sharing_consent']);
        }
    }

    public function test_section_collapsible_configuration(): void
    {
        $user = User::factory()->create();
        $user->assignRole('student');
        UserProfile::factory()->create(['user_id' => $user->id]);
        
        Auth::login($user);
        
        $component = new ProfileFormComponent($user);
        $sections = $component->getFieldSections();
        
        // Personal info should not be collapsible
        $this->assertFalse($sections['personal_info']['collapsible']);
        $this->assertTrue($sections['personal_info']['expanded']);
        
        // Medical info should be collapsible
        $this->assertTrue($sections['medical_info']['collapsible']);
        
        // Analytics should be collapsible if present (students may not have it by default)
        if (isset($sections['analytics'])) {
            $this->assertTrue($sections['analytics']['collapsible']);
        }
        
        // Payment info should be collapsible if present
        if (isset($sections['payment_info'])) {
            $this->assertTrue($sections['payment_info']['collapsible']);
        }
    }

    public function test_component_handles_missing_profile(): void
    {
        $user = User::factory()->create();
        $user->assignRole('teacher');
        // No profile created
        
        Auth::login($user);
        
        $component = new ProfileFormComponent($user);
        
        // Should still render without errors
        $this->assertTrue($component->shouldRender());
        
        $view = $component->render();
        $this->assertNotNull($view);
    }
}