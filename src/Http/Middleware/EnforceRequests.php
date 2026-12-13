<?php

namespace Ulinzipro\AiDefender\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class EnforceRequests
{
    public function handle(Request $request, Closure $next): Response
    {
        // If enforcement is disabled, pass through
        if (! config('ai-defender.enforce_enabled', false)) {
            return $next($request);
        }

        $clientIp = $request->ip();

        // 1. Check block list (populated by ai-defender:sync)
        $blocked = Cache::get('ai-defender.blocked-ips', []);
        if (in_array($clientIp, $blocked, true)) {
            return response('Access denied.', 403, [
                'X-AI-Defender-Action' => 'block',
            ]);
        }

        // 2. Check rate limits
        $rateLimits = Cache::get('ai-defender.rate-limits', []);
        foreach ($rateLimits as $rl) {
            if ($this->ipInCidr($clientIp, $rl['cidr'] ?? null)) {
                $key = 'ai-defender.rl.' . md5($clientIp . ':' . ($rl['policy_id'] ?? 'default'));
                $count = (int) Cache::get($key, 0) + 1;
                Cache::put($key, $count, 60); // 1-minute window

                if ($count > ($rl['limit'] ?? 60)) {
                    return response('Rate limited.', 429, [
                        'X-AI-Defender-Action' => 'rate_limit',
                        'Retry-After' => '60',
                    ]);
                }
            }
        }

        return $next($request);
    }

    private function ipInCidr(?string $ip, ?string $cidr): bool
    {
        if (! $ip || ! $cidr) {
            return false;
        }
        if (! str_contains($cidr, '/')) {
            return $ip === $cidr;
        }

        [$subnet, $bits] = explode('/', $cidr);
        $ipLong = ip2long($ip);
        $subnetLong = ip2long($subnet);

        if ($ipLong === false || $subnetLong === false) {
            return false;
        }

        $mask = -1 << (32 - (int) $bits);
        return ($ipLong & $mask) === ($subnetLong & $mask);
    }
}