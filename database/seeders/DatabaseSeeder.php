<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Run seeders in correct order
        $this->call([
            RolePermissionSeeder::class,     // Must run first to create roles
            BasicDataSeeder::class,
            NotificationSeeder::class,
            StudentFeaturesSeeder::class,
            BatchAssignmentSeeder::class,
            EnrollmentSeeder::class,
            AttendanceSeeder::class,         // Create attendance records
            AssignmentSeeder::class,         // Create assignments and submissions
            DoubtSeeder::class,
            TeacherLeaveSeeder::class,       // Create sample leave requests
            TestSystemSeeder::class,         // Create test system data
            QuestionBankSeeder::class,       // Create question bank data
        ]);
    }
}
