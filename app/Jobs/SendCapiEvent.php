<?php

namespace App\Jobs;

use App\Tracking\MetaCapiClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Queue-ready CAPI sender. Enable with META_CAPI_QUEUE=true so checkout
 * never waits on Meta's API. Failures are logged inside the client.
 */
class SendCapiEvent implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public array $event) {}

    public function handle(MetaCapiClient $client): void
    {
        $client->send($this->event);
    }
}
