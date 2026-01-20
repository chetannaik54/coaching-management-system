<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\TeacherLeave;
use App\Models\User;
use Carbon\Carbon;

class TeacherLeaveSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get a teacher user
        $teacher = User::where('role', 'teacher')->first();
        
        if (!$teacher) {
            return;
        }

        // Create sample leave requests
        TeacherLeave::create([
            'teacher_id' => $teacher->id,
            'branch_id' => $teacher->branch_id,
            'start_date' => Carbon::now()->addDays(5),
            'end_date' => Carbon::now()->addDays(7),
            'type' => 'casual',
            'reason' => 'Personal work and family commitments',
            'status' => 'approved',
            'approved_by' => User::where('role', 'admin')->first()?->id,
            'approved_at' => Carbon::now(),
        ]);

        TeacherLeave::create([
            'teacher_id' => $teacher->id,
            'branch_id' => $teacher->branch_id,
            'start_date' => Carbon::now()->addDays(15),
            'end_date' => Carbon::now()->addDays(16),
            'type' => 'sick',
            'reason' => 'Medical appointment and recovery',
            'status' => 'pending',
        ]);

        TeacherLeave::create([
            'teacher_id' => $teacher->id,
            'branch_id' => $teacher->branch_id,
            'start_date' => Carbon::now()->subDays(10),
            'end_date' => Carbon::now()->subDays(9),
            'type' => 'emergency',
            'reason' => 'Family emergency',
            'status' => 'approved',
            'approved_by' => User::where('role', 'admin')->first()?->id,
            'approved_at' => Carbon::now()->subDays(10),
        ]);
    }
}
