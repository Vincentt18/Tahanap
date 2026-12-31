<?php

namespace App\Providers;

use App\Services\EmailHealth;
use App\Services\VisitTaskRunner;
use App\Services\WorkspaceMenu;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Mail\Markdown;
use Illuminate\Queue\Events\JobQueued;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(VisitTaskRunner::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Markdown::withSecuredEncoding();

        Event::listen(MessageSent::class, fn () => app(EmailHealth::class)->noteSuccess());

        if (config('app.runs_tasks_on_visits')) {
            Event::listen(JobQueued::class, fn () => app(VisitTaskRunner::class)->noteNewJob());
            $this->app->terminating(fn () => app(VisitTaskRunner::class)->run());
        }

        View::composer(['layouts.navigation', 'components.public-layout'], fn (ViewInstance $view) => $view->with(
            'unreadNotificationCount',
            Auth::user()?->unreadNotifications()->count() ?? 0,
        ));

        View::composer(['layouts.app', 'layouts.navigation'], fn (ViewInstance $view) => $view->with(
            'hasSideMenu',
            in_array(Auth::user()?->role, ['landlord', 'admin'], true),
        ));
        View::composer('layouts.navigation', fn (ViewInstance $view) => $view->with(
            'menuItems',
            app(WorkspaceMenu::class)->for(Auth::user()),
        ));

        RateLimiter::for('registration', fn (Request $request): array => [
            Limit::perMinute(10)->by('registration-minute:'.$request->ip()),
            Limit::perHour(30)->by('registration-hour:'.$request->ip()),
        ]);

        RateLimiter::for('community', fn (Request $request): Limit => Limit::perMinute(10)
            ->by('community:'.($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('tenant-contact', function (Request $request): Limit {
            $identifier = $request->user()?->getAuthIdentifier() ?? $request->ip();

            return Limit::perMinute(5)->by('tenant-contact:'.$identifier);
        });
    }
}
