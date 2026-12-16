<?php

namespace App\Providers;

use App\Models\Producto;
use App\Policies\InventarioPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Gate::policy(Producto::class, InventarioPolicy::class);

        // Tareas programadas y comandos: usar el nombre de la plataforma en los correos.
        // (En las páginas lo aplica ApplySystemSettingsMiddleware.)
        if ($this->app->runningInConsole() && ! $this->app->runningUnitTests()) {
            \App\Models\ConfiguracionSistema::aplicarNombrePlataforma();
        }
    }
}
