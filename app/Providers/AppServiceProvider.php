<?php

namespace App\Providers;

use App\Listeners\UpdateLastLoginAt;
use App\Models\Employee;
use App\Models\User;
use App\Observers\EmployeeObserver;
use Filament\Auth\Pages\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('viewPulse', function (User $user) {
            if (app()->environment('local')) {
                return true;
            }

            return $user->isSuperAdmin();
        });
        Gate::before(function ($user, $ability) {
            return $user->is_super_admin === true ? true : null;
        });
        Event::listen(
            Login::class,
            UpdateLastLoginAt::class
        );
        Employee::observe(EmployeeObserver::class);
    }
}
