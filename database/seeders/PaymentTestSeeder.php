<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Student;
use App\Models\Fee;
use App\Models\Batch;
use App\Models\Branch;
use Illuminate\Support\Facades\Hash;

class PaymentTestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create a test branch if it doesn't exist
        $branch = Branch::firstOrCreate([
            'name' => 'Main Branch'
        ], [
            'address' => 'Test Address',
            'phone' => '1234567890', 
            'email' => 'main@test.com',
            'status' => 'active'
        ]);

        // Create a test batch
        $batch = Batch::firstOrCreate([
            'name' => 'Test Batch 2024'
        ], [
            'branch_id' => $branch->id,
            'subject' => 'General Studies',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'days_of_week' => ['Monday', 'Wednesday', 'Friday'],
            'start_date' => now(),
            'end_date' => now()->addMonths(6),
            'max_students' => 30,
            'fee_amount' => 3000.00,
            'status' => 'active',
            'description' => 'Test batch for payment system'
        ]);

        // Create a test student user
        $user = User::firstOrCreate([
            'email' => 'student@test.com'
        ], [
            'name' => 'Test Student',
            'password' => Hash::make('password'),
            'branch_id' => $branch->id
        ]);

        // Assign student role
        $user->assignRole('student');

        // Create student profile
        $student = Student::firstOrCreate([
            'email' => 'student@test.com'
        ], [
            'name' => 'Test Student',
            'phone' => '9876543210',
            'address' => 'Test Student Address',
            'guardian_name' => 'Test Guardian',
            'guardian_phone' => '9876543211',
            'guardian_email' => 'guardian@test.com',
            'date_of_birth' => '2000-01-01',
            'gender' => 'male',
            'branch_id' => $branch->id,
            'status' => 'active'
        ]);

        // Enroll student in batch
        $student->batches()->syncWithoutDetaching([
            $batch->id => [
                'enrolled_at' => now(),
                'status' => 'active'
            ]
        ]);

        // Create test fees
        $fees = [
            [
                'name' => 'Admission Fee',
                'type' => 'one-time',
                'description' => 'One-time admission fee for new students',
                'amount' => 5000.00,
                'applicable_to' => 'batch',
                'batch_id' => $batch->id,
                'branch_id' => $branch->id,
                'is_mandatory' => true,
                'status' => 'active'
            ],
            [
                'name' => 'Monthly Tuition',
                'type' => 'monthly',
                'description' => 'Monthly tuition fee for January 2026',
                'amount' => 3000.00,
                'applicable_to' => 'batch',
                'batch_id' => $batch->id,
                'branch_id' => $branch->id,
                'is_mandatory' => true,
                'status' => 'active'
            ],
            [
                'name' => 'Lab Fee',
                'type' => 'quarterly',
                'description' => 'Laboratory usage and equipment fee',
                'amount' => 1500.00,
                'applicable_to' => 'batch',
                'batch_id' => $batch->id,
                'branch_id' => $branch->id,
                'is_mandatory' => false,
                'status' => 'active'
            ]
        ];

        foreach ($fees as $feeData) {
            Fee::firstOrCreate([
                'name' => $feeData['name'],
                'batch_id' => $feeData['batch_id']
            ], $feeData);
        }

        $this->command->info('Payment test data created successfully!');
        $this->command->info('Test Student Login: student@test.com / password');
        $this->command->info('Created ' . count($fees) . ' test fees');
    }
}