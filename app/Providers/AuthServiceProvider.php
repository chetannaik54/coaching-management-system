<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\Test;
use App\Policies\TestPolicy;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Test::class => TestPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        // Additional gates can be defined here
        Gate::define('tests.view-own', function ($user, $test) {
            return $user->can('viewOwnResults', $test);
        });

        Gate::define('tests.grade', function ($user, $test) {
            return $user->can('grade', $test);
        });

        Gate::define('tests.publish', function ($user, $test) {
            return $user->can('publish', $test);
        });
    }
}
