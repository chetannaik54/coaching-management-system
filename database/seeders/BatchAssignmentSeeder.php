<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\User;
use Illuminate\Database\Seeder;

class BatchAssignmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $batches = Batch::where('teacher_id', null)->get();
        $teachers = User::role('teacher')->where('status', 'active')->get();

        if ($batches->isEmpty()) {
            $this->command->info('All batches already have teachers assigned.');
            return;
        }

        if ($teachers->isEmpty()) {
            $this->command->warn('No active teachers found. Skipping batch assignment seeding.');
            return;
        }

        $count = 0;
        foreach ($batches as $batch) {
            // Assign a random teacher
            $teacher = $teachers->random();
            $batch->update(['teacher_id' => $teacher->id]);
            $count++;
        }

        $this->command->info("Assigned $count batches to teachers successfully!");
    }
}
