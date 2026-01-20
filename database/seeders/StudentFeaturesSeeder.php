<?php

namespace Database\Seeders;

use App\Models\Certificate;
use App\Models\Leaderboard;
use App\Models\SupportTicket;
use App\Models\Referral;
use App\Models\Offer;
use App\Models\Student;
use App\Models\Batch;
use Illuminate\Database\Seeder;

class StudentFeaturesSeeder extends Seeder
{
    public function run(): void
    {
        // Get first 5 students
        $students = Student::take(5)->get();
        $batches = Batch::take(3)->get();

        if ($students->isEmpty() || $batches->isEmpty()) {
            $this->command->warn('No students or batches found. Please create them first.');
            return;
        }

        // Create Certificates
        $this->createCertificates($students, $batches);

        // Create Leaderboards
        $this->createLeaderboards($students, $batches);

        // Create Support Tickets
        $this->createSupportTickets($students);

        // Create Referrals
        $this->createReferrals($students);

        // Create Offers
        $this->createOffers();

        $this->command->info('✓ Student features sample data created successfully!');
    }

    private function createCertificates($students, $batches): void
    {
        $titles = [
            'Advanced Mathematics',
            'English Communication',
            'Science Fundamentals',
            'Computer Programming',
            'Digital Marketing',
        ];

        $count = 0;
        foreach ($students as $index => $student) {
            foreach ($batches as $batch) {
                // Check if certificate already exists
                $existing = Certificate::where('student_id', $student->id)
                    ->where('batch_id', $batch->id)
                    ->exists();

                if ($existing) {
                    continue;
                }

                Certificate::create([
                    'student_id' => $student->id,
                    'batch_id' => $batch->id,
                    'certificate_number' => 'CERT-' . strtoupper(uniqid()),
                    'title' => $titles[$index % count($titles)],
                    'description' => 'Successfully completed the course with excellent performance.',
                    'issued_date' => now()->subDays(rand(1, 30)),
                    'expiry_date' => now()->addYears(2),
                    'status' => 'active',
                ]);
                $count++;
            }
        }

        $this->command->info('✓ Created ' . $count . ' certificates');
    }

    private function createLeaderboards($students, $batches): void
    {
        $rank = 1;

        foreach ($batches as $batch) {
            foreach ($students as $student) {
                // Check if leaderboard entry already exists
                $existing = Leaderboard::where('student_id', $student->id)
                    ->where('batch_id', $batch->id)
                    ->exists();

                if ($existing) {
                    continue;
                }

                Leaderboard::create([
                    'student_id' => $student->id,
                    'batch_id' => $batch->id,
                    'points' => rand(1500, 3500),
                    'rank' => $rank,
                    'assignments_completed' => rand(10, 15),
                    'tests_completed' => rand(5, 8),
                    'average_score' => rand(75, 95),
                    'attendance_percentage' => rand(80, 100),
                ]);

                $rank++;
            }
            $rank = 1;
        }

        $this->command->info('✓ Created leaderboard entries');
    }

    private function createSupportTickets($students): void
    {
        $categories = ['technical', 'academic', 'billing', 'general'];
        $priorities = ['low', 'medium', 'high', 'urgent'];
        $statuses = ['open', 'in_progress', 'resolved', 'closed'];

        $subjects = [
            'Cannot access course materials',
            'Question about assignment deadline',
            'Payment issue',
            'Technical problem with platform',
            'Need clarification on topic',
            'Certificate download issue',
            'Billing inquiry',
            'Account access problem',
        ];

        $descriptions = [
            'I am unable to access the course materials for this batch.',
            'I have a question regarding the assignment deadline.',
            'I am facing issues with my payment.',
            'The platform is not loading properly for me.',
            'I need clarification on a specific topic covered in class.',
            'I cannot download my certificate.',
            'I have a billing-related inquiry.',
            'I am unable to access my account.',
        ];

        foreach ($students as $index => $student) {
            for ($i = 0; $i < rand(2, 4); $i++) {
                $subjectIndex = ($index * 2 + $i) % count($subjects);

                SupportTicket::create([
                    'student_id' => $student->id,
                    'ticket_number' => 'TKT-' . strtoupper(uniqid()),
                    'subject' => $subjects[$subjectIndex],
                    'description' => $descriptions[$subjectIndex],
                    'category' => $categories[rand(0, count($categories) - 1)],
                    'priority' => $priorities[rand(0, count($priorities) - 1)],
                    'status' => $statuses[rand(0, count($statuses) - 1)],
                    'resolved_at' => rand(0, 1) ? now()->subDays(rand(1, 10)) : null,
                ]);
            }
        }

        $this->command->info('✓ Created support tickets for all students');
    }

    private function createReferrals($students): void
    {
        $referralBonuses = [250, 500, 750, 1000];

        foreach ($students as $index => $student) {
            // Create 2-3 referrals per student
            for ($i = 0; $i < rand(2, 3); $i++) {
                $status = ['pending', 'converted', 'expired'][rand(0, 2)];
                // Generate unique referral code
                $referralCode = 'REF-' . strtoupper(uniqid() . '-' . $index . $i);

                Referral::create([
                    'referrer_id' => $student->id,
                    'referred_student_id' => $status === 'converted' ? $students[(($index + $i + 1) % count($students))]['id'] : null,
                    'referral_code' => $referralCode,
                    'referred_email' => 'friend' . $index . $i . '@example.com',
                    'referral_bonus' => $referralBonuses[rand(0, count($referralBonuses) - 1)],
                    'status' => $status,
                    'expiry_date' => now()->addDays(rand(15, 60)),
                ]);
            }
        }

        $this->command->info('✓ Created referrals for all students');
    }

    private function createOffers(): void
    {
        $offers = [
            [
                'title' => '20% Discount on All Courses',
                'description' => 'Get 20% off on any course enrollment this month',
                'type' => 'discount',
                'value' => 20,
                'code' => 'SAVE20',
                'max_uses' => 100,
            ],
            [
                'title' => '₹500 Cashback',
                'description' => 'Cashback on your next purchase',
                'type' => 'cashback',
                'value' => 500,
                'code' => 'CASH500',
                'max_uses' => 50,
            ],
            [
                'title' => 'Free Course Access',
                'description' => 'Get free access to any one course',
                'type' => 'free_course',
                'value' => 1,
                'code' => 'FREECOURSE',
                'max_uses' => 25,
            ],
            [
                'title' => '500 Bonus Points',
                'description' => 'Earn 500 bonus points on your account',
                'type' => 'bonus_points',
                'value' => 500,
                'code' => 'BONUS500',
                'max_uses' => 75,
            ],
            [
                'title' => '30% Discount - Limited Time',
                'description' => 'Special offer: 30% off for new students',
                'type' => 'discount',
                'value' => 30,
                'code' => 'WELCOME30',
                'max_uses' => 200,
            ],
            [
                'title' => '₹1000 Cashback',
                'description' => 'Extra cashback for referrals',
                'type' => 'cashback',
                'value' => 1000,
                'code' => 'REFER1000',
                'max_uses' => 30,
            ],
        ];

        $count = 0;
        foreach ($offers as $offer) {
            // Check if offer already exists
            $existing = Offer::where('code', $offer['code'])->exists();
            if ($existing) {
                continue;
            }

            Offer::create([
                'title' => $offer['title'],
                'description' => $offer['description'],
                'type' => $offer['type'],
                'value' => $offer['value'],
                'code' => $offer['code'],
                'max_uses' => $offer['max_uses'],
                'current_uses' => rand(0, $offer['max_uses'] / 2),
                'start_date' => now()->subDays(rand(1, 10)),
                'end_date' => now()->addDays(rand(15, 60)),
                'status' => 'active',
            ]);
            $count++;
        }

        $this->command->info('✓ Created ' . $count . ' offers');
    }
}
