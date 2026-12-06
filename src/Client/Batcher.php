<?php

namespace Ulinzipro\AiDefender\Client;

class Batcher
{
    private array $buffer = [];
    private bool $flushed = false;

    public function __construct(
        private ApiClient $client,
        private int $maxBatchSize = 100,
    ) {}

    public function add(array $event): void
    {
        $this->buffer[] = $event;

        if (count($this->buffer) >= $this->maxBatchSize) {
            $this->flush();
        }
    }

    public function flush(): void
    {
        if ($this->flushed || empty($this->buffer)) {
            return;
        }

        $this->flushed = true;

        // Defer until after response is sent (if available)
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }

        $this->client->send($this->buffer);
        $this->buffer = [];
    }

    public function __destruct()
    {
        $this->flush();
    }
}