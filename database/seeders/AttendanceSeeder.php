<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Student;
use App\Models\Batch;
use App\Models\User;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class AttendanceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $batches = Batch::all();
        $teacher = User::role('teacher')->first();

        if ($batches->isEmpty() || !$teacher) {
            $this->command->warn('No batches or teacher found. Skipping attendance seeding.');
            return;
        }

        $count = 0;
        $statuses = ['present', 'absent', 'late', 'excused'];

        foreach ($batches as $batch) {
            // Get students enrolled in this batch
            $students = $batch->students()->get();

            if ($students->isEmpty()) {
                continue;
            }

            // Create attendance records for the last 30 days
            for ($daysAgo = 30; $daysAgo >= 0; $daysAgo--) {
                $date = now()->subDays($daysAgo);

                // Check if this day matches the batch schedule
                $dayName = strtolower($date->format('l'));
                $daysOfWeek = is_array($batch->days_of_week) 
                    ? $batch->days_of_week 
                    : json_decode($batch->days_of_week, true);

                if (!in_array($dayName, $daysOfWeek)) {
                    continue;
                }

                // Create attendance for each student
                foreach ($students as $student) {
                    // Check if attendance already exists
                    $existing = Attendance::where('student_id', $student->id)
                        ->where('batch_id', $batch->id)
                        ->whereDate('date', $date)
                        ->exists();

                    if ($existing) {
                        continue;
                    }

                    // Randomly assign status (80% present, 10% absent, 5% late, 5% excused)
                    $rand = rand(1, 100);
                    if ($rand <= 80) {
                        $status = 'present';
                    } elseif ($rand <= 90) {
                        $status = 'absent';
                    } elseif ($rand <= 95) {
                        $status = 'late';
                    } else {
                        $status = 'excused';
                    }

                    Attendance::create([
                        'student_id' => $student->id,
                        'batch_id' => $batch->id,
                        'date' => $date->toDateString(),
                        'status' => $status,
                        'marked_at' => $date->copy()->setTimeFromTimeString($batch->start_time)->addMinutes(rand(0, 30)),
                        'marked_by' => $teacher->id,
                        'notes' => $status === 'excused' ? 'Medical leave' : null,
                    ]);

                    $count++;
                }
            }
        }

        $this->command->info("✓ Created $count attendance records successfully!");
    }
}
