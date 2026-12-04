<?php

namespace App\Providers;

use App\Services\DashboardMetricsService;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('*', function () {
            /** @var \App\Models\User|null $user */
            $user = backpack_user();

            if ($user && !$user->isPlatformAdmin() && $user->organisation?->logo) {
                $logoUrl = Storage::disk('public')->url($user->organisation->logo);
                $orgName = e($user->organisation->name);
                Config::set(
                    'backpack.ui.project_logo',
                    '<img src="' . $logoUrl . '" alt="' . $orgName . '" style="max-height: 36px; border-radius: 4px;">'
                );
            }
        });

        View::composer('backpack.ui::dashboard', function ($view) {
            /** @var \App\Models\User|null $user */
            $user = backpack_user();
            $metrics = app(DashboardMetricsService::class)->getForUser($user);
            $view->with($metrics);
        });
    }
}
