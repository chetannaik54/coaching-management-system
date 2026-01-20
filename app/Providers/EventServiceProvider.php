<?php

namespace App\Providers;

use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use App\Events\PaymentCompleted;
use App\Events\AssignmentCreated;
use App\Events\AssignmentGraded;
use App\Listeners\SendWelcomeEmail;
use App\Listeners\SendPaymentConfirmation;
use App\Listeners\SendAssignmentNotification;
use App\Listeners\SendAssignmentGradedNotification;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendWelcomeEmail::class,
        ],
        PaymentCompleted::class => [
            SendPaymentConfirmation::class,
        ],
        AssignmentCreated::class => [
            SendAssignmentNotification::class,
        ],
        AssignmentGraded::class => [
            SendAssignmentGradedNotification::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}