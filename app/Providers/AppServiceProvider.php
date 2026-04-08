<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\ApiToken;
use App\Policies\ApiTokenPolicy;
use App\Services\CampaignCheckpointService;
use App\Services\InterThreadMessenger;

class AppServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        ApiToken::class => ApiTokenPolicy::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register InterThreadMessenger as singleton
        $this->app->singleton(InterThreadMessenger::class, function ($app) {
            return new InterThreadMessenger();
        });

        // Register CampaignCheckpointService
        $this->app->singleton(CampaignCheckpointService::class, function ($app) {
            return new CampaignCheckpointService(
                $app->make(InterThreadMessenger::class)
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->registerPolicies();
    }

    /**
     * Register the application's policies.
     */
    public function registerPolicies(): void
    {
        foreach ($this->policies as $model => $policy) {
            Gate::policy($model, $policy);
        }
    }
}
