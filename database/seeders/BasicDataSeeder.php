<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Branch;
use App\Models\Student;
use App\Models\Batch;
use Illuminate\Database\Seeder;

class BasicDataSeeder extends Seeder
{
    /**
     * Run the database seeder.
     */
    public function run(): void
    {
        // Create or get branch
        $branch = Branch::first();
        if (!$branch) {
            $branch = Branch::create([
                'name' => 'Main Branch',
                'address' => '123 Main Street, City',
                'phone' => '1234567890',
                'email' => 'branch@example.com',
                'status' => 'active',
            ]);
            $this->command->info('✓ Created main branch.');
        }

        // Create Owner
        if (!User::where('email', 'owner@example.com')->exists()) {
            $owner = User::create([
                'name' => 'Owner',
                'email' => 'owner@example.com',
                'phone' => '9999999999',
                'password' => bcrypt('password'),
                'branch_id' => $branch->id,
                'status' => 'active',
            ]);
            $owner->assignRole('owner');
            $this->command->info('✓ Created owner account (owner@example.com)');
        }

        // Create Admin
        if (!User::where('email', 'admin@example.com')->exists()) {
            $admin = User::create([
                'name' => 'Admin',
                'email' => 'admin@example.com',
                'phone' => '8888888888',
                'password' => bcrypt('password'),
                'branch_id' => $branch->id,
                'status' => 'active',
            ]);
            $admin->assignRole('admin');
            $this->command->info('✓ Created admin account (admin@example.com)');
        }

        // Create Teacher
        if (!User::where('email', 'teacher@example.com')->exists()) {
            $teacher = User::create([
                'name' => 'Teacher',
                'email' => 'teacher@example.com',
                'phone' => '7777777777',
                'password' => bcrypt('password'),
                'branch_id' => $branch->id,
                'status' => 'active',
            ]);
            $teacher->assignRole('teacher');
            $this->command->info('✓ Created teacher account (teacher@example.com)');
        }

        // Create Student
        if (!User::where('email', 'student@example.com')->exists()) {
            $student = User::create([
                'name' => 'Student',
                'email' => 'student@example.com',
                'phone' => '6666666666',
                'password' => bcrypt('password'),
                'branch_id' => $branch->id,
                'status' => 'active',
            ]);
            $student->assignRole('student');
            $this->command->info('✓ Created student account (student@example.com)');
        }

        // Create batches with different schedules (including today - Saturday)
        if (Batch::count() === 0) {
            $teacher = User::where('email', 'teacher@example.com')->first();
            
            // Batch 1: Monday, Wednesday, Friday
            Batch::create([
                'name' => 'Mathematics Grade 10',
                'branch_id' => $branch->id,
                'teacher_id' => $teacher->id,
                'subject' => 'Mathematics',
                'room' => 'Room 101',
                'start_time' => '09:00:00',
                'end_time' => '11:00:00',
                'days_of_week' => json_encode(['monday', 'wednesday', 'friday']),
                'start_date' => now()->subDays(30),
                'end_date' => now()->addDays(60),
                'status' => 'active',
                'max_students' => 30,
                'fee_amount' => 10000,
                'description' => 'Comprehensive Mathematics course for Grade 10 students',
            ]);

            // Batch 2: Saturday, Sunday (includes today)
            Batch::create([
                'name' => 'English Grade 10',
                'branch_id' => $branch->id,
                'teacher_id' => $teacher->id,
                'subject' => 'English',
                'room' => 'Room 102',
                'start_time' => '11:00:00',
                'end_time' => '13:00:00',
                'days_of_week' => json_encode(['saturday', 'sunday']),
                'start_date' => now()->subDays(30),
                'end_date' => now()->addDays(60),
                'status' => 'active',
                'max_students' => 30,
                'fee_amount' => 10000,
                'description' => 'English language and literature course',
            ]);

            // Batch 3: Daily (includes today)
            Batch::create([
                'name' => 'Science Grade 10',
                'branch_id' => $branch->id,
                'teacher_id' => $teacher->id,
                'subject' => 'Science',
                'room' => 'Room 103',
                'start_time' => '14:00:00',
                'end_time' => '16:00:00',
                'days_of_week' => json_encode(['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday']),
                'start_date' => now()->subDays(30),
                'end_date' => now()->addDays(60),
                'status' => 'active',
                'max_students' => 30,
                'fee_amount' => 10000,
                'description' => 'Science fundamentals course',
            ]);

            $this->command->info('✓ Created 3 batches (including today\'s schedule).');
        }

        // Create a Student record if none exist
        if (Student::count() === 0) {
            Student::create([
                'name' => 'Student',
                'email' => 'student@example.com',
                'phone' => '6666666666',
                'branch_id' => $branch->id,
                'status' => 'active',
                'date_of_birth' => now()->subYears(17),
                'address' => '123 Student Street, City',
                'guardian_name' => 'Parent',
                'guardian_phone' => '6666666665',
            ]);
            $this->command->info('✓ Created student record.');
        }

        $this->command->info('✓ Basic data seeded successfully!');
    }
}