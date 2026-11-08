<?php

namespace App\Providers;

use App\Services\FaceVerificationServiceInterface;
use App\Services\LocalFaceVerificationService;
use App\Services\OfficialIdentityService;
use App\Services\ProfileApprovalService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(FaceVerificationServiceInterface::class, LocalFaceVerificationService::class);
        $this->app->singleton(OfficialIdentityService::class);
        $this->app->singleton(ProfileApprovalService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useTailwind();
    }
}
