<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use App\Models\User;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */


    public function boot(): void
    {
        // Fix pour MySQL avec utf8mb4 : limiter la longueur par défaut des strings pour les index
        Schema::defaultStringLength(191);

        Gate::define('admin', fn(User $user) => $user->isAdmin());
    }
}
