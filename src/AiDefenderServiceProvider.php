<?php

namespace Ulinzipro\AiDefender;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\ServiceProvider;
use Ulinzipro\AiDefender\Client\ApiClient;
use Ulinzipro\AiDefender\Client\Batcher;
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

        // Register middleware alias so customers can attach it to route groups
        $router = $this->app['router'];
        $router->aliasMiddleware('ai-defender', ObserveRequests::class);

        // Append to web group by default (can be disabled via config)
        if (config('ai-defender.auto_register_middleware', true)) {
            $kernel = $this->app->make(Kernel::class);
            $kernel->appendMiddlewareToGroup('web', ObserveRequests::class);
        }

        if ($this->app->runningInConsole()) {
            $this->commands([
                Commands\FlushBuffer::class,
            ]);
        }
    }
}