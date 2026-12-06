<?php

namespace Ulinzipro\AiDefender\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Ulinzipro\AiDefender\Client\Batcher;
use Ulinzipro\AiDefender\Support\EventBuilder;

class ObserveRequests
{
    public function __construct(
        private Batcher $batcher,
        private EventBuilder $builder,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Skip if disabled, sampling says no, or path is excluded
        if (! $this->shouldObserve($request)) {
            return $response;
        }

        try {
            $event = $this->builder->build($request, $response);
            $this->batcher->add($event);
        } catch (\Throwable $e) {
            // Fail open — never break the customer's request
            report($e);
        }

        return $response;
    }

    private function shouldObserve(Request $request): bool
    {
        if (! config('ai-defender.enabled', true)) {
            return false;
        }

        // Always skip excluded paths
        foreach (config('ai-defender.except', []) as $pattern) {
            if ($request->is($pattern)) {
                return false;
            }
        }

        // Sample rate check
        $sampleRate = (float) config('ai-defender.sample_rate', 0.1);
        if ($sampleRate < 1.0 && mt_rand() / mt_getrandmax() > $sampleRate) {
            return false;
        }

        return true;
    }
}