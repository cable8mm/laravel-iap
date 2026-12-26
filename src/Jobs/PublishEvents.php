<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Jobs;

use Cable8mm\LaravelIap\EventPublisher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Dispatched by whoever stores Event Records, inside or after the transaction of the change.
 */
final class PublishEvents implements ShouldQueueAfterCommit
{
    use InteractsWithQueue, Queueable;

    /** Retried until every event is handed over. */
    public int $tries = 0;

    public function __construct(public readonly int $purchaseId)
    {
        $this->onConnection(config('iap.queue.connection'));
        $this->onQueue(config('iap.queue.name'));
    }

    public function handle(EventPublisher $publisher): void
    {
        if (! $publisher->publish($this->purchaseId)) {
            $this->release((int) min(3600, 10 * 2 ** min($this->attempts(), 9)));
        }
    }
}
