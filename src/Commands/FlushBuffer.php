<?php

namespace Ulinzipro\AiDefender\Commands;

use Illuminate\Console\Command;
use Ulinzipro\AiDefender\Client\Batcher;

class FlushBuffer extends Command
{
    protected $signature = 'ai-defender:flush';
    protected $description = 'Flush any buffered AI Defender events to Ulinzipro.';

    public function handle(Batcher $batcher): int
    {
        $batcher->flush();
        $this->info('AI Defender buffer flushed.');
        return self::SUCCESS;
    }
}