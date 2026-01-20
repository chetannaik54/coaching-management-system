<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Assignment;
use App\Models\Test;
use App\Models\Announcement;
use App\Notifications\AssignmentCreated;
use App\Notifications\TestScheduled;
use App\Notifications\AnnouncementPosted;
use Illuminate\Support\Facades\Notification;

class NotificationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get student users
        $students = User::role('student')->get();
        
        if ($students->isEmpty()) {
            $this->command->info('No student users found. Skipping notification seeding.');
            return;
        }

        // Create sample notifications for each student
        foreach ($students as $student) {
            // Create some sample notifications directly in the database
            $student->notifications()->create([
                'id' => \Illuminate\Support\Str::uuid(),
                'type' => 'App\Notifications\AssignmentCreated',
                'data' => [
                    'type' => 'assignment_created',
                    'title' => 'New Assignment Posted',
                    'message' => 'New assignment "Mathematics Homework - Chapter 5" has been posted.',
                    'assignment_id' => 1,
                    'assignment_title' => 'Mathematics Homework - Chapter 5',
                    'batch_name' => 'Mathematics Grade 10',
                    'due_date' => now()->addDays(3)->toISOString(),
                    'action_url' => route('student.assignments'),
                    'icon' => 'assignment',
                    'color' => 'yellow'
                ],
                'created_at' => now()->subHours(2),
                'updated_at' => now()->subHours(2),
            ]);

            $student->notifications()->create([
                'id' => \Illuminate\Support\Str::uuid(),
                'type' => 'App\Notifications\TestScheduled',
                'data' => [
                    'type' => 'test_scheduled',
                    'title' => 'Test Scheduled',
                    'message' => 'Test "Physics Unit Test" has been scheduled.',
                    'test_id' => 1,
                    'test_title' => 'Physics Unit Test',
                    'batch_name' => 'Physics Grade 10',
                    'start_time' => now()->addDays(5)->toISOString(),
                    'action_url' => route('student.tests.index'),
                    'icon' => 'test',
                    'color' => 'purple'
                ],
                'created_at' => now()->subHours(4),
                'updated_at' => now()->subHours(4),
            ]);

            $student->notifications()->create([
                'id' => \Illuminate\Support\Str::uuid(),
                'type' => 'App\Notifications\AnnouncementPosted',
                'data' => [
                    'type' => 'announcement_posted',
                    'title' => 'Important Announcement',
                    'message' => 'School will remain closed tomorrow due to weather conditions.',
                    'announcement_id' => 1,
                    'announcement_title' => 'School Closure Notice',
                    'announcement_type' => 'urgent',
                    'action_url' => route('dashboard'),
                    'icon' => 'announcement',
                    'color' => 'red'
                ],
                'created_at' => now()->subHour(),
                'updated_at' => now()->subHour(),
            ]);

            $student->notifications()->create([
                'id' => \Illuminate\Support\Str::uuid(),
                'type' => 'App\Notifications\AnnouncementPosted',
                'data' => [
                    'type' => 'announcement_posted',
                    'title' => 'New Study Material',
                    'message' => 'New study materials for Chemistry have been uploaded.',
                    'announcement_id' => 2,
                    'announcement_title' => 'Chemistry Study Materials Available',
                    'announcement_type' => 'general',
                    'action_url' => route('student.study-materials'),
                    'icon' => 'announcement',
                    'color' => 'blue'
                ],
                'created_at' => now()->subDays(1),
                'updated_at' => now()->subDays(1),
                'read_at' => now()->subHours(12), // This one is read
            ]);
        }

        $this->command->info('Sample notifications created for ' . $students->count() . ' students.');
    }
}
