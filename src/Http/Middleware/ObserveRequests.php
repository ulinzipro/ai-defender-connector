<?php

namespace Ulinzipro\AiDefender\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Ulinzipro\AiDefender\Client\ApiClient;
use Ulinzipro\AiDefender\Support\EventBuilder;

class ObserveRequests
{
    public function __construct(
        private ApiClient $client,
        private EventBuilder $builder,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $this->shouldObserve($request)) {
            return $response;
        }

        try {
            $event = $this->builder->build($request, $response);

            app()->terminating(function () use ($event): void {
                $this->client->send([$event]);
            });
        } catch (\Throwable $e) {
            report($e);
        }

        return $response;
    }

    private function shouldObserve(Request $request): bool
    {
        if (! config('ai-defender.enabled', true)) {
            return false;
        }

        foreach (config('ai-defender.except', []) as $pattern) {
            if ($request->is($pattern)) {
                return false;
            }
        }

        $sampleRate = (float) config('ai-defender.sample_rate', 0.1);

        if ($sampleRate <= 0) {
            return false;
        }

        if ($sampleRate < 1.0 && mt_rand() / mt_getrandmax() > $sampleRate) {
            return false;
        }

        return true;
    }
}