<?php

namespace Ulinzipro\AiDefender\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class SyncPolicies extends Command
{
    protected $signature = 'ai-defender:sync';
    protected $description = 'Sync active enforcement policies from Ulinzipro.';

    public function handle(): int
    {
        $token = config('ai-defender.token');
        if (! $token) {
            $this->error('AI_DEFENDER_TOKEN is not configured.');
            return self::FAILURE;
        }

        $endpoint = $this->policiesEndpoint();
        if (! $endpoint) {
            $this->error('AI_DEFENDER_ENDPOINT is not configured.');
            return self::FAILURE;
        }

        try {
            $response = Http::timeout(5)
                ->withToken($token)
                ->acceptJson()
                ->get($endpoint);

            if (! $response->successful()) {
                $this->error("Sync failed: HTTP {$response->status()}");
                return self::FAILURE;
            }

            $data = $response->json();

            // Extract block list from active actions
            $blocked = collect($data['active_actions'] ?? [])
                ->where('action', 'block')
                ->pluck('target_identifier')
                ->filter()
                ->values()
                ->all();

            // Extract rate limits from policies
            $rateLimits = collect($data['policies'] ?? [])
                ->where('action', 'rate_limit')
                ->map(function ($p) {
                    $cidr = $p['match_conditions']['ip_cidr'][0] ?? null;
                    return $cidr ? [
                        'policy_id' => $p['id'],
                        'limit' => $p['rate_limit_per_minute'] ?? 60,
                        'cidr' => $cidr,
                    ] : null;
                })
                ->filter()
                ->values()
                ->all();

            Cache::put('ai-defender.blocked-ips', $blocked, 300);
            Cache::put('ai-defender.rate-limits', $rateLimits, 300);
            Cache::put('ai-defender.last-sync', now()->toIso8601String(), 300);

            $this->info("Synced: " . count($blocked) . " blocked IPs, " . count($rateLimits) . " rate limits.");
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error("Sync error: {$e->getMessage()}");
            return self::FAILURE;
        }
    }

    private function policiesEndpoint(): ?string
    {
        $endpoint = config('ai-defender.endpoint');
        if (! $endpoint) {
            return null;
        }
        return str_replace('/ingest/event', '/ingest/policies', $endpoint);
    }
}