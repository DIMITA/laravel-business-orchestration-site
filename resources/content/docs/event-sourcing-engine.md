# Event Sourcing Engine

The Event Sourcing Engine provides an append-only event store for capturing all changes to your application state. Perfect for audit trails, temporal queries, and event-driven architectures.

## What is Event Sourcing?

Event Sourcing is a pattern where state changes are stored as a sequence of events rather than just the current state. This provides:

- Complete audit history
- Ability to replay events
- Temporal queries (state at any point in time)
- Event-driven architecture support
- Debugging and analytics capabilities

## Basic Usage

### Storing Events

```php
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

// Store an event
BusinessOrchestration::eventSourcing()->storeEvent(
    'OrderCreated',
    Order::class,
    $order->id,
    [
        'customer_id' => $order->customer_id,
        'total' => $order->total,
        'items' => $order->items->toArray(),
    ]
);
```

### Retrieving Events

```php
// Get all events for an entity
$events = BusinessOrchestration::eventSourcing()
    ->getEvents(Order::class, $order->id);

foreach ($events as $event) {
    echo $event->event_type; // 'OrderCreated'
    echo $event->data; // Event payload
    echo $event->occurred_at; // Timestamp
}

// Get events by type
$createdEvents = BusinessOrchestration::eventSourcing()
    ->getEventsByType('OrderCreated');

// Get events within timeframe
$events = BusinessOrchestration::eventSourcing()
    ->getEventsBetween(
        Order::class,
        $order->id,
        now()->subDays(7),
        now()
    );
```

### Replaying Events

```php
// Rebuild state from events
$order = BusinessOrchestration::eventSourcing()
    ->replayEvents(Order::class, $order->id);

// Replay up to specific event
$order = BusinessOrchestration::eventSourcing()
    ->replayEventsUntil(Order::class, $order->id, $eventId);

// Replay to specific timestamp
$orderYesterday = BusinessOrchestration::eventSourcing()
    ->replayEventsAt(Order::class, $order->id, now()->subDay());
```

## Advanced Features

### Event Metadata

Store additional context with events:

```php
BusinessOrchestration::eventSourcing()->storeEvent(
    'OrderUpdated',
    Order::class,
    $order->id,
    [
        'changes' => $order->getChanges(),
        'previous_total' => $previousTotal,
        'new_total' => $order->total,
    ],
    [
        'user_id' => auth()->id(),
        'ip_address' => request()->ip(),
        'user_agent' => request()->userAgent(),
        'session_id' => session()->getId(),
    ]
);

// Retrieve with metadata
$events = BusinessOrchestration::eventSourcing()->getEvents(Order::class, $order->id);

foreach ($events as $event) {
    echo "Changed by user: {$event->metadata['user_id']}";
    echo "From IP: {$event->metadata['ip_address']}";
}
```

### Event Projections

Create read models from events:

```php
class OrderProjection
{
    public function project()
    {
        $events = BusinessOrchestration::eventSourcing()
            ->getEventsByType('OrderCreated');

        foreach ($events as $event) {
            OrderStatistic::updateOrCreate(
                ['date' => $event->occurred_at->toDateString()],
                [
                    'total_orders' => DB::raw('total_orders + 1'),
                    'total_revenue' => DB::raw("total_revenue + {$event->data['total']}"),
                ]
            );
        }
    }
}

// Run projection
app(OrderProjection::class)->project();
```

### Snapshots

Create snapshots to improve replay performance:

```php
// Enable snapshots
config(['business-orchestration.event_sourcing.snapshot_enabled' => true]);
config(['business-orchestration.event_sourcing.snapshot_frequency' => 100]);

// Manual snapshot
BusinessOrchestration::eventSourcing()->createSnapshot(
    Order::class,
    $order->id,
    $order->toArray()
);

// Replay from snapshot (faster)
$order = BusinessOrchestration::eventSourcing()
    ->replayFromSnapshot(Order::class, $order->id);
```

### Event Encryption

Encrypt sensitive event data:

```php
// Enable encryption
config(['business-orchestration.event_sourcing.encrypt_events' => true]);
config(['business-orchestration.event_sourcing.encryption_key' => env('ORCHESTRATION_ENCRYPTION_KEY')]);

// Events are automatically encrypted
BusinessOrchestration::eventSourcing()->storeEvent(
    'PaymentProcessed',
    Payment::class,
    $payment->id,
    [
        'card_number' => $payment->card_number, // Encrypted
        'amount' => $payment->amount,
    ]
);

// Events are automatically decrypted when retrieved
$events = BusinessOrchestration::eventSourcing()->getEvents(Payment::class, $payment->id);
```

### Event Filtering

Filter events by criteria:

```php
// Get events by multiple criteria
$events = BusinessOrchestration::eventSourcing()->getEventsWhere([
    'entity_type' => Order::class,
    'event_type' => 'OrderUpdated',
    'metadata->user_id' => auth()->id(),
]);

// Complex filtering
$events = BusinessOrchestration::eventSourcing()
    ->getEvents(Order::class, $order->id)
    ->filter(function ($event) {
        return $event->data['total'] > 1000;
    });
```

## Real-World Examples

### Order Event Sourcing

```php
class OrderEventService
{
    public function trackOrderLifecycle(Order $order)
    {
        // Order created
        static::created(function ($order) {
            BusinessOrchestration::eventSourcing()->storeEvent(
                'OrderCreated',
                Order::class,
                $order->id,
                [
                    'customer_id' => $order->customer_id,
                    'items' => $order->items->toArray(),
                    'total' => $order->total,
                    'shipping_address' => $order->shipping_address,
                ],
                ['user_id' => auth()->id()]
            );
        });

        // Order updated
        static::updated(function ($order) {
            BusinessOrchestration::eventSourcing()->storeEvent(
                'OrderUpdated',
                Order::class,
                $order->id,
                [
                    'changes' => $order->getChanges(),
                    'original' => $order->getOriginal(),
                ],
                ['user_id' => auth()->id()]
            );
        });

        // Payment processed
        if ($order->payment_status === 'paid') {
            BusinessOrchestration::eventSourcing()->storeEvent(
                'OrderPaid',
                Order::class,
                $order->id,
                [
                    'payment_method' => $order->payment_method,
                    'amount' => $order->total,
                    'transaction_id' => $order->transaction_id,
                ]
            );
        }

        // Order shipped
        if ($order->status === 'shipped') {
            BusinessOrchestration::eventSourcing()->storeEvent(
                'OrderShipped',
                Order::class,
                $order->id,
                [
                    'carrier' => $order->carrier,
                    'tracking_number' => $order->tracking_number,
                    'shipped_at' => now(),
                ]
            );
        }
    }

    public function getOrderHistory(Order $order)
    {
        return BusinessOrchestration::eventSourcing()
            ->getEvents(Order::class, $order->id)
            ->map(function ($event) {
                return [
                    'event' => $event->event_type,
                    'timestamp' => $event->occurred_at,
                    'user' => User::find($event->metadata['user_id'] ?? null),
                    'data' => $event->data,
                ];
            });
    }
}
```

### User Activity Tracking

```php
class UserActivityTracker
{
    public function track(User $user, string $action, array $data = [])
    {
        BusinessOrchestration::eventSourcing()->storeEvent(
            $action,
            User::class,
            $user->id,
            $data,
            [
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'url' => request()->fullUrl(),
                'session_id' => session()->getId(),
            ]
        );
    }

    public function getUserActivity(User $user, int $days = 30)
    {
        return BusinessOrchestration::eventSourcing()
            ->getEventsBetween(
                User::class,
                $user->id,
                now()->subDays($days),
                now()
            );
    }

    public function getUserActivityByType(User $user, string $eventType)
    {
        return BusinessOrchestration::eventSourcing()
            ->getEvents(User::class, $user->id)
            ->where('event_type', $eventType);
    }
}

// Usage
$tracker = new UserActivityTracker();

$tracker->track($user, 'UserLoggedIn');
$tracker->track($user, 'UserUpdatedProfile', ['fields' => ['email', 'name']]);
$tracker->track($user, 'UserMadePurchase', ['order_id' => $order->id, 'total' => $order->total]);

$activity = $tracker->getUserActivity($user);
```

### Document Version History

```php
class DocumentEventService
{
    public function trackDocumentChanges(Document $document)
    {
        BusinessOrchestration::eventSourcing()->storeEvent(
            'DocumentContentChanged',
            Document::class,
            $document->id,
            [
                'previous_content' => $document->getOriginal('content'),
                'new_content' => $document->content,
                'diff' => $this->computeDiff($document->getOriginal('content'), $document->content),
            ],
            [
                'user_id' => auth()->id(),
                'editor' => 'web', // or 'mobile', 'api'
            ]
        );
    }

    public function getDocumentAtTime(Document $document, Carbon $timestamp)
    {
        $events = BusinessOrchestration::eventSourcing()
            ->getEventsBetween(
                Document::class,
                $document->id,
                $document->created_at,
                $timestamp
            );

        return $this->replayDocumentEvents($events);
    }

    public function compareVersions(Document $document, Carbon $time1, Carbon $time2)
    {
        $version1 = $this->getDocumentAtTime($document, $time1);
        $version2 = $this->getDocumentAtTime($document, $time2);

        return [
            'content_diff' => $this->computeDiff($version1->content, $version2->content),
            'changes' => $this->listChanges($version1, $version2),
        ];
    }
}
```

## Integration with Models

### Automatic Event Tracking

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

class Order extends Model
{
    protected static function booted()
    {
        static::created(function ($order) {
            BusinessOrchestration::eventSourcing()->storeEvent(
                'OrderCreated',
                static::class,
                $order->id,
                $order->toArray()
            );
        });

        static::updated(function ($order) {
            BusinessOrchestration::eventSourcing()->storeEvent(
                'OrderUpdated',
                static::class,
                $order->id,
                [
                    'changes' => $order->getChanges(),
                    'original' => $order->getOriginal(),
                ]
            );
        });

        static::deleted(function ($order) {
            BusinessOrchestration::eventSourcing()->storeEvent(
                'OrderDeleted',
                static::class,
                $order->id,
                $order->toArray()
            );
        });
    }

    public function events()
    {
        return BusinessOrchestration::eventSourcing()
            ->getEvents(static::class, $this->id);
    }

    public function eventHistory()
    {
        return $this->events()->map(function ($event) {
            return [
                'type' => $event->event_type,
                'data' => $event->data,
                'timestamp' => $event->occurred_at,
                'user' => $event->metadata['user_id'] ?? null,
            ];
        });
    }
}
```

### Custom Event Aggregates

```php
class OrderAggregate
{
    protected $events = [];
    protected $state = [];

    public function __construct($orderId)
    {
        $this->events = BusinessOrchestration::eventSourcing()
            ->getEvents(Order::class, $orderId);

        $this->buildState();
    }

    protected function buildState()
    {
        foreach ($this->events as $event) {
            $this->apply($event);
        }
    }

    protected function apply($event)
    {
        $method = 'apply' . $event->event_type;

        if (method_exists($this, $method)) {
            $this->$method($event);
        }
    }

    protected function applyOrderCreated($event)
    {
        $this->state = $event->data;
        $this->state['status'] = 'created';
    }

    protected function applyOrderPaid($event)
    {
        $this->state['payment_status'] = 'paid';
        $this->state['paid_at'] = $event->occurred_at;
    }

    protected function applyOrderShipped($event)
    {
        $this->state['status'] = 'shipped';
        $this->state['tracking_number'] = $event->data['tracking_number'];
    }

    public function getState()
    {
        return $this->state;
    }

    public function getTotalRevenue()
    {
        return $this->state['total'] ?? 0;
    }
}

// Usage
$aggregate = new OrderAggregate($orderId);
$currentState = $aggregate->getState();
```

## Event Handlers

### Creating Event Handlers

```php
namespace App\EventHandlers;

class OrderEventHandler
{
    public function handle($event)
    {
        switch ($event->event_type) {
            case 'OrderCreated':
                $this->handleOrderCreated($event);
                break;
            case 'OrderPaid':
                $this->handleOrderPaid($event);
                break;
            case 'OrderShipped':
                $this->handleOrderShipped($event);
                break;
        }
    }

    protected function handleOrderCreated($event)
    {
        // Send confirmation email
        Mail::to($event->data['customer_email'])
            ->send(new OrderCreatedMail($event->data));

        // Update analytics
        Analytics::track('order_created', $event->data);
    }

    protected function handleOrderPaid($event)
    {
        // Update inventory
        dispatch(new UpdateInventoryJob($event->entity_id));

        // Notify warehouse
        WarehouseNotification::send($event->data);
    }

    protected function handleOrderShipped($event)
    {
        // Send tracking email
        Mail::to($event->data['customer_email'])
            ->send(new OrderShippedMail($event->data));
    }
}
```

### Registering Event Handlers

```php
// app/Providers/EventServiceProvider.php

public function boot()
{
    Event::listen('orchestration.event.stored', function ($event) {
        if ($event->entity_type === Order::class) {
            app(OrderEventHandler::class)->handle($event);
        }
    });
}
```

## Performance Optimization

### Batch Event Retrieval

```php
// Efficient batch loading
$orderIds = [1, 2, 3, 4, 5];

$events = BusinessOrchestration::eventSourcing()
    ->getEventsBatch(Order::class, $orderIds);

// Group by entity
$groupedEvents = $events->groupBy('entity_id');
```

### Event Archiving

```php
// Archive old events
BusinessOrchestration::eventSourcing()->archiveEvents(
    Order::class,
    $orderId,
    now()->subYear() // Archive events older than 1 year
);

// Retrieve including archived
$allEvents = BusinessOrchestration::eventSourcing()
    ->getEventsIncludingArchived(Order::class, $orderId);
```

## Testing

```php
use Tests\TestCase;
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

class EventSourcingTest extends TestCase
{
    public function test_stores_events()
    {
        $order = Order::factory()->create();

        BusinessOrchestration::eventSourcing()->storeEvent(
            'OrderCreated',
            Order::class,
            $order->id,
            ['total' => $order->total]
        );

        $events = BusinessOrchestration::eventSourcing()
            ->getEvents(Order::class, $order->id);

        $this->assertCount(1, $events);
        $this->assertEquals('OrderCreated', $events[0]->event_type);
    }

    public function test_replays_events()
    {
        $order = Order::factory()->create(['total' => 100]);

        BusinessOrchestration::eventSourcing()->storeEvent(
            'OrderCreated',
            Order::class,
            $order->id,
            ['total' => 100]
        );

        BusinessOrchestration::eventSourcing()->storeEvent(
            'OrderUpdated',
            Order::class,
            $order->id,
            ['total' => 200]
        );

        $replayed = BusinessOrchestration::eventSourcing()
            ->replayEvents(Order::class, $order->id);

        $this->assertEquals(200, $replayed->total);
    }
}
```

## Best Practices

### 1. Use Descriptive Event Names

```php
// Good
BusinessOrchestration::eventSourcing()->storeEvent('OrderPaymentReceived', ...);
BusinessOrchestration::eventSourcing()->storeEvent('UserPasswordChanged', ...);

// Bad
BusinessOrchestration::eventSourcing()->storeEvent('Event1', ...);
BusinessOrchestration::eventSourcing()->storeEvent('Update', ...);
```

### 2. Include Complete Context

```php
BusinessOrchestration::eventSourcing()->storeEvent(
    'OrderStatusChanged',
    Order::class,
    $order->id,
    [
        'previous_status' => $previousStatus,
        'new_status' => $order->status,
        'reason' => $reason,
        'order_total' => $order->total,
        'customer_id' => $order->customer_id,
    ]
);
```

### 3. Never Modify Past Events

Events are immutable. To correct mistakes, add new compensating events:

```php
// Don't modify the original event
// Instead, add a correction event
BusinessOrchestration::eventSourcing()->storeEvent(
    'OrderTotalCorrected',
    Order::class,
    $order->id,
    [
        'incorrect_total' => $incorrectTotal,
        'correct_total' => $correctTotal,
        'reason' => 'Data entry error',
    ]
);
```

## Next Steps

- [Version Engine](/docs/version-engine) - Snapshot and versioning
- [Saga Engine](/docs/saga-engine) - Track saga events
- [API Reference](/docs/api-event-sourcing) - Complete API documentation

---

**Need help?** [Open an issue](https://github.com/DIMITA/laravel-business-orchestration-engine/issues)
