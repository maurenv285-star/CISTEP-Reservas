<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Schema;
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
        Paginator::useBootstrapFive();

        // Toda la aplicación (incluidas las fechas) funciona en español, aunque el .env
        // de una instalación anterior todavía diga APP_LOCALE=en.
        App::setLocale('es');
        Carbon::setLocale('es');
        setlocale(LC_TIME, 'es_BO.UTF-8', 'es_ES.UTF-8', 'es_ES', 'Spanish_Bolivia', 'Spanish');

        // Parámetros editados por el administrador (tabla settings) sobre config/cistep.php.
        \App\Support\Settings::applyToConfig();
    }
}
