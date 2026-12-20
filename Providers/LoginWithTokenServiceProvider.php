<?php

namespace Modules\LoginWithToken\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use MicroweberPackages\LaravelModules\Providers\BaseModuleServiceProvider;
use MicroweberPackages\FilamentRegistry\Facades\FilamentRegistry;
use MicroweberPackages\ModuleRegistry\Facades\Microweber;


class LoginWithTokenServiceProvider extends BaseModuleServiceProvider
{
    protected string $moduleName = 'LoginWithToken';

    protected string $moduleNameLower = 'loginwithtoken';    /**
     * Boot the application events.
     */
    public function boot(): void
    {
    
        if ($this->app->runningInConsole()) {
            $this->commands([
                \Modules\LoginWithToken\Console\Commands\GenerateAdminLoginToken::class,
                \Modules\LoginWithToken\Console\Commands\CleanupExpiredTokens::class,
            ]);
        }
    }

    /**
     * Register the service provider.
     */
    public function register(): void
    {
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerViews();
        $this->loadMigrationsFrom(module_path($this->moduleName, 'database/migrations'));
         $this->loadRoutesFrom(module_path($this->moduleName, 'routes/web.php'));
         $this->loadRoutesFrom(module_path($this->moduleName, 'routes/api.php'));


        // Register filament page for Microweber module settings
        // FilamentRegistry::registerPage(LoginWithTokenModuleSettings::class);

        // Register Microweber module
        // Microweber::module(\Modules\LoginWithToken\Microweber\LoginWithTokenModule::class);

    }

}
