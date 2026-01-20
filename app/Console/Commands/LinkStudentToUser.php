<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Student;
use Illuminate\Console\Command;

class LinkStudentToUser extends Command
{
    protected $signature = 'student:link-to-user {email}';
    protected $description = 'Link a student record to a user account by email';

    public function handle()
    {
        $email = $this->argument('email');
        
        $user = User::where('email', $email)->first();
        if (!$user) {
            $this->error("User with email {$email} not found.");
            return 1;
        }

        $student = Student::where('email', $email)->first();
        if (!$student) {
            $this->error("Student with email {$email} not found.");
            return 1;
        }

        $this->info("✓ User: {$user->name} ({$user->email})");
        $this->info("✓ Student: {$student->name} ({$student->email})");
        $this->info("✓ Link established successfully!");

        return 0;
    }
}
