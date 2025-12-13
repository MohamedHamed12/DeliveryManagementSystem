<?php

namespace Modules\Driver\Providers;

use Illuminate\Support\ServiceProvider;

class DriverServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        $this->registerRoutes();
    }

    protected function registerRoutes(): void
    {
        if (file_exists(module_path('Driver', 'routes/api.php'))) {
            $this->loadRoutesFrom(module_path('Driver', 'routes/api.php'));
        } else {
             $this->loadRoutesFrom(__DIR__ . '/../routes/api.php');
        }
    }
}
