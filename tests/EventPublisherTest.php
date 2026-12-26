<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Tests;

use Cable8mm\LaravelIap\Enums\EventType;
use Cable8mm\LaravelIap\EventPublisher;
use Cable8mm\LaravelIap\Events\PurchaseCompleted;
use Cable8mm\LaravelIap\Events\PurchaseRefunded;
use Cable8mm\LaravelIap\Events\SubscriptionProductChanged;
use Cable8mm\LaravelIap\Jobs\PublishEvents;
use Cable8mm\LaravelIap\Models\EventRecord;
use Cable8mm\LaravelIap\Models\Purchase;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

final class EventPublisherTest extends TestCase
{
    /** @var list<object> */
    private array $received = [];

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('migrate');
        config()->set('queue.default', 'sync');
    }

    public function test_an_event_is_handed_over_only_after_the_change_is_committed(): void
    {
        $this->listen();

        DB::transaction(function (): void {
            $purchase = $this->purchase();
            EventRecord::capture($purchase, EventType::PurchaseCompleted);
            dispatch(new PublishEvents($purchase->id));

            $this->assertSame([], $this->received);
        });

        $this->assertCount(1, $this->received);
    }

    public function test_a_change_that_is_rolled_back_emits_nothing(): void
    {
        $this->listen();

        try {
            DB::transaction(function (): void {
                $purchase = $this->purchase();
                EventRecord::capture($purchase, EventType::PurchaseCompleted);
                dispatch(new PublishEvents($purchase->id));

                throw new RuntimeException('storage failure');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame([], $this->received);
        $this->assertSame(0, EventRecord::query()->count());
    }

    public function test_events_arrive_in_the_order_they_were_stored_with_their_content(): void
    {
        $this->listen();
        $purchase = $this->purchase();
        EventRecord::capture($purchase, EventType::SubscriptionProductChanged, previousProductId: 'basic');
        EventRecord::capture($purchase, EventType::PurchaseRefunded, refundedUnits: 2);
        $purchase->forceFill(['status' => 'refunded'])->save();
        EventRecord::capture($purchase, EventType::PurchaseCompleted);

        $this->assertTrue(app(EventPublisher::class)->publish($purchase->id));

        [$changed, $refunded, $completed] = $this->received;
        $this->assertInstanceOf(SubscriptionProductChanged::class, $changed);
        $this->assertSame('basic', $changed->previousProductId);
        $this->assertInstanceOf(PurchaseRefunded::class, $refunded);
        $this->assertSame(2, $refunded->refundedUnits);
        $this->assertInstanceOf(PurchaseCompleted::class, $completed);
        // Each event carries the Purchase as it was after its own change.
        $this->assertSame('active', $refunded->purchase->status->value);
        $this->assertSame('refunded', $completed->purchase->status->value);
        $this->assertSame(0, $refunded->purchase->refunded_quantity);
        $this->assertSame($purchase->id, $completed->purchase->id);
    }

    #[DataProvider('eventTypes')]
    public function test_every_event_type_has_its_event(EventType $type): void
    {
        $record = EventRecord::capture(
            $this->purchase(),
            $type,
            $type === EventType::PurchaseRefunded ? 1 : null,
            $type === EventType::SubscriptionProductChanged ? 'basic' : null,
        );

        $this->assertSame($type->name, class_basename($record->toEvent()));
    }

    /**
     * @return iterable<string, array{EventType}>
     */
    public static function eventTypes(): iterable
    {
        foreach (EventType::cases() as $type) {
            yield $type->value => [$type];
        }
    }

    public function test_content_that_does_not_belong_to_the_event_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        EventRecord::capture($this->purchase(), EventType::PurchaseCompleted, refundedUnits: 1);
    }

    public function test_a_failing_listener_keeps_the_purchase_and_holds_back_later_events(): void
    {
        Exceptions::fake();
        config()->set('testing.fail', true);
        Event::listen(PurchaseCompleted::class, function (PurchaseCompleted $event): void {
            if (config('testing.fail')) {
                throw new RuntimeException('listener failed');
            }
            $this->received[] = $event;
        });
        Event::listen(PurchaseRefunded::class, function (PurchaseRefunded $event): void {
            $this->received[] = $event;
        });
        $purchase = $this->purchase();
        EventRecord::capture($purchase, EventType::PurchaseCompleted);
        EventRecord::capture($purchase, EventType::PurchaseRefunded, refundedUnits: 1);

        $job = (new PublishEvents($purchase->id))->withFakeQueueInteractions();
        $job->handle(app(EventPublisher::class));

        $job->assertReleased();
        Exceptions::assertReported(RuntimeException::class);
        $this->assertCount(0, $this->received);
        $this->assertSame(1, Purchase::query()->count());

        config()->set('testing.fail', false);

        $this->assertTrue(app(EventPublisher::class)->publish($purchase->id));
        $this->assertCount(2, $this->received);
        $this->assertInstanceOf(PurchaseCompleted::class, $this->received[0]);
    }

    public function test_a_confirmed_event_is_not_handed_over_again(): void
    {
        $this->listen();
        $purchase = $this->purchase();
        EventRecord::capture($purchase, EventType::PurchaseCompleted);

        app(EventPublisher::class)->publish($purchase->id);
        app(EventPublisher::class)->publish($purchase->id);

        $this->assertCount(1, $this->received);
    }

    public function test_an_interrupted_handover_is_repeated_later(): void
    {
        $this->listen();
        $purchase = $this->purchase();
        EventRecord::capture($purchase, EventType::PurchaseCompleted);
        // A process that stopped during the handover leaves its lock and an unconfirmed record.
        $lock = Cache::lock("iap:events:{$purchase->id}", 300);
        $lock->get();

        $job = (new PublishEvents($purchase->id))->withFakeQueueInteractions();
        $job->handle(app(EventPublisher::class));

        $job->assertReleased();
        $this->assertSame([], $this->received);

        $this->travel(301)->seconds();
        app(EventPublisher::class)->publish($purchase->id);

        $this->assertCount(1, $this->received);
    }

    public function test_an_event_stored_during_a_handover_is_handed_over_too(): void
    {
        $purchase = $this->purchase();
        Event::listen(PurchaseCompleted::class, function () use ($purchase): void {
            EventRecord::capture($purchase, EventType::PurchaseRefunded, refundedUnits: 1);
            dispatch(new PublishEvents($purchase->id));
        });
        $this->listen();
        EventRecord::capture($purchase, EventType::PurchaseCompleted);

        app(EventPublisher::class)->publish($purchase->id);

        $this->assertCount(2, $this->received);
        $this->assertSame(0, EventRecord::query()->whereNull('delivered_at')->count());
    }

    public function test_events_without_a_queued_job_are_handed_over_on_request(): void
    {
        $this->listen();
        $first = $this->purchase();
        $second = $this->purchase();
        // The process stopped after the commit, before any job was stored.
        EventRecord::capture($first, EventType::PurchaseCompleted);
        EventRecord::capture($second, EventType::PurchaseCompleted);

        app(EventPublisher::class)->publishPending();
        app(EventPublisher::class)->publishPending();

        $this->assertCount(2, $this->received);
    }

    private function listen(): void
    {
        Event::listen('Cable8mm\LaravelIap\Events\*', function (string $name, array $payload): void {
            $this->received[] = $payload[0];
        });
    }

    private function purchase(): Purchase
    {
        $purchase = (new Purchase)->forceFill([
            'store' => 'google',
            'environment' => 'sandbox',
            'product_id' => 'coins',
            'product_type' => 'consumable',
            'status' => 'active',
            'quantity' => 1,
            'purchased_at' => CarbonImmutable::parse('2026-12-01'),
        ]);
        $purchase->save();

        return $purchase;
    }
}
