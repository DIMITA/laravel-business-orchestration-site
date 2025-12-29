# Event Sourcing Engine API Reference

Complete API documentation for the Event Sourcing Engine.

## Overview

The Event Sourcing Engine creates append-only event logs for complete audit trails and state reconstruction.

## API Methods

### storeEvent

Record an event.

```php
BusinessOrchestration::eventSourcing()->storeEvent(
    string $eventName,
    string $entityClass,
    int|string $entityId,
    array $data = [],
    array $metadata = []
): Event
```

**Parameters:**
- `$eventName` - Name of the event (e.g., 'OrderCreated')
- `$entityClass` - Full class name of the entity
- `$entityId` - ID of the entity
- `$data` - Event payload data
- `$metadata` - Additional metadata (timestamps, user_id, etc.)

**Returns:** Event object

**Example:**
```php
BusinessOrchestration::eventSourcing()->storeEvent(
    'OrderCreated',
    Order::class,
    $order->id,
    [
        'customer_id' => $order->customer_id,
        'total' => $order->total,
        'items' => $order->items->toArray(),
    ],
    [
        'user_id' => auth()->id(),
        'ip' => request()->ip(),
    ]
);
```

### getEvents

Retrieve events for an entity.

```php
BusinessOrchestration::eventSourcing()->getEvents(
    string $entityClass,
    int|string $entityId,
    array $filters = []
): Collection
```

**Filter Options:**
- `event_name` - Filter by event name
- `after` - Events after date
- `before` - Events before date
- `limit` - Number of events
- `offset` - Pagination offset

**Example:**
```php
$events = BusinessOrchestration::eventSourcing()->getEvents(
    Order::class,
    $order->id
);

$orderEvents = BusinessOrchestration::eventSourcing()->getEvents(
    Order::class,
    $order->id,
    ['event_name' => 'OrderProcessed']
);

// With pagination
$recent = BusinessOrchestration::eventSourcing()->getEvents(
    Order::class,
    $order->id,
    ['limit' => 50, 'offset' => 0]
);
```

### getEvent

Retrieve a single event.

```php
BusinessOrchestration::eventSourcing()->getEvent(int|string $eventId): Event|null
```

### getEventCount

Count events for an entity.

```php
BusinessOrchestration::eventSourcing()->getEventCount(
    string $entityClass,
    int|string $entityId
): int
```

### getEventsByName

Get events of a specific type.

```php
BusinessOrchestration::eventSourcing()->getEventsByName(
    string $entityClass,
    string $eventName,
    array $filters = []
): Collection
```

### replayEvents

Rebuild entity state from events.

```php
BusinessOrchestration::eventSourcing()->replayEvents(
    string $entityClass,
    int|string $entityId,
    \DateTime $upTo = null
): Model
```

**Parameters:**
- `$entityClass` - Entity class name
- `$entityId` - Entity ID
- `$upTo` - Optional: replay only up to this date

**Returns:** Reconstructed entity with state at specified time

**Example:**
```php
// Get order state from one week ago
$weekAgo = now()->subWeek();
$pastOrder = BusinessOrchestration::eventSourcing()->replayEvents(
    Order::class,
    $order->id,
    $weekAgo
);

echo $pastOrder->status;  // Status from a week ago
```

### getTimeline

Get chronological event timeline.

```php
BusinessOrchestration::eventSourcing()->getTimeline(
    string $entityClass,
    int|string $entityId
): Collection
```

**Returns:** Events ordered by creation time with formatted descriptions

**Example:**
```php
$timeline = BusinessOrchestration::eventSourcing()->getTimeline(
    Order::class,
    $order->id
);

foreach ($timeline as $event) {
    echo "{$event->created_at}: {$event->event_name}";
}
```

### getAuditTrail

Get formatted audit trail for display.

```php
BusinessOrchestration::eventSourcing()->getAuditTrail(
    string $entityClass,
    int|string $entityId,
    int $limit = 50
): Collection
```

**Example:**
```php
$trail = BusinessOrchestration::eventSourcing()->getAuditTrail(Order::class, $order->id);

// Each item has:
// - timestamp
// - event_name
// - user_name (if available)
// - description
// - changes (if applicable)
```

## Event Object

### Properties

```php
$event->id                      // int: Event ID
$event->entity_class            // string: Entity class
$event->entity_id               // int: Entity ID
$event->event_name              // string: Event name
$event->data                    // array: Event data
$event->metadata                // array: Metadata
$event->user_id                 // int|null: User who triggered event
$event->ip_address              // string|null: IP address
$event->user_agent              // string|null: Browser info
$event->created_at              // DateTime: Event timestamp
```

## Event Sourcing Patterns

### Complete Audit Trail

```php
// In model boot
protected static function booted()
{
    static::created(function ($model) {
        BusinessOrchestration::eventSourcing()->storeEvent(
            'Created',
            static::class,
            $model->id,
            $model->toArray(),
            ['user_id' => auth()->id()]
        );
    });

    static::updated(function ($model) {
        BusinessOrchestration::eventSourcing()->storeEvent(
            'Updated',
            static::class,
            $model->id,
            ['changes' => $model->getChanges()],
            ['user_id' => auth()->id()]
        );
    });

    static::deleted(function ($model) {
        BusinessOrchestration::eventSourcing()->storeEvent(
            'Deleted',
            static::class,
            $model->id,
            ['original' => $model->getOriginal()],
            ['user_id' => auth()->id()]
        );
    });
}
```

### Time Travel / State Reconstruction

```php
// Get state at any point in time
$order = Order::find(1);

// Current state
echo $order->status;  // 'completed'

// State from yesterday
$yesterday = BusinessOrchestration::eventSourcing()->replayEvents(
    Order::class,
    1,
    now()->subDay()
);
echo $yesterday->status;  // Maybe 'shipped'
```

### Compliance & Audit Reports

```php
$auditTrail = BusinessOrchestration::eventSourcing()->getAuditTrail(
    Invoice::class,
    $invoice->id
);

// Generate audit report
$report = $auditTrail->map(function ($event) {
    return [
        'timestamp' => $event->created_at->format('Y-m-d H:i:s'),
        'action' => $event->event_name,
        'user' => $event->user_name ?? 'System',
        'details' => json_encode($event->data),
    ];
});
```

## Configuration

Configure in `config/business-orchestration.php`:

```php
'event_sourcing' => [
    'driver' => 'database',
    'store' => 'events',
    'history' => [
        'enabled' => true,
        'retention_days' => 2555,  // ~7 years
    ],
    'snapshots' => [
        'enabled' => false,
        'frequency' => 100,  // Every 100 events
    ],
],
```

## Events

```php
Event::listen('event-sourcing:event_stored', function ($event) {
    Log::info("Event stored: {$event->event_name}");
});

Event::listen('event-sourcing:replaying', function ($entity, $eventCount) {
    Log::info("Replaying {$eventCount} events");
});
```

## Advanced Features

### Event Snapshots

```php
// Automatically create snapshots every N events
config(['business-orchestration.event_sourcing.snapshots.enabled' => true]);
config(['business-orchestration.event_sourcing.snapshots.frequency' => 100]);

// Replay from snapshot if available (faster)
$order = BusinessOrchestration::eventSourcing()->replayEvents(
    Order::class,
    1
);
```

### Custom Event Handlers

```php
// Listen to specific event types
Event::listen('event-sourcing:OrderCreated', function ($event) {
    // Send confirmation email
    Mail::to($event->data['customer_email'])->send(new OrderConfirmed());
});

// Or globally
Event::listen('event-sourcing:*', function ($eventName, $event) {
    Log::info("Event: {$eventName}", ['data' => $event->data]);
});
```

## Performance Optimization

### Pagination for Large Event Sets

```php
$page = 1;
$perPage = 100;

$events = BusinessOrchestration::eventSourcing()->getEvents(
    Order::class,
    $order->id,
    [
        'limit' => $perPage,
        'offset' => ($page - 1) * $perPage,
    ]
);
```

### Date Range Filtering

```php
$startDate = now()->subMonth();
$endDate = now();

$events = BusinessOrchestration::eventSourcing()->getEvents(
    Order::class,
    $order->id,
    [
        'after' => $startDate,
        'before' => $endDate,
    ]
);
```

## Next Steps

- [Event Sourcing Engine Documentation](/docs/event-sourcing-engine) - Detailed guide
- [Version Engine API](/docs/api-version-engine) - Snapshots and versions
- [API Reference](/docs/api-rule-engine) - Rule Engine API

---

**Need help?** [Open an issue](https://github.com/DIMITA/laravel-business-orchestration-engine/issues)
