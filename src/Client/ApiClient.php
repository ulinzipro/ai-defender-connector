<?php

namespace Ulinzipro\AiDefender\Client;

use GuzzleHttp\Client;

class ApiClient
{
    private Client $http;

    public function __construct(
        private ?string $token,
        private string $endpoint,
        private int $timeout = 2,
    ) {
        $this->http = new Client([
            'timeout' => $timeout,
            'connect_timeout' => 1,
            'http_errors' => false,
        ]);
    }

    public function send(array $events): bool
    {
        if (! $this->token || empty($events)) {
            return false;
        }

        try {
            $response = $this->http->post($this->endpoint, [
                'headers' => [
                    'Accept' => 'application/json',
                    'Authorization' => 'Bearer ' . $this->token,
                    'Content-Type' => 'application/json',
                ],
                'json' => ['events' => $events],
            ]);

            return $response->getStatusCode() >= 200 && $response->getStatusCode() < 300;
        } catch (\Throwable $e) {
            // Fail open — customer site must not break
            return false;
        }
    }
}