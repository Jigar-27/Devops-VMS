<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Blade;
use App\Models\Page;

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
        Gate::before(function ($user, $ability) {
            return $user->hasRole('SUPER_ADMIN') ? true : null;
        });

        Blade::if('canAnyModel', function (array $models, string $ability = 'viewAny') {
            foreach ($models as $model) {
                if (Gate::allows($ability, $model)) {
                    return true;
                }
            }
            return false;
        });

        View::composer('settings', function ($view) {
            // This makes the $pages variable available in settings.blade.php
            $view->with('pages', Page::orderBy('created_at', 'desc')->get());
        });

        View::composer('layouts.navigation', function ($view) {
            $notifications = collect();
            $notificationCount = 0;

            $user = Auth::user();
            if ($user && $user->role === 'assistant') {
                $notifications = $user->notifications()->latest()->take(5)->get();
                $notificationCount = $user->unreadNotifications()->count();
            }

            $view->with(compact('notifications', 'notificationCount'));
        });
    }
}
