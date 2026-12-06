<?php

namespace Ulinzipro\AiDefender;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\ServiceProvider;
use Ulinzipro\AiDefender\Client\ApiClient;
use Ulinzipro\AiDefender\Client\Batcher;
use Ulinzipro\AiDefender\Http\Middleware\EnforceRequests;
use Ulinzipro\AiDefender\Http\Middleware\ObserveRequests;

class AiDefenderServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/ai-defender.php', 'ai-defender');

        $this->app->singleton(ApiClient::class, function ($app) {
            return new ApiClient(
                token: config('ai-defender.token'),
                endpoint: config('ai-defender.endpoint'),
                timeout: config('ai-defender.timeout', 2),
            );
        });

        $this->app->singleton(Batcher::class, function ($app) {
            return new Batcher(
                client: $app->make(ApiClient::class),
                maxBatchSize: config('ai-defender.batch_size', 100),
            );
        });
    }

    public function boot(): void
    {
        // Publish config for customers to customize
        $this->publishes([
            __DIR__ . '/../config/ai-defender.php' => config_path('ai-defender.php'),
        ], 'ai-defender-config');

        $router = $this->app['router'];
        $router->aliasMiddleware('ai-defender', ObserveRequests::class);
        $router->aliasMiddleware('ai-defender-enforce', EnforceRequests::class);

        // Auto-register middleware: enforce runs BEFORE observe.
        if (config('ai-defender.auto_register_middleware', true)) {
            $kernel = $this->app->make(Kernel::class);
            $kernel->prependMiddlewareToGroup('web', EnforceRequests::class);
            $kernel->appendMiddlewareToGroup('web', ObserveRequests::class);
        }

        if ($this->app->runningInConsole()) {
            $this->commands([
                Commands\FlushBuffer::class,
                Commands\SyncPolicies::class,
            ]);
        }
    }
}