<?php

namespace App\Providers;

use App\Listeners\UpdateLastLoginAt;
use App\Models\Employee;
use App\Models\User;
use App\Observers\EmployeeObserver;
use App\Pulse\TenantAwarePulseUsers;
use Filament\Auth\Pages\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;
use Laravel\Pulse\Contracts\ResolvesUsers;
use Laravel\Pulse\Facades\Pulse;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ResolvesUsers::class, TenantAwarePulseUsers::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($replyTo = config('mail.reply_to.address')) {
            Mail::alwaysReplyTo($replyTo, config('mail.reply_to.name'));
        }

        Pulse::user(fn (User $user) => [
            'name' => $user->name ?? "Usuario #{$user->id}",
            'extra' => $user->email,
            'avatar' => $user->avatar ?? $user->avatar_url ?? null,
        ]);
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
