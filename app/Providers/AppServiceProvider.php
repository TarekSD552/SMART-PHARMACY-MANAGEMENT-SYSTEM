<?php

namespace App\Providers;

use App\Models\ApplicationNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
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
        if (!class_exists('Setting', false)) {
            class_alias(\App\Models\Setting::class, 'Setting');
        }

        Gate::before(function ($user, $ability) {
            if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
                return true;
            }
            if (method_exists($user, 'hasPermission')) {
                return $user->hasPermission($ability);
            }
        });

        View::composer('layouts.partials.navbar', function ($view) {
            try {
                if (Auth::check()) {
                    $userId = Auth::id();
                    $unreadNotificationCount = ApplicationNotification::whereNull('read_at')
                        ->where(function ($q) use ($userId) {
                            $q->where('user_id', $userId)->orWhereNull('user_id');
                        })
                        ->count();

                    $recentNotifications = ApplicationNotification::where(function ($q) use ($userId) {
                            $q->where('user_id', $userId)->orWhereNull('user_id');
                        })
                        ->orderByDesc('id')
                        ->take(5)
                        ->get();

                    $view->with([
                        'unreadNotificationCount' => $unreadNotificationCount,
                        'recentNotifications' => $recentNotifications,
                    ]);
                }
            } catch (\Throwable $e) {
                // Failsafe if table or migration is in flux
                $view->with([
                    'unreadNotificationCount' => 0,
                    'recentNotifications' => collect(),
                ]);
            }
        });
    }
}
