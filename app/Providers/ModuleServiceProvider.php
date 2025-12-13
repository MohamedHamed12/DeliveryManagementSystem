<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\File;

class ModuleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $modulesPath = base_path('Modules');

        if (!File::exists($modulesPath)) {
            return;
        }

        $modules = File::directories($modulesPath);

        foreach ($modules as $module) {
            $name = basename($module);

            // Load Routes
            if (File::exists($module . '/routes/api.php')) {
                Route::prefix('api/v1')
                    ->middleware('api')
                    ->group($module . '/routes/api.php');
            }

            // Load Migrations
            if (File::exists($module . '/database/migrations')) {
                $this->loadMigrationsFrom($module . '/database/migrations');
            }

            // Load Translations/Views can be added here
        }
    }

    public function register(): void
    {
        $modulesPath = base_path('Modules');
        
        if (!File::exists($modulesPath)) {
            return;
        }

        $modules = File::directories($modulesPath);

        foreach ($modules as $module) {
            $name = basename($module);
            
            // Register Module specific Providers
            $providerPath = $module . '/Providers/' . $name . 'ServiceProvider.php';
            $providerClass = "Modules\\{$name}\\Providers\\{$name}ServiceProvider";
            
            if (File::exists($providerPath) && class_exists($providerClass)) {
                $this->app->register($providerClass);
            }
        }
    }
}
