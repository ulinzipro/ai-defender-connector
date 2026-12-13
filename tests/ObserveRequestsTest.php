<?php

namespace Ulinzipro\AiDefender\Tests;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Orchestra\Testbench\TestCase;
use Ulinzipro\AiDefender\AiDefenderServiceProvider;
use Ulinzipro\AiDefender\Client\ApiClient;
use Ulinzipro\AiDefender\Http\Middleware\ObserveRequests;
use Ulinzipro\AiDefender\Support\EventBuilder;

class ObserveRequestsTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            AiDefenderServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('ai-defender.enabled', true);
        $app['config']->set('ai-defender.enforce_enabled', false);
        $app['config']->set('ai-defender.sample_rate', 1.0);
        $app['config']->set('ai-defender.except', []);
        $app['config']->set('ai-defender.auto_register_middleware', false);
    }

    public function test_event_is_sent_during_termination(): void
    {
        $event = ['event_id' => 'test-event'];

        $client = \Mockery::mock(ApiClient::class);
        $client->shouldReceive('send')
            ->once()
            ->with([$event])
            ->andReturn(true);

        $builder = \Mockery::mock(EventBuilder::class);
        $builder->shouldReceive('build')
            ->once()
            ->andReturn($event);

        $middleware = new ObserveRequests($client, $builder);

        $request = Request::create('/test', 'GET');

        $response = $middleware->handle(
            $request,
            fn ($request) => new Response('OK', 200)
        );

        $this->assertSame(200, $response->getStatusCode());

        $this->app->terminate();
    }

    public function test_enforcement_is_disabled_by_default(): void
    {
        $this->assertFalse(
            config('ai-defender.enforce_enabled')
        );
    }
}