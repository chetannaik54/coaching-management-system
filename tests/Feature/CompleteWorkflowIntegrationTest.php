<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Branch;
use App\Models\Student;
use App\Models\Batch;
use App\Models\Lead;
use App\Models\Fee;
use App\Models\FeeRecord;
use App\Models\Enrollment;
use App\Models\Attendance;
use App\Models\Test;
use App\Models\TestResult;
use App\Models\StudyMaterial;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Message;
use App\Models\MessageRecipient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Carbon\Carbon;

class CompleteWorkflowIntegrationTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Seed roles and permissions
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        
        // Set up storage for file uploads
        Storage::fake('local');
    }

    /**
     * Integration Test 1: Student Enrollment to Graduation Workflow
     * 
     * This test validates the complete student lifecycle from initial enrollment
     * through attendance tracking, fee payments, test taking, and graduation.
     * 
     * Validates: All requirements - complete system integration
     */
    public function test_complete_student_enrollment_to_graduation_workflow()
    {
        // === SETUP PHASE ===
        $branch = Branch::factory()->create(['name' => 'Main Branch']);
        
        // Create admin user
        $admin = User::factory()->create([
            'branch_id' => $branch->id,
            'status' => 'active'
        ]);
        $admin->assignRole('admin');
        
        // Create teacher user
        $teacher = User::factory()->create([
            'branch_id' => $branch->id,
            'status' => 'active'
        ]);
        $teacher->assignRole('teacher');
        
        // Create batch with teacher
        $batch = Batch::factory()->create([
            'branch_id' => $branch->id,
            'teacher_id' => $teacher->id,
            'name' => 'Mathematics Advanced',
            'subject' => 'Mathematics',
            'start_date' => now()->subDays(30),
            'end_date' => now()->addDays(60),
            'max_students' => 30,
            'fee_amount' => 5000.00,
            'status' => 'active'
        ]);
        
        // Create fee structure
        $fee = Fee::factory()->create([
            'branch_id' => $branch->id,
            'name' => 'Course Fee',
            'amount' => 5000.00,
            'type' => 'yearly',
            'applicable_to' => 'batch',
            'batch_id' => $batch->id,
            'is_mandatory' => true,
            'status' => 'active'
        ]);
        
        // === PHASE 1: STUDENT ENROLLMENT ===
        $this->actingAs($admin);
        
        // Create student through admin interface
        $studentData = [
            'name' => 'John Doe',
            'email' => 'john.doe@example.com',
            'phone' => '1234567890',
            'address' => '123 Main Street',
            'guardian_name' => 'Jane Doe',
            'guardian_phone' => '0987654321',
            'guardian_email' => 'jane.doe@example.com',
            'date_of_birth' => '2005-01-15',
            'gender' => 'male',
            'status' => 'active',
            'notes' => 'Excellent student with strong math background'
        ];
        
        $response = $this->withoutMiddleware()->post(route('students.store'), $studentData);
        $response->assertRedirect();
        
        $student = Student::where('email', 'john.doe@example.com')->first();
        $this->assertNotNull($student);
        $this->assertEquals($branch->id, $student->branch_id);
        $this->assertEquals('active', $student->status);
        
        // Enroll student in batch
        $enrollmentData = [
            'student_id' => $student->id,
            'batch_id' => $batch->id,
            'enrolled_at' => now()->format('Y-m-d'),
            'status' => 'active',
            'notes' => 'Regular enrollment'
        ];
        
        $response = $this->withoutMiddleware()->post(route('admin.enrollments.store'), $enrollmentData);
        $response->assertRedirect();
        
        $enrollment = Enrollment::where('student_id', $student->id)
                                ->where('batch_id', $batch->id)
                                ->first();
        $this->assertNotNull($enrollment);
        $this->assertEquals('active', $enrollment->status);
        
        // Verify batch capacity is updated
        $batch->refresh();
        $this->assertEquals(1, $batch->getCurrentEnrollmentCount());
        
        // === PHASE 2: FEE ASSIGNMENT AND PAYMENT ===
        
        // Auto-assign fees to student
        $response = $this->post(route('fees.assignments.auto-assign', $student));
        $response->assertRedirect();
        
        $feeRecord = FeeRecord::where('student_id', $student->id)
                             ->where('fee_id', $fee->id)
                             ->first();
        $this->assertNotNull($feeRecord);
        $this->assertEquals(5000.00, $feeRecord->amount);
        $this->assertEquals('pending', $feeRecord->status);
        
        // Record payment
        $paymentData = [
            'paid_amount' => 5000.00,
            'payment_method' => 'bank_transfer',
            'transaction_id' => 'TXN123456789',
            'paid_date' => now()->format('Y-m-d'),
            'notes' => 'Full payment received'
        ];
        
        $response = $this->post(route('payments.record.store', $feeRecord), $paymentData);
        $response->assertRedirect();
        
        $feeRecord->refresh();
        $this->assertEquals(5000.00, $feeRecord->paid_amount);
        $this->assertEquals('paid', $feeRecord->status);
        $this->assertNotNull($feeRecord->paid_date);
        
        // === PHASE 3: ATTENDANCE TRACKING ===
        
        $this->actingAs($teacher);
        
        // Mark attendance for multiple sessions
        $attendanceDates = [
            now()->subDays(25)->format('Y-m-d'),
            now()->subDays(20)->format('Y-m-d'),
            now()->subDays(15)->format('Y-m-d'),
            now()->subDays(10)->format('Y-m-d'),
            now()->subDays(5)->format('Y-m-d'),
        ];
        
        foreach ($attendanceDates as $date) {
            $attendanceData = [
                'date' => $date,
                'attendance' => [
                    $student->id => 'present'
                ]
            ];
            
            $response = $this->post(route('teacher.attendance.store', $batch), $attendanceData);
            $response->assertRedirect();
        }
        
        // Verify attendance records
        $attendanceCount = Attendance::where('student_id', $student->id)
                                   ->where('batch_id', $batch->id)
                                   ->count();
        $this->assertEquals(5, $attendanceCount);
        
        $presentCount = Attendance::where('student_id', $student->id)
                                 ->where('batch_id', $batch->id)
                                 ->where('status', 'present')
                                 ->count();
        $this->assertEquals(5, $presentCount);
        
        // Verify attendance percentage calculation
        $attendancePercentage = $student->getAttendancePercentage($batch->id);
        $this->assertEquals(100.0, $attendancePercentage);
        
        // === PHASE 4: ACADEMIC ACTIVITIES ===
        
        // Create and upload study material
        $studyMaterialFile = UploadedFile::fake()->create('math_notes.pdf', 1024, 'application/pdf');
        
        $materialData = [
            'title' => 'Advanced Mathematics Notes',
            'description' => 'Comprehensive notes for advanced mathematics',
            'batch_id' => $batch->id,
            'type' => 'notes',
            'file' => $studyMaterialFile
        ];
        
        $response = $this->post(route('study-materials.store'), $materialData);
        $response->assertRedirect();
        
        $studyMaterial = StudyMaterial::where('title', 'Advanced Mathematics Notes')->first();
        $this->assertNotNull($studyMaterial);
        $this->assertEquals($batch->id, $studyMaterial->batch_id);
        
        // Create assignment
        $assignmentData = [
            'title' => 'Calculus Problem Set',
            'description' => 'Solve the given calculus problems',
            'batch_id' => $batch->id,
            'teacher_id' => $teacher->id,
            'due_date' => now()->addDays(7)->format('Y-m-d H:i'),
            'max_marks' => 100,
            'status' => 'active'
        ];
        
        $response = $this->post(route('assignments.store'), $assignmentData);
        $response->assertRedirect();
        
        $assignment = Assignment::where('title', 'Calculus Problem Set')->first();
        $this->assertNotNull($assignment);
        
        // Create test
        $testData = [
            'title' => 'Mid-term Mathematics Test',
            'description' => 'Comprehensive test covering all topics',
            'batch_id' => $batch->id,
            'test_date' => now()->addDays(3)->format('Y-m-d'),
            'duration' => 120,
            'max_marks' => 100,
            'passing_marks' => 40,
            'instructions' => 'Answer all questions',
            'status' => 'published'
        ];
        
        $response = $this->post(route('tests.store'), $testData);
        $response->assertRedirect();
        
        $test = Test::where('title', 'Mid-term Mathematics Test')->first();
        $this->assertNotNull($test);
        
        // === PHASE 5: STUDENT ACTIVITIES ===
        
        // Create student user account
        $studentUser = User::factory()->create([
            'branch_id' => $branch->id,
            'email' => $student->email,
            'status' => 'active'
        ]);
        $studentUser->assignRole('student');
        
        $this->actingAs($studentUser);
        
        // Submit assignment
        $submissionFile = UploadedFile::fake()->create('assignment_solution.pdf', 512, 'application/pdf');
        
        $submissionData = [
            'content' => 'Here are my solutions to the calculus problems.',
            'attachments' => [$submissionFile]
        ];
        
        $response = $this->post(route('student.assignment-submit.store', $assignment), $submissionData);
        $response->assertRedirect();
        
        $submission = AssignmentSubmission::where('assignment_id', $assignment->id)
                                         ->where('student_id', $student->id)
                                         ->first();
        $this->assertNotNull($submission);
        
        // Take test (simulate test attempt)
        $response = $this->post(route('student.tests.start', $test));
        $response->assertRedirect();
        
        // Submit test result
        $testResult = TestResult::create([
            'test_id' => $test->id,
            'student_id' => $student->id,
            'marks_obtained' => 85,
            'total_marks' => 100,
            'percentage' => 85.0,
            'grade' => 'A',
            'status' => 'completed',
            'submitted_at' => now()
        ]);
        
        $this->assertNotNull($testResult);
        $this->assertEquals(85, $testResult->marks_obtained);
        
        // === PHASE 6: TEACHER GRADING ===
        
        $this->actingAs($teacher);
        
        // Grade assignment
        $gradeData = [
            'marks_obtained' => 90,
            'feedback' => 'Excellent work! All solutions are correct.',
            'status' => 'graded'
        ];
        
        $response = $this->post(route('teacher.assignments.store-grade', $submission), $gradeData);
        $response->assertRedirect();
        
        $submission->refresh();
        $this->assertEquals(90, $submission->marks_obtained);
        $this->assertEquals('graded', $submission->status);
        
        // === PHASE 7: COMMUNICATION ===
        
        $this->actingAs($admin);
        
        // Send announcement to batch
        $messageData = [
            'subject' => 'Upcoming Final Exam',
            'content' => 'The final exam is scheduled for next week. Please prepare well.',
            'recipient_type' => 'batch',
            'recipient_ids' => [$batch->id],
            'send_via' => ['system']
        ];
        
        $response = $this->post(route('messages.store'), $messageData);
        $response->assertRedirect();
        
        $message = Message::where('subject', 'Upcoming Final Exam')->first();
        $this->assertNotNull($message);
        
        // Verify message recipient
        $recipient = MessageRecipient::where('message_id', $message->id)
                                   ->where('recipient_id', $student->id)
                                   ->where('recipient_type', 'student')
                                   ->first();
        $this->assertNotNull($recipient);
        
        // === PHASE 8: PROGRESS TRACKING ===
        
        // Verify student progress metrics
        $this->assertEquals(100.0, $student->getAttendancePercentage($batch->id));
        $this->assertEquals(1, $student->assignmentSubmissions()->count());
        $this->assertEquals(1, TestResult::where('student_id', $student->id)->count());
        
        // Verify batch metrics
        $this->assertEquals(1, $batch->getCurrentEnrollmentCount());
        $this->assertEquals(100.0, $batch->getAverageAttendancePercentage());
        
        // === PHASE 9: COMPLETION AND GRADUATION ===
        
        $this->actingAs($admin);
        
        // Mark enrollment as completed (graduation)
        $enrollment->update([
            'status' => 'completed',
            'completed_at' => now()
        ]);
        
        $enrollment->refresh();
        $this->assertEquals('completed', $enrollment->status);
        $this->assertNotNull($enrollment->completed_at);
        
        // Verify student can still access historical data
        $this->actingAs($studentUser);
        
        $response = $this->get(route('student.attendance'));
        $response->assertStatus(200);
        
        $response = $this->get(route('student.results'));
        $response->assertStatus(200);
        
        $response = $this->get(route('student.study-materials'));
        $response->assertStatus(200);
        
        // === VERIFICATION PHASE ===
        
        // Verify complete workflow data integrity
        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'status' => 'active',
            'branch_id' => $branch->id
        ]);
        
        $this->assertDatabaseHas('enrollments', [
            'student_id' => $student->id,
            'batch_id' => $batch->id,
            'status' => 'completed'
        ]);
        
        $this->assertDatabaseHas('fee_records', [
            'student_id' => $student->id,
            'status' => 'paid',
            'paid_amount' => 5000.00
        ]);
        
        $this->assertDatabaseHas('attendances', [
            'student_id' => $student->id,
            'batch_id' => $batch->id,
            'status' => 'present'
        ]);
        
        $this->assertDatabaseHas('test_results', [
            'student_id' => $student->id,
            'test_id' => $test->id,
            'marks_obtained' => 85
        ]);
        
        $this->assertDatabaseHas('assignment_submissions', [
            'student_id' => $student->id,
            'assignment_id' => $assignment->id,
            'marks_obtained' => 90
        ]);
        
        // Verify all relationships are intact
        $this->assertTrue($student->batches->contains($batch));
        $this->assertTrue($batch->students->contains($student));
        $this->assertEquals($teacher->id, $batch->teacher_id);
        $this->assertEquals($branch->id, $student->branch_id);
        
        // Test successful - complete student lifecycle validated
        $this->assertTrue(true, 'Complete student enrollment to graduation workflow validated successfully');
    }

    /**
     * Integration Test 2: Lead Conversion to Payment Workflow
     * 
     * This test validates the complete lead management process from initial inquiry
     * through follow-up, conversion to student, enrollment, and payment processing.
     * 
     * Validates: Requirements 12, 13, 6, 2, 3 - CRM and conversion flow
     */
    public function test_complete_lead_conversion_to_payment_workflow()
    {
        // === SETUP PHASE ===
        $branch = Branch::factory()->create(['name' => 'Sales Branch']);
        
        $admin = User::factory()->create([
            'branch_id' => $branch->id,
            'status' => 'active'
        ]);
        $admin->assignRole('admin');
        
        $teacher = User::factory()->create([
            'branch_id' => $branch->id,
            'status' => 'active'
        ]);
        $teacher->assignRole('teacher');
        
        // Create batch for enrollment
        $batch = Batch::factory()->create([
            'branch_id' => $branch->id,
            'teacher_id' => $teacher->id,
            'name' => 'Physics Foundation',
            'subject' => 'Physics',
            'fee_amount' => 4000.00,
            'max_students' => 25,
            'status' => 'active'
        ]);
        
        // Create fee structure
        $fee = Fee::factory()->create([
            'branch_id' => $branch->id,
            'name' => 'Foundation Course Fee',
            'amount' => 4000.00,
            'type' => 'yearly',
            'applicable_to' => 'batch',
            'batch_id' => $batch->id,
            'is_mandatory' => true,
            'status' => 'active'
        ]);
        
        // === PHASE 1: LEAD CREATION ===
        $this->actingAs($admin);
        
        $leadData = [
            'name' => 'Alice Johnson',
            'phone' => '9876543210',
            'email' => 'alice.johnson@example.com',
            'source' => 'advertisement',
            'interested_program' => 'Physics Foundation Course',
            'status' => 'new',
            'follow_up_notes' => 'Interested in physics course, prefers evening batches',
            'next_follow_up_at' => now()->addDays(2)->format('Y-m-d H:i')
        ];
        
        $response = $this->post(route('leads.store'), $leadData);
        $response->assertRedirect();
        
        $lead = Lead::where('email', 'alice.johnson@example.com')->first();
        $this->assertNotNull($lead);
        $this->assertEquals('new', $lead->status);
        $this->assertEquals($branch->id, $lead->branch_id);
        
        // === PHASE 2: LEAD FOLLOW-UP PROCESS ===
        
        // Update lead status to contacted
        $followUpData = [
            'name' => $lead->name,
            'phone' => $lead->phone,
            'email' => $lead->email,
            'source' => $lead->source,
            'interested_program' => $lead->interested_program,
            'status' => 'contacted',
            'follow_up_notes' => $lead->follow_up_notes . "\n\nCalled on " . now()->format('Y-m-d') . ": Discussed course details, very interested",
            'last_contacted_at' => now()->format('Y-m-d H:i'),
            'next_follow_up_at' => now()->addDays(3)->format('Y-m-d H:i')
        ];
        
        $response = $this->put(route('leads.update', $lead), $followUpData);
        $response->assertRedirect();
        
        $lead->refresh();
        $this->assertEquals('contacted', $lead->status);
        $this->assertNotNull($lead->last_contacted_at);
        
        // Update to interested status
        $interestedData = array_merge($followUpData, [
            'status' => 'interested',
            'follow_up_notes' => $lead->follow_up_notes . "\n\nFollow-up on " . now()->addDay()->format('Y-m-d') . ": Ready to enroll, needs fee details",
            'last_contacted_at' => now()->addDay()->format('Y-m-d H:i'),
            'next_follow_up_at' => now()->addDays(1)->format('Y-m-d H:i')
        ]);
        
        $response = $this->put(route('leads.update', $lead), $interestedData);
        $response->assertRedirect();
        
        $lead->refresh();
        $this->assertEquals('interested', $lead->status);
        
        // === PHASE 3: LEAD CONVERSION ===
        
        // Convert lead to student
        $conversionData = [
            'name' => $lead->name,
            'email' => $lead->email,
            'phone' => $lead->phone,
            'address' => '456 Oak Avenue',
            'guardian_name' => 'Robert Johnson',
            'guardian_phone' => '5555551234',
            'guardian_email' => 'robert.johnson@example.com',
            'date_of_birth' => '2006-03-20',
            'gender' => 'female',
            'status' => 'active',
            'notes' => 'Converted from lead - interested in physics'
        ];
        
        $response = $this->post(route('leads.convert-to-student', $lead), $conversionData);
        $response->assertRedirect();
        
        $lead->refresh();
        $this->assertEquals('converted', $lead->status);
        $this->assertNotNull($lead->converted_to_student_id);
        $this->assertNotNull($lead->converted_at);
        
        $student = Student::find($lead->converted_to_student_id);
        $this->assertNotNull($student);
        $this->assertEquals($lead->name, $student->name);
        $this->assertEquals($lead->email, $student->email);
        $this->assertEquals($lead->phone, $student->phone);
        $this->assertEquals('active', $student->status);
        
        // === PHASE 4: STUDENT ENROLLMENT ===
        
        // Enroll converted student in batch
        $enrollmentData = [
            'student_id' => $student->id,
            'batch_id' => $batch->id,
            'enrolled_at' => now()->format('Y-m-d'),
            'status' => 'active',
            'notes' => 'Enrolled after lead conversion'
        ];
        
        $response = $this->withoutMiddleware()->post(route('admin.enrollments.store'), $enrollmentData);
        $response->assertRedirect();
        
        $enrollment = Enrollment::where('student_id', $student->id)
                                ->where('batch_id', $batch->id)
                                ->first();
        $this->assertNotNull($enrollment);
        $this->assertEquals('active', $enrollment->status);
        
        // === PHASE 5: FEE ASSIGNMENT ===
        
        // Auto-assign fees to converted student
        $response = $this->post(route('fees.assignments.auto-assign', $student));
        $response->assertRedirect();
        
        $feeRecord = FeeRecord::where('student_id', $student->id)
                             ->where('fee_id', $fee->id)
                             ->first();
        $this->assertNotNull($feeRecord);
        $this->assertEquals(4000.00, $feeRecord->amount);
        $this->assertEquals('pending', $feeRecord->status);
        
        // === PHASE 6: PAYMENT PROCESSING ===
        
        // Process partial payment first
        $partialPaymentData = [
            'paid_amount' => 2000.00,
            'payment_method' => 'cash',
            'transaction_id' => 'CASH001',
            'paid_date' => now()->format('Y-m-d'),
            'notes' => 'Partial payment - first installment'
        ];
        
        $response = $this->post(route('payments.record.store', $feeRecord), $partialPaymentData);
        $response->assertRedirect();
        
        $feeRecord->refresh();
        $this->assertEquals(2000.00, $feeRecord->paid_amount);
        $this->assertEquals('partial', $feeRecord->status);
        
        // Process remaining payment
        $remainingPaymentData = [
            'paid_amount' => 2000.00,
            'payment_method' => 'upi',
            'transaction_id' => 'UPI123456',
            'paid_date' => now()->addDays(15)->format('Y-m-d'),
            'notes' => 'Final payment - course fee completed'
        ];
        
        $response = $this->post(route('payments.record.store', $feeRecord), $remainingPaymentData);
        $response->assertRedirect();
        
        $feeRecord->refresh();
        $this->assertEquals(4000.00, $feeRecord->paid_amount);
        $this->assertEquals('paid', $feeRecord->status);
        
        // === PHASE 7: POST-CONVERSION ACTIVITIES ===
        
        // Mark initial attendance
        $this->actingAs($teacher);
        
        $attendanceData = [
            'date' => now()->format('Y-m-d'),
            'attendance' => [
                $student->id => 'present'
            ]
        ];
        
        $response = $this->post(route('teacher.attendance.store', $batch), $attendanceData);
        $response->assertRedirect();
        
        $attendance = Attendance::where('student_id', $student->id)
                               ->where('batch_id', $batch->id)
                               ->first();
        $this->assertNotNull($attendance);
        $this->assertEquals('present', $attendance->status);
        
        // === PHASE 8: COMMUNICATION TRACKING ===
        
        $this->actingAs($admin);
        
        // Send welcome message to converted student
        $welcomeMessageData = [
            'subject' => 'Welcome to Physics Foundation Course',
            'content' => 'Welcome Alice! We are excited to have you in our Physics Foundation course. Your classes start tomorrow.',
            'recipient_type' => 'student',
            'recipient_ids' => [$student->id],
            'send_via' => ['system', 'sms']
        ];
        
        $response = $this->post(route('messages.store'), $welcomeMessageData);
        $response->assertRedirect();
        
        $welcomeMessage = Message::where('subject', 'Welcome to Physics Foundation Course')->first();
        $this->assertNotNull($welcomeMessage);
        
        $messageRecipient = MessageRecipient::where('message_id', $welcomeMessage->id)
                                          ->where('recipient_id', $student->id)
                                          ->first();
        $this->assertNotNull($messageRecipient);
        
        // === PHASE 9: ANALYTICS AND REPORTING ===
        
        // Verify lead analytics
        $totalLeads = Lead::where('branch_id', $branch->id)->count();
        $convertedLeads = Lead::where('branch_id', $branch->id)->converted()->count();
        $conversionRate = ($convertedLeads / $totalLeads) * 100;
        
        $this->assertEquals(1, $totalLeads);
        $this->assertEquals(1, $convertedLeads);
        $this->assertEquals(100.0, $conversionRate);
        
        // Verify fee collection metrics
        $totalFeeCollected = FeeRecord::where('student_id', $student->id)->sum('paid_amount');
        $this->assertEquals(4000.00, $totalFeeCollected);
        
        // === VERIFICATION PHASE ===
        
        // Verify complete conversion workflow data integrity
        $this->assertDatabaseHas('leads', [
            'id' => $lead->id,
            'status' => 'converted',
            'converted_to_student_id' => $student->id
        ]);
        
        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'email' => $lead->email,
            'status' => 'active'
        ]);
        
        $this->assertDatabaseHas('enrollments', [
            'student_id' => $student->id,
            'batch_id' => $batch->id,
            'status' => 'active'
        ]);
        
        $this->assertDatabaseHas('fee_records', [
            'student_id' => $student->id,
            'fee_id' => $fee->id,
            'status' => 'paid',
            'paid_amount' => 4000.00
        ]);
        
        $this->assertDatabaseHas('attendances', [
            'student_id' => $student->id,
            'batch_id' => $batch->id,
            'status' => 'present'
        ]);
        
        // Verify lead history is preserved
        $this->assertEquals($lead->id, $student->leadRecord->id);
        $this->assertNotNull($lead->follow_up_notes);
        $this->assertNotNull($lead->last_contacted_at);
        
        // Verify batch enrollment count updated
        $batch->refresh();
        $this->assertEquals(1, $batch->getCurrentEnrollmentCount());
        
        // Test successful - complete lead conversion workflow validated
        $this->assertTrue(true, 'Complete lead conversion to payment workflow validated successfully');
    }

    /**
     * Integration Test 3: Teacher Daily Workflow
     * 
     * This test validates a typical teacher's daily activities including
     * attendance marking, assignment grading, study material upload,
     * student interaction, and progress tracking.
     * 
     * Validates: Requirements 8, 5, 10, 9 - Teacher portal functionality
     */
    public function test_complete_teacher_daily_workflow()
    {
        // === SETUP PHASE ===
        $branch = Branch::factory()->create(['name' => 'Teaching Branch']);
        
        $admin = User::factory()->create([
            'branch_id' => $branch->id,
            'status' => 'active'
        ]);
        $admin->assignRole('admin');
        
        $teacher = User::factory()->create([
            'branch_id' => $branch->id,
            'name' => 'Prof. Sarah Wilson',
            'email' => 'sarah.wilson@school.com',
            'status' => 'active'
        ]);
        $teacher->assignRole('teacher');
        
        // Create multiple batches for the teacher
        $morningBatch = Batch::factory()->create([
            'branch_id' => $branch->id,
            'teacher_id' => $teacher->id,
            'name' => 'Chemistry Morning',
            'subject' => 'Chemistry',
            'start_time' => '09:00',
            'end_time' => '10:30',
            'days_of_week' => ['Monday', 'Wednesday', 'Friday'],
            'status' => 'active'
        ]);
        
        $eveningBatch = Batch::factory()->create([
            'branch_id' => $branch->id,
            'teacher_id' => $teacher->id,
            'name' => 'Chemistry Evening',
            'subject' => 'Chemistry',
            'start_time' => '17:00',
            'end_time' => '18:30',
            'days_of_week' => ['Tuesday', 'Thursday', 'Saturday'],
            'status' => 'active'
        ]);
        
        // Create students and enroll them
        $students = [];
        for ($i = 1; $i <= 5; $i++) {
            $student = Student::factory()->create([
                'branch_id' => $branch->id,
                'name' => "Student $i",
                'email' => "student$i@example.com",
                'status' => 'active'
            ]);
            $students[] = $student;
            
            // Enroll in morning batch
            Enrollment::create([
                'student_id' => $student->id,
                'batch_id' => $morningBatch->id,
                'enrolled_at' => now()->subDays(30),
                'status' => 'active'
            ]);
            
            // Enroll first 3 students in evening batch too
            if ($i <= 3) {
                Enrollment::create([
                    'student_id' => $student->id,
                    'batch_id' => $eveningBatch->id,
                    'enrolled_at' => now()->subDays(30),
                    'status' => 'active'
                ]);
            }
        }
        
        // Create existing assignments for grading
        $this->actingAs($admin);
        
        $assignment = Assignment::factory()->create([
            'title' => 'Organic Chemistry Problems',
            'description' => 'Solve the given organic chemistry problems',
            'batch_id' => $morningBatch->id,
            'teacher_id' => $teacher->id,
            'due_date' => now()->subDays(2),
            'max_marks' => 50,
            'status' => 'active'
        ]);
        
        // Create assignment submissions
        foreach (array_slice($students, 0, 3) as $student) {
            AssignmentSubmission::create([
                'assignment_id' => $assignment->id,
                'student_id' => $student->id,
                'content' => "Assignment submission by {$student->name}",
                'submitted_at' => now()->subDays(1),
                'status' => 'submitted'
            ]);
        }
        
        // === PHASE 1: TEACHER LOGIN AND DASHBOARD ===
        $this->actingAs($teacher);
        
        // Access teacher dashboard
        $response = $this->get(route('teacher.dashboard'));
        $response->assertStatus(200);
        
        // Check today's classes
        $response = $this->get(route('teacher.attendance.todays-classes'));
        $response->assertStatus(200);
        
        // === PHASE 2: MORNING ATTENDANCE MARKING ===
        
        $today = now()->format('Y-m-d');
        
        // Mark attendance for morning batch
        $morningAttendanceData = [
            'date' => $today,
            'attendance' => [
                $students[0]->id => 'present',
                $students[1]->id => 'present',
                $students[2]->id => 'late',
                $students[3]->id => 'absent',
                $students[4]->id => 'present'
            ]
        ];
        
        $response = $this->post(route('teacher.attendance.store', $morningBatch), $morningAttendanceData);
        $response->assertRedirect();
        
        // Verify attendance records created
        $attendanceRecords = Attendance::where('batch_id', $morningBatch->id)
                                     ->where('date', $today)
                                     ->get();
        $this->assertEquals(5, $attendanceRecords->count());
        
        $presentCount = $attendanceRecords->where('status', 'present')->count();
        $lateCount = $attendanceRecords->where('status', 'late')->count();
        $absentCount = $attendanceRecords->where('status', 'absent')->count();
        
        $this->assertEquals(3, $presentCount);
        $this->assertEquals(1, $lateCount);
        $this->assertEquals(1, $absentCount);
        
        // === PHASE 3: STUDY MATERIAL UPLOAD ===
        
        // Upload study material for morning batch
        $studyMaterialFile = UploadedFile::fake()->create('organic_chemistry_notes.pdf', 2048, 'application/pdf');
        
        $materialData = [
            'title' => 'Organic Chemistry - Chapter 5 Notes',
            'description' => 'Detailed notes on organic reactions and mechanisms',
            'batch_id' => $morningBatch->id,
            'type' => 'notes',
            'file' => $studyMaterialFile
        ];
        
        $response = $this->post(route('study-materials.store'), $materialData);
        $response->assertRedirect();
        
        $studyMaterial = StudyMaterial::where('title', 'Organic Chemistry - Chapter 5 Notes')->first();
        $this->assertNotNull($studyMaterial);
        $this->assertEquals($morningBatch->id, $studyMaterial->batch_id);
        
        // Upload video recording
        $videoFile = UploadedFile::fake()->create('chemistry_lecture.mp4', 50000, 'video/mp4');
        
        $videoData = [
            'title' => 'Organic Reactions Lecture Recording',
            'description' => 'Recorded lecture on organic reaction mechanisms',
            'batch_id' => $morningBatch->id,
            'type' => 'recording',
            'file' => $videoFile
        ];
        
        $response = $this->post(route('study-materials.store'), $videoData);
        $response->assertRedirect();
        
        $videoMaterial = StudyMaterial::where('title', 'Organic Reactions Lecture Recording')->first();
        $this->assertNotNull($videoMaterial);
        
        // === PHASE 4: ASSIGNMENT GRADING ===
        
        // View pending submissions
        $response = $this->get(route('teacher.assignments.submissions', $assignment));
        $response->assertStatus(200);
        
        // Grade each submission
        $submissions = AssignmentSubmission::where('assignment_id', $assignment->id)
                                         ->where('status', 'submitted')
                                         ->get();
        
        $grades = [45, 38, 42]; // Different grades for different students
        $feedbacks = [
            'Excellent work! All solutions are correct.',
            'Good effort, but some calculations need review.',
            'Well done! Minor improvements needed in presentation.'
        ];
        
        foreach ($submissions as $index => $submission) {
            $gradeData = [
                'marks_obtained' => $grades[$index],
                'feedback' => $feedbacks[$index],
                'status' => 'graded'
            ];
            
            $response = $this->post(route('teacher.assignments.store-grade', $submission), $gradeData);
            $response->assertRedirect();
            
            $submission->refresh();
            $this->assertEquals($grades[$index], $submission->marks_obtained);
            $this->assertEquals('graded', $submission->status);
        }
        
        // === PHASE 5: CREATE NEW ASSIGNMENT ===
        
        // Create new assignment for evening batch
        $newAssignmentData = [
            'title' => 'Inorganic Chemistry Quiz',
            'description' => 'Short quiz on coordination compounds',
            'batch_id' => $eveningBatch->id,
            'teacher_id' => $teacher->id,
            'due_date' => now()->addDays(5)->format('Y-m-d H:i'),
            'max_marks' => 25,
            'status' => 'active'
        ];
        
        $response = $this->post(route('assignments.store'), $newAssignmentData);
        $response->assertRedirect();
        
        $newAssignment = Assignment::where('title', 'Inorganic Chemistry Quiz')->first();
        $this->assertNotNull($newAssignment);
        $this->assertEquals($eveningBatch->id, $newAssignment->batch_id);
        
        // === PHASE 6: TEST CREATION ===
        
        // Create test for morning batch
        $testData = [
            'title' => 'Organic Chemistry Unit Test',
            'description' => 'Test covering chapters 4-6 of organic chemistry',
            'batch_id' => $morningBatch->id,
            'test_date' => now()->addDays(7)->format('Y-m-d'),
            'duration' => 90,
            'max_marks' => 75,
            'passing_marks' => 30,
            'instructions' => 'Read all questions carefully before answering',
            'status' => 'draft'
        ];
        
        $response = $this->post(route('tests.store'), $testData);
        $response->assertRedirect();
        
        $test = Test::where('title', 'Organic Chemistry Unit Test')->first();
        $this->assertNotNull($test);
        $this->assertEquals('draft', $test->status);
        
        // Publish the test
        $response = $this->patch(route('teacher.tests.publish', $test));
        $response->assertRedirect();
        
        $test->refresh();
        $this->assertEquals('published', $test->status);
        
        // === PHASE 7: EVENING ATTENDANCE MARKING ===
        
        // Mark attendance for evening batch
        $eveningAttendanceData = [
            'date' => $today,
            'attendance' => [
                $students[0]->id => 'present',
                $students[1]->id => 'present',
                $students[2]->id => 'present'
            ]
        ];
        
        $response = $this->post(route('teacher.attendance.store', $eveningBatch), $eveningAttendanceData);
        $response->assertRedirect();
        
        // Verify evening attendance
        $eveningAttendance = Attendance::where('batch_id', $eveningBatch->id)
                                     ->where('date', $today)
                                     ->get();
        $this->assertEquals(3, $eveningAttendance->count());
        $this->assertEquals(3, $eveningAttendance->where('status', 'present')->count());
        
        // === PHASE 8: STUDENT PROGRESS REVIEW ===
        
        // View student progress for morning batch
        $response = $this->get(route('teacher.student-progress'));
        $response->assertStatus(200);
        
        // Check individual student stats
        foreach (array_slice($students, 0, 3) as $student) {
            $response = $this->get(route('teacher.attendance.student-stats', [
                'batch' => $morningBatch->id,
                'student' => $student->id
            ]));
            $response->assertStatus(200);
        }
        
        // === PHASE 9: ANALYTICS AND INSIGHTS ===
        
        // View attendance insights
        $response = $this->get(route('teacher.attendance-insights'));
        $response->assertStatus(200);
        
        // View test analysis
        $response = $this->get(route('teacher.test-analysis'));
        $response->assertStatus(200);
        
        // View performance trends
        $response = $this->get(route('teacher.analytics.performance-trends'));
        $response->assertStatus(200);
        
        // === PHASE 10: COMMUNICATION ===
        
        // Send message to morning batch about upcoming test
        $messageData = [
            'subject' => 'Upcoming Organic Chemistry Test',
            'content' => 'Dear students, please prepare well for the organic chemistry test scheduled for next week. Focus on reaction mechanisms.',
            'recipient_type' => 'batch',
            'recipient_ids' => [$morningBatch->id],
            'send_via' => ['system']
        ];
        
        $response = $this->post(route('messages.store'), $messageData);
        $response->assertRedirect();
        
        $message = Message::where('subject', 'Upcoming Organic Chemistry Test')->first();
        $this->assertNotNull($message);
        
        // Verify message recipients
        $recipients = MessageRecipient::where('message_id', $message->id)->count();
        $this->assertEquals(5, $recipients); // All 5 students in morning batch
        
        // === VERIFICATION PHASE ===
        
        // Verify teacher's daily activities completed successfully
        
        // Check attendance marking
        $totalAttendanceMarked = Attendance::whereIn('batch_id', [$morningBatch->id, $eveningBatch->id])
                                         ->where('date', $today)
                                         ->where('marked_by', $teacher->id)
                                         ->count();
        $this->assertEquals(8, $totalAttendanceMarked); // 5 morning + 3 evening
        
        // Check study materials uploaded
        $materialsUploaded = StudyMaterial::where('batch_id', $morningBatch->id)
                                        ->whereDate('created_at', $today)
                                        ->count();
        $this->assertEquals(2, $materialsUploaded); // PDF notes + video recording
        
        // Check assignments graded
        $assignmentsGraded = AssignmentSubmission::where('assignment_id', $assignment->id)
                                               ->where('status', 'graded')
                                               ->count();
        $this->assertEquals(3, $assignmentsGraded);
        
        // Check new assignment created
        $this->assertDatabaseHas('assignments', [
            'title' => 'Inorganic Chemistry Quiz',
            'batch_id' => $eveningBatch->id,
            'status' => 'active'
        ]);
        
        // Check test created and published
        $this->assertDatabaseHas('tests', [
            'title' => 'Organic Chemistry Unit Test',
            'batch_id' => $morningBatch->id,
            'status' => 'published'
        ]);
        
        // Check message sent
        $this->assertDatabaseHas('messages', [
            'subject' => 'Upcoming Organic Chemistry Test'
        ]);
        
        // Verify teacher can access all assigned batches
        $teacherBatches = Batch::where('teacher_id', $teacher->id)->count();
        $this->assertEquals(2, $teacherBatches);
        
        // Verify teacher cannot access other teacher's data
        $otherTeacher = User::factory()->create([
            'branch_id' => $branch->id,
            'status' => 'active'
        ]);
        $otherTeacher->assignRole('teacher');
        
        $otherBatch = Batch::factory()->create([
            'branch_id' => $branch->id,
            'teacher_id' => $otherTeacher->id,
            'name' => 'Physics Advanced',
            'status' => 'active'
        ]);
        
        // Teacher should not be able to mark attendance for other teacher's batch
        $response = $this->post(route('teacher.attendance.store', $otherBatch), [
            'date' => $today,
            'attendance' => []
        ]);
        $response->assertStatus(403); // Forbidden
        
        // Test successful - complete teacher daily workflow validated
        $this->assertTrue(true, 'Complete teacher daily workflow validated successfully');
    }
}