<?php

namespace App\Providers;

use App\Interfaces\AdminSettingsInterface;
use App\Interfaces\AuditLogInterface;
use App\Interfaces\AuthInterface;
use App\Interfaces\UserManagementInterface;
use App\Interfaces\WarehouseManagementInterface;
use App\Repositories\AdminSettingsRepository;
use App\Repositories\AuditLogRepository;
use App\Repositories\AuthRepository;
use App\Repositories\UserManagementRepository;
use App\Repositories\WarehouseManagementRepository;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AdminSettingsInterface::class, AdminSettingsRepository::class);
        $this->app->bind(AuditLogInterface::class, AuditLogRepository::class);
        $this->app->bind(AuthInterface::class, AuthRepository::class);
        $this->app->bind(UserManagementInterface::class, UserManagementRepository::class);
        $this->app->bind(WarehouseManagementInterface::class, WarehouseManagementRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
