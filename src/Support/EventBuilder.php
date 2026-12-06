<?php

namespace Ulinzipro\AiDefender\Support;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Str;

class EventBuilder
{
    public function build(Request $request, Response $response): array
    {
        return [
            'event_id' => (string) Str::uuid(),
            'source_ip' => $request->ip(),
            'method' => $request->method(),
            'path' => $request->path(),
            'query_string_present' => $request->getQueryString() !== null,
            'user_agent' => $request->userAgent(),
            'claimed_identity' => $this->extractClaimedIdentity($request->userAgent()),
            'referer_host' => $this->extractRefererHost($request->headers->get('referer')),
            'response_status' => $response->getStatusCode(),
            'response_time_ms' => $this->calculateResponseTime(),
            'headers_of_interest' => [
                'accept' => $request->headers->get('accept'),
                'accept_language' => $request->headers->get('accept-language'),
            ],
            'occurred_at' => now()->toIso8601String(),
        ];
    }

    private function extractClaimedIdentity(?string $ua): ?string
    {
        if (! $ua) return null;
        $known = ['Googlebot', 'Bingbot', 'DuckDuckBot', 'Baiduspider', 'YandexBot'];
        foreach ($known as $bot) {
            if (stripos($ua, $bot) !== false) return $bot;
        }
        return null;
    }

    private function extractRefererHost(?string $referer): ?string
    {
        if (! $referer) return null;
        return parse_url($referer, PHP_URL_HOST) ?: null;
    }

    private function calculateResponseTime(): ?int
    {
        $start = defined('LARAVEL_START') ? LARAVEL_START : null;
        return $start ? (int) ((microtime(true) - $start) * 1000) : null;
    }
}