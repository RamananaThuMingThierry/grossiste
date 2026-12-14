<?php

namespace App\Providers;

use App\Interfaces\AdminSettingsInterface;
use App\Interfaces\AuditLogInterface;
use App\Interfaces\AuthInterface;
use App\Interfaces\CategoryManagementInterface;
use App\Interfaces\UserManagementInterface;
use App\Interfaces\WarehouseManagementInterface;
use App\Models\Brand;
use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\PackagingType;
use App\Models\Role;
use App\Models\RoleHasPermission;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseUser;
use App\Observers\ActivityLogObserver;
use App\Repositories\AdminSettingsRepository;
use App\Repositories\AuditLogRepository;
use App\Repositories\AuthRepository;
use App\Repositories\CategoryManagementRepository;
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
        $this->app->bind(CategoryManagementInterface::class, CategoryManagementRepository::class);
        $this->app->bind(UserManagementInterface::class, UserManagementRepository::class);
        $this->app->bind(WarehouseManagementInterface::class, WarehouseManagementRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        User::observe(ActivityLogObserver::class);
        Warehouse::observe(ActivityLogObserver::class);
        WarehouseUser::observe(ActivityLogObserver::class);
        Role::observe(ActivityLogObserver::class);
        RoleHasPermission::observe(ActivityLogObserver::class);
        CompanySetting::observe(ActivityLogObserver::class);
        Category::observe(ActivityLogObserver::class);
        Brand::observe(ActivityLogObserver::class);
        Unit::observe(ActivityLogObserver::class);
        PackagingType::observe(ActivityLogObserver::class);
    }
}
