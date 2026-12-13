<?php

namespace Ulinzipro\AiDefender;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\ServiceProvider;
use Ulinzipro\AiDefender\Client\ApiClient;
use Ulinzipro\AiDefender\Http\Middleware\EnforceRequests;
use Ulinzipro\AiDefender\Http\Middleware\ObserveRequests;

class AiDefenderServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/ai-defender.php',
            'ai-defender'
        );

        $this->app->singleton(ApiClient::class, function () {
            return new ApiClient(
                token: config('ai-defender.token'),
                endpoint: config('ai-defender.endpoint'),
                timeout: config('ai-defender.timeout', 2),
            );
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/ai-defender.php' => config_path('ai-defender.php'),
        ], 'ai-defender-config');

        $router = $this->app['router'];

        $router->aliasMiddleware('ai-defender', ObserveRequests::class);
        $router->aliasMiddleware('ai-defender-enforce', EnforceRequests::class);

        if (config('ai-defender.auto_register_middleware', true)) {
            $kernel = $this->app->make(Kernel::class);

            if (config('ai-defender.enforce_enabled', false)) {
                $kernel->prependMiddlewareToGroup('web', EnforceRequests::class);
            }

            $kernel->appendMiddlewareToGroup('web', ObserveRequests::class);
        }

        if ($this->app->runningInConsole()) {
            $this->commands([
                Commands\SyncPolicies::class,
            ]);
        }
    }
}