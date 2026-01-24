<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\User;
use App\Services\MessageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Spatie\Permission\Models\Role;

class MessageHistoryTrackingTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $branch;
    protected $admin;
    protected $student;
    protected $messageService;

    protected function setUp(): void
    {
        parent::setUp();

        // Create branch
        $this->branch = Branch::factory()->create();

        // Create roles
        Role::create(['name' => 'admin']);
        Role::create(['name' => 'student']);

        // Create users
        $this->admin = User::factory()->create([
            'branch_id' => $this->branch->id,
        ]);
        $this->admin->assignRole('admin');

        $this->student = User::factory()->create([
            'branch_id' => $this->branch->id,
        ]);
        $this->student->assignRole('student');

        $this->messageService = new MessageService();
    }

    public function test_it_can_display_message_history_for_user()
    {
        // Create a message sent to the student
        $message = Message::factory()->create([
            'branch_id' => $this->branch->id,
            'sender_id' => $this->admin->id,
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        MessageRecipient::factory()->create([
            'message_id' => $message->id,
            'user_id' => $this->student->id,
            'delivery_status' => 'delivered',
            'delivered_at' => now(),
        ]);

        $this->actingAs($this->student)
            ->get('/messages-history')
            ->assertStatus(200)
            ->assertSee($message->subject)
            ->assertSee('Total Messages')
            ->assertSee('Unread')
            ->assertSee('Read');
    }

    public function test_it_can_mark_message_as_read()
    {
        $message = Message::factory()->create([
            'branch_id' => $this->branch->id,
            'sender_id' => $this->admin->id,
            'status' => 'sent',
        ]);

        $recipient = MessageRecipient::factory()->create([
            'message_id' => $message->id,
            'user_id' => $this->student->id,
            'delivery_status' => 'delivered',
            'read_at' => null,
        ]);

        $this->actingAs($this->student)
            ->post("/messages/{$message->id}/mark-read")
            ->assertJson(['success' => true]);

        $recipient->refresh();
        $this->assertNotNull($recipient->read_at);
        $this->assertEquals('read', $recipient->delivery_status);
    }

    public function test_it_can_display_message_tracking_details()
    {
        $message = Message::factory()->create([
            'branch_id' => $this->branch->id,
            'sender_id' => $this->admin->id,
            'status' => 'sent',
            'sent_at' => now(),
            'total_recipients' => 2,
            'delivered_count' => 1,
            'failed_count' => 1,
        ]);

        // Create recipients with different statuses
        MessageRecipient::factory()->create([
            'message_id' => $message->id,
            'user_id' => $this->student->id,
            'delivery_status' => 'delivered',
            'delivered_at' => now(),
        ]);

        $failedUser = User::factory()->create(['branch_id' => $this->branch->id]);
        MessageRecipient::factory()->create([
            'message_id' => $message->id,
            'user_id' => $failedUser->id,
            'delivery_status' => 'failed',
            'error_message' => 'Invalid phone number',
        ]);

        $this->actingAs($this->admin)
            ->get("/messages/{$message->id}/tracking")
            ->assertStatus(200)
            ->assertSee('Message Tracking')
            ->assertSee('Delivery Timeline')
            ->assertSee('Recipient Details')
            ->assertSee($message->subject);
    }

    public function test_it_calculates_correct_message_statistics()
    {
        // Create messages with different read statuses
        $readMessage = Message::factory()->create([
            'branch_id' => $this->branch->id,
            'sender_id' => $this->admin->id,
            'status' => 'sent',
        ]);

        $unreadMessage = Message::factory()->create([
            'branch_id' => $this->branch->id,
            'sender_id' => $this->admin->id,
            'status' => 'sent',
        ]);

        MessageRecipient::factory()->create([
            'message_id' => $readMessage->id,
            'user_id' => $this->student->id,
            'read_at' => now(),
        ]);

        MessageRecipient::factory()->create([
            'message_id' => $unreadMessage->id,
            'user_id' => $this->student->id,
            'read_at' => null,
        ]);

        $stats = $this->messageService->getUserMessageStatistics($this->student->id);

        $this->assertEquals(2, $stats['total_received']);
        $this->assertEquals(1, $stats['unread_count']);
        $this->assertEquals(1, $stats['read_count']);
    }

    public function test_it_can_get_delivery_tracking_data()
    {
        $message = Message::factory()->create([
            'branch_id' => $this->branch->id,
            'sender_id' => $this->admin->id,
            'status' => 'sent',
            'sent_at' => now(),
            'total_recipients' => 2,
            'delivered_count' => 1,
            'failed_count' => 1,
        ]);

        MessageRecipient::factory()->create([
            'message_id' => $message->id,
            'user_id' => $this->student->id,
            'delivery_status' => 'delivered',
            'delivered_at' => now(),
        ]);

        $failedUser = User::factory()->create(['branch_id' => $this->branch->id]);
        MessageRecipient::factory()->create([
            'message_id' => $message->id,
            'user_id' => $failedUser->id,
            'delivery_status' => 'failed',
        ]);

        $tracking = $this->messageService->getDeliveryTracking($message);

        $this->assertEquals(2, $tracking['total_recipients']);
        $this->assertEquals(1, $tracking['delivery_breakdown']['delivered']);
        $this->assertEquals(1, $tracking['delivery_breakdown']['failed']);
        $this->assertArrayHasKey('delivery_timeline', $tracking);
        $this->assertArrayHasKey('failed_recipients', $tracking);
    }

    public function test_it_can_get_unread_message_count()
    {
        // Create messages
        $readMessage = Message::factory()->create([
            'branch_id' => $this->branch->id,
            'sender_id' => $this->admin->id,
            'status' => 'sent',
        ]);

        $unreadMessage = Message::factory()->create([
            'branch_id' => $this->branch->id,
            'sender_id' => $this->admin->id,
            'status' => 'sent',
        ]);

        MessageRecipient::factory()->create([
            'message_id' => $readMessage->id,
            'user_id' => $this->student->id,
            'read_at' => now(),
        ]);

        MessageRecipient::factory()->create([
            'message_id' => $unreadMessage->id,
            'user_id' => $this->student->id,
            'read_at' => null,
        ]);

        $unreadCount = $this->messageService->getUnreadMessageCount($this->student->id);

        $this->assertEquals(1, $unreadCount);
    }

    public function test_message_can_be_archived()
    {
        $message = Message::factory()->create([
            'branch_id' => $this->branch->id,
            'sender_id' => $this->admin->id,
            'status' => 'sent',
        ]);

        $this->assertFalse($message->isArchived());
        
        $message->archive();
        
        $this->assertTrue($message->isArchived());
        $this->assertNotNull($message->archived_at);
    }

    public function test_message_can_be_unarchived()
    {
        $message = Message::factory()->create([
            'branch_id' => $this->branch->id,
            'sender_id' => $this->admin->id,
            'status' => 'sent',
            'archived_at' => now(),
        ]);

        $this->assertTrue($message->isArchived());
        
        $message->unarchive();
        
        $this->assertFalse($message->isArchived());
        $this->assertNull($message->archived_at);
    }

    public function test_message_scopes_work_correctly()
    {
        // Create archived and active messages
        $archivedMessage = Message::factory()->create([
            'branch_id' => $this->branch->id,
            'sender_id' => $this->admin->id,
            'archived_at' => now(),
        ]);

        $activeMessage = Message::factory()->create([
            'branch_id' => $this->branch->id,
            'sender_id' => $this->admin->id,
            'archived_at' => null,
        ]);

        $this->assertEquals(1, Message::archived()->count());
        $this->assertEquals(1, Message::active()->count());
        
        $this->assertTrue(Message::archived()->first()->is($archivedMessage));
        $this->assertTrue(Message::active()->first()->is($activeMessage));
    }
}
