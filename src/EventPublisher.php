<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap;

use Cable8mm\LaravelIap\Models\EventRecord;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Eloquent\Builder;
use LogicException;
use Throwable;

/**
 * Hands stored Event Records to the Host Application, in the order they were stored.
 */
final class EventPublisher
{
    private const LOCK_SECONDS = 300;

    public function __construct(
        private readonly Cache $cache,
        private readonly Dispatcher $events,
        private readonly ExceptionHandler $exceptions,
    ) {}

    /**
     * @return bool false when events of the Purchase are still waiting and another attempt is needed
     */
    public function publish(int $purchaseId): bool
    {
        $store = $this->cache->getStore();

        if (! $store instanceof LockProvider) {
            throw new LogicException('The cache store of the application must support locks.');
        }

        // Repeated, because an event stored while the lock was held is nobody else's to hand over.
        while ($this->waiting($purchaseId)->exists()) {
            $lock = $store->lock("iap:events:{$purchaseId}", self::LOCK_SECONDS);

            if (! $lock->get()) {
                return false;
            }

            try {
                foreach ($this->waiting($purchaseId)->orderBy('id')->get() as $record) {
                    try {
                        $this->events->dispatch($record->toEvent());
                    } catch (Throwable $e) {
                        // Later events wait, so that the order is kept.
                        $this->exceptions->report($e);

                        return false;
                    }

                    $record->update(['delivered_at' => CarbonImmutable::now()]);
                }
            } finally {
                $lock->release();
            }
        }

        return true;
    }

    /**
     * Hand over everything still waiting, including events whose queued job was never stored.
     */
    public function publishPending(): void
    {
        foreach (EventRecord::query()->whereNull('delivered_at')->distinct()->pluck('purchase_id') as $purchaseId) {
            $this->publish((int) $purchaseId);
        }
    }

    /**
     * @return Builder<EventRecord>
     */
    private function waiting(int $purchaseId): Builder
    {
        return EventRecord::query()->where('purchase_id', $purchaseId)->whereNull('delivered_at');
    }
}
