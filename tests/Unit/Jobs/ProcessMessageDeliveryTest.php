<?php

namespace Tests\Unit\Jobs;

use Tests\TestCase;
use App\Jobs\ProcessMessageDelivery;
use App\Models\MessageRecipient;
use App\Models\Message;
use App\Models\User;
use App\Models\Branch;
use App\Services\NotificationChannelService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Mockery;

class ProcessMessageDeliveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_can_be_dispatched()
    {
        Queue::fake();
        
        $branch = Branch::factory()->create();
        $user = User::factory()->create(['branch_id' => $branch->id]);
        $message = Message::factory()->create(['branch_id' => $branch->id]);
        $recipient = MessageRecipient::factory()->create([
            'message_id' => $message->id,
            'user_id' => $user->id,
            'contact_method' => 'sms',
            'contact_address' => '+919876543210',
        ]);

        ProcessMessageDelivery::dispatch($recipient);

        Queue::assertPushed(ProcessMessageDelivery::class);
    }

    public function test_job_handles_sms_delivery()
    {
        $branch = Branch::factory()->create();
        $user = User::factory()->create(['branch_id' => $branch->id]);
        $message = Message::factory()->create(['branch_id' => $branch->id]);
        $recipient = MessageRecipient::factory()->create([
            'message_id' => $message->id,
            'user_id' => $user->id,
            'contact_method' => 'sms',
            'contact_address' => '+919876543210',
            'delivery_status' => 'pending',
        ]);

        // Mock the NotificationChannelService
        $mockService = Mockery::mock(NotificationChannelService::class);
        $mockService->shouldReceive('sendSMS')
                   ->with($recipient)
                   ->once()
                   ->andReturn(true);

        $this->app->instance(NotificationChannelService::class, $mockService);

        $job = new ProcessMessageDelivery($recipient);
        $job->handle($mockService);

        $recipient->refresh();
        $this->assertEquals('delivered', $recipient->delivery_status);
        $this->assertNotNull($recipient->processed_at);
    }

    public function test_job_handles_whatsapp_delivery()
    {
        $branch = Branch::factory()->create();
        $user = User::factory()->create(['branch_id' => $branch->id]);
        $message = Message::factory()->create(['branch_id' => $branch->id]);
        $recipient = MessageRecipient::factory()->create([
            'message_id' => $message->id,
            'user_id' => $user->id,
            'contact_method' => 'whatsapp',
            'contact_address' => '+919876543210',
            'delivery_status' => 'pending',
        ]);

        // Mock the NotificationChannelService
        $mockService = Mockery::mock(NotificationChannelService::class);
        $mockService->shouldReceive('sendWhatsApp')
                   ->with($recipient)
                   ->once()
                   ->andReturn(true);

        $this->app->instance(NotificationChannelService::class, $mockService);

        $job = new ProcessMessageDelivery($recipient);
        $job->handle($mockService);

        $recipient->refresh();
        $this->assertEquals('delivered', $recipient->delivery_status);
        $this->assertNotNull($recipient->processed_at);
    }

    public function test_job_handles_delivery_failure()
    {
        $branch = Branch::factory()->create();
        $user = User::factory()->create(['branch_id' => $branch->id]);
        $message = Message::factory()->create(['branch_id' => $branch->id]);
        $recipient = MessageRecipient::factory()->create([
            'message_id' => $message->id,
            'user_id' => $user->id,
            'contact_method' => 'sms',
            'contact_address' => '+919876543210',
            'delivery_status' => 'pending',
        ]);

        // Mock the NotificationChannelService to throw exception
        $mockService = Mockery::mock(NotificationChannelService::class);
        $mockService->shouldReceive('sendSMS')
                   ->with($recipient)
                   ->once()
                   ->andThrow(new \Exception('SMS delivery failed'));

        $this->app->instance(NotificationChannelService::class, $mockService);

        $job = new ProcessMessageDelivery($recipient);
        
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('SMS delivery failed');
        
        $job->handle($mockService);

        $recipient->refresh();
        $this->assertEquals('failed', $recipient->delivery_status);
        $this->assertNotNull($recipient->processed_at);
    }

    public function test_job_skips_already_delivered_messages()
    {
        $branch = Branch::factory()->create();
        $user = User::factory()->create(['branch_id' => $branch->id]);
        $message = Message::factory()->create(['branch_id' => $branch->id]);
        $recipient = MessageRecipient::factory()->create([
            'message_id' => $message->id,
            'user_id' => $user->id,
            'contact_method' => 'sms',
            'contact_address' => '+919876543210',
            'delivery_status' => 'delivered',
        ]);

        // Mock the NotificationChannelService - should not be called
        $mockService = Mockery::mock(NotificationChannelService::class);
        $mockService->shouldNotReceive('sendSMS');

        $this->app->instance(NotificationChannelService::class, $mockService);

        $job = new ProcessMessageDelivery($recipient);
        $job->handle($mockService);

        // Status should remain delivered
        $recipient->refresh();
        $this->assertEquals('delivered', $recipient->delivery_status);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}