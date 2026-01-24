<?php

namespace Tests\Unit;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Models\AttendanceThreshold;
use App\Models\CalendarEvent;
use App\Models\UserProfile;
use App\Models\AttendanceApproval;
use App\Models\AnnouncementApproval;
use App\Models\Announcement;
use App\Models\Batch;

class NewModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_attendance_threshold_model_creation()
    {
        $user = User::factory()->create();
        $creator = User::factory()->create();
        
        $threshold = AttendanceThreshold::factory()->create([
            'user_id' => $user->id,
            'created_by' => $creator->id,
            'threshold_count' => 5,
            'alert_enabled' => true,
            'batch_id' => null  // Explicitly set to null for global threshold
        ]);

        $this->assertDatabaseHas('attendance_thresholds', [
            'id' => $threshold->id,
            'user_id' => $user->id,
            'threshold_count' => 5,
            'alert_enabled' => true
        ]);

        $this->assertEquals($user->id, $threshold->user->id);
        $this->assertEquals($creator->id, $threshold->creator->id);
        $this->assertTrue($threshold->isEnabled());
        $this->assertTrue($threshold->isGlobal());
    }

    public function test_calendar_event_model_creation()
    {
        $user = User::factory()->create();
        
        $event = CalendarEvent::factory()->create([
            'user_id' => $user->id,
            'title' => 'Test Event',
            'event_type' => 'class'
        ]);

        $this->assertDatabaseHas('calendar_events', [
            'id' => $event->id,
            'user_id' => $user->id,
            'title' => 'Test Event',
            'event_type' => 'class'
        ]);

        $this->assertEquals($user->id, $event->user->id);
        $this->assertEquals('Test Event', $event->title);
    }

    public function test_user_profile_model_creation()
    {
        $user = User::factory()->create();
        
        $profile = UserProfile::factory()->create([
            'user_id' => $user->id,
            'phone' => '123-456-7890',
            'gender' => 'male'
        ]);

        $this->assertDatabaseHas('user_profiles', [
            'id' => $profile->id,
            'user_id' => $user->id,
            'phone' => '123-456-7890',
            'gender' => 'male'
        ]);

        $this->assertEquals($user->id, $profile->user->id);
        $this->assertEquals('123-456-7890', $profile->phone);
    }

    public function test_attendance_approval_model_creation()
    {
        $teacher = User::factory()->create();
        
        $approval = AttendanceApproval::factory()->create([
            'teacher_id' => $teacher->id,
            'status' => 'pending'
        ]);

        $this->assertDatabaseHas('attendance_approvals', [
            'id' => $approval->id,
            'teacher_id' => $teacher->id,
            'status' => 'pending'
        ]);

        $this->assertEquals($teacher->id, $approval->teacher->id);
        $this->assertTrue($approval->isPending());
        $this->assertTrue($approval->canBeApproved());
    }

    public function test_announcement_approval_model_creation()
    {
        $announcement = Announcement::factory()->create();
        $submitter = User::factory()->create();
        
        $approval = AnnouncementApproval::factory()->create([
            'announcement_id' => $announcement->id,
            'submitted_by' => $submitter->id,
            'status' => 'pending'
        ]);

        $this->assertDatabaseHas('announcement_approvals', [
            'id' => $approval->id,
            'announcement_id' => $announcement->id,
            'submitted_by' => $submitter->id,
            'status' => 'pending'
        ]);

        $this->assertEquals($announcement->id, $approval->announcement->id);
        $this->assertEquals($submitter->id, $approval->submitter->id);
        $this->assertTrue($approval->isPending());
        $this->assertTrue($approval->canBeApproved());
    }

    public function test_user_model_relationships()
    {
        $user = User::factory()->create();
        
        // Test attendance thresholds relationship
        $threshold = AttendanceThreshold::factory()->create(['user_id' => $user->id]);
        $this->assertTrue($user->attendanceThresholds->contains($threshold));
        
        // Test calendar events relationship
        $event = CalendarEvent::factory()->create(['user_id' => $user->id]);
        $this->assertTrue($user->calendarEvents->contains($event));
        
        // Test profile relationship
        $profile = UserProfile::factory()->create(['user_id' => $user->id]);
        $this->assertEquals($profile->id, $user->profile->id);
    }

    public function test_model_factory_states()
    {
        // Test AttendanceThreshold factory states
        $enabledThreshold = AttendanceThreshold::factory()->enabled()->make();
        $this->assertTrue($enabledThreshold->alert_enabled);
        
        $disabledThreshold = AttendanceThreshold::factory()->disabled()->make();
        $this->assertFalse($disabledThreshold->alert_enabled);
        
        // Test CalendarEvent factory states
        $classEvent = CalendarEvent::factory()->classEvent()->make();
        $this->assertEquals('class', $classEvent->event_type);
        
        $allDayEvent = CalendarEvent::factory()->allDay()->make();
        $this->assertTrue($allDayEvent->is_all_day);
        
        // Test UserProfile factory states
        $studentProfile = UserProfile::factory()->student()->make();
        $this->assertNotNull($studentProfile->parent_name);
        
        $teacherProfile = UserProfile::factory()->teacher()->make();
        $this->assertNull($teacherProfile->parent_name);
        
        // Test AttendanceApproval factory states
        $pendingApproval = AttendanceApproval::factory()->pending()->make();
        $this->assertEquals('pending', $pendingApproval->status);
        
        $approvedApproval = AttendanceApproval::factory()->approved()->make();
        $this->assertEquals('approved', $approvedApproval->status);
    }
}