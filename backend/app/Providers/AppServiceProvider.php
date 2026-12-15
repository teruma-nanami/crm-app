<?php

namespace App\Providers;

use App\Interfaces\Repositories\ActivityRepositoryInterface;
use App\Interfaces\Repositories\AppNotificationRepositoryInterface;
use App\Interfaces\Repositories\AuditLogRepositoryInterface;
use App\Interfaces\Repositories\CompanyRepositoryInterface;
use App\Interfaces\Repositories\CompanySettingRepositoryInterface;
use App\Interfaces\Repositories\ContactRepositoryInterface;
use App\Interfaces\Repositories\DealRepositoryInterface;
use App\Interfaces\Repositories\DepartmentRepositoryInterface;
use App\Interfaces\Repositories\DocumentSequenceRepositoryInterface;
use App\Interfaces\Repositories\OrderRepositoryInterface;
use App\Interfaces\Repositories\ProductRepositoryInterface;
use App\Interfaces\Repositories\QuoteRepositoryInterface;
use App\Interfaces\Repositories\StockMovementRepositoryInterface;
use App\Interfaces\Repositories\UserRepositoryInterface;
use App\Interfaces\Services\PdfRendererInterface;
use App\Repositories\ActivityRepository;
use App\Repositories\AppNotificationRepository;
use App\Repositories\AuditLogRepository;
use App\Repositories\CompanyRepository;
use App\Repositories\CompanySettingRepository;
use App\Repositories\ContactRepository;
use App\Repositories\DealRepository;
use App\Repositories\DepartmentRepository;
use App\Repositories\DocumentSequenceRepository;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use App\Repositories\QuoteRepository;
use App\Repositories\StockMovementRepository;
use App\Repositories\UserRepository;
use App\Services\PdfRenderer;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(UserRepositoryInterface::class, UserRepository::class);
        $this->app->bind(DepartmentRepositoryInterface::class, DepartmentRepository::class);
        $this->app->bind(CompanyRepositoryInterface::class, CompanyRepository::class);
        $this->app->bind(ContactRepositoryInterface::class, ContactRepository::class);
        $this->app->bind(DealRepositoryInterface::class, DealRepository::class);
        $this->app->bind(ProductRepositoryInterface::class, ProductRepository::class);
        $this->app->bind(StockMovementRepositoryInterface::class, StockMovementRepository::class);
        $this->app->bind(QuoteRepositoryInterface::class, QuoteRepository::class);
        $this->app->bind(OrderRepositoryInterface::class, OrderRepository::class);
        $this->app->bind(DocumentSequenceRepositoryInterface::class, DocumentSequenceRepository::class);
        $this->app->bind(PdfRendererInterface::class, PdfRenderer::class);
        $this->app->bind(ActivityRepositoryInterface::class, ActivityRepository::class);
        $this->app->bind(CompanySettingRepositoryInterface::class, CompanySettingRepository::class);
        $this->app->bind(AuditLogRepositoryInterface::class, AuditLogRepository::class);
        $this->app->bind(AppNotificationRepositoryInterface::class, AppNotificationRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
