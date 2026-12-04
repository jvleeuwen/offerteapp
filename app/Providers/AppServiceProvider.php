<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;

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
        View::composer('*', function () {
            $user = backpack_user();

            if ($user && !$user->is_super_admin && $user->organisation?->logo) {
                $logoUrl = Storage::disk('public')->url($user->organisation->logo);
                $orgName = e($user->organisation->name);
                Config::set(
                    'backpack.ui.project_logo',
                    '<img src="' . $logoUrl . '" alt="' . $orgName . '" style="max-height: 36px; border-radius: 4px;">'
                );

                // Config::set(
                //     // 'backpack.base.project_logo',
                //     'backpack.ui.project_logo',
                //     '<img src="' . $logoUrl . '" alt="' . $orgName . '" style="max-height: 36px; border-radius: 4px; margin-right: 8px;"> <span>' . $orgName . '</span>'
                // );
                // Config::set('backpack.base.project_name', $user->organisation->name);
            }
        });
    }
}
