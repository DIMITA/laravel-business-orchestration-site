# Best Practices

Production-ready best practices for using the Laravel Business Orchestration Engine effectively and efficiently.

## General Best Practices

### 1. Use Environment-Specific Configuration

```php
// Development
config(['business-orchestration.driver' => 'database']);
config(['business-orchestration.saga.async_execution' => false]);

// Production
config(['business-orchestration.driver' => 'redis']);
config(['business-orchestration.saga.async_execution' => true]);
```

### 2. Enable Caching

```php
config([
    'business-orchestration.cache.enabled' => true,
    'business-orchestration.cache.store' => 'redis',
    'business-orchestration.rule.cache_compiled_rules' => true,
]);
```

### 3. Use Dependency Injection

```php
// Good
class OrderService
{
    public function __construct(
        protected SagaEngine $saga,
        protected WorkflowEngine $workflow
    ) {}
}

// Register in service provider
$this->app->bind(SagaEngine::class, function ($app) {
    return $app['business-orchestration']->saga();
});
```

## Saga Best Practices

### 1. Keep Steps Idempotent

```php
class ChargePaymentStep implements SagaStepInterface
{
    public function execute(array $data): array
    {
        // Check if already processed
        $existing = Payment::where('order_id', $data['order_id'])
            ->where('status', 'completed')
            ->first();

        if ($existing) {
            return array_merge($data, ['payment_id' => $existing->id]);
        }

        // Process payment
        $payment = PaymentGateway::charge(...);

        return array_merge($data, ['payment_id' => $payment->id]);
    }
}
```

### 2. Implement Robust Compensation

```php
public function compensate(array $data): void
{
    try {
        // Primary compensation
        $this->refundPayment($data['payment_id']);
    } catch (\Exception $e) {
        // Log and queue for manual review
        Log::critical('Compensation failed', [
            'payment_id' => $data['payment_id'],
            'error' => $e->getMessage(),
        ]);

        ManualReviewJob::dispatch($data);
    }
}
```

### 3. Use Descriptive Step Names

```php
// Good
$steps = [
    'validate_inventory' => ValidateInventoryStep::class,
    'charge_payment' => ChargePaymentStep::class,
    'create_shipment' => CreateShipmentStep::class,
];

// Bad
$steps = [
    'step1' => Step1::class,
    'step2' => Step2::class,
];
```

### 4. Handle Timeouts

```php
config(['business-orchestration.saga.timeout' => 300]); // 5 minutes

if ($saga->status === 'timeout') {
    Log::error('Saga timeout', ['saga_id' => $saga->id]);
    // Handle timeout
}
```

## Workflow Best Practices

### 1. Implement Guards

```php
'transitions' => [
    'approve' => [
        'from' => 'pending',
        'to' => 'approved',
        'guard' => function ($workflow, $data) {
            return auth()->user()->hasRole('approver')
                && Entity::find($data['entity_id'])->isValid();
        },
    ],
]
```

### 2. Use Callbacks for Side Effects

```php
'transitions' => [
    'approve' => [
        'from' => 'pending',
        'to' => 'approved',
        'after' => function ($workflow, $data) {
            $entity = Entity::find($data['entity_id']);
            $entity->update(['approved_at' => now()]);

            Notification::send($entity->user, new ApprovedNotification());
        },
    ],
]
```

### 3. Log State Changes

```php
'after' => function ($workflow, $data) {
    Log::info('State changed', [
        'workflow_id' => $workflow->id,
        'from' => $workflow->previous_state,
        'to' => $workflow->current_state,
        'user_id' => auth()->id(),
    ]);
}
```

## Event Sourcing Best Practices

### 1. Use Descriptive Event Names

```php
// Good
BusinessOrchestration::eventSourcing()->storeEvent(
    'OrderPaymentReceived',
    Order::class,
    $order->id,
    $data
);

// Bad
BusinessOrchestration::eventSourcing()->storeEvent(
    'Update',
    Order::class,
    $order->id,
    $data
);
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
    ],
    [
        'user_id' => auth()->id(),
        'ip_address' => request()->ip(),
    ]
);
```

### 3. Never Modify Past Events

```php
// Don't modify events
// Instead, create compensating events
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

### 4. Use Snapshots for Performance

```php
config([
    'business-orchestration.event_sourcing.snapshot_enabled' => true,
    'business-orchestration.event_sourcing.snapshot_frequency' => 100,
]);
```

## Version Engine Best Practices

### 1. Version Before Critical Changes

```php
public function updateOrder(Order $order, array $data)
{
    // Create version before update
    BusinessOrchestration::version()->createVersion(
        $order,
        'Before bulk update',
        ['user_id' => auth()->id()]
    );

    $order->update($data);
}
```

### 2. Use Descriptive Comments

```php
BusinessOrchestration::version()->createVersion(
    $document,
    'Customer requested address change from NY to CA',
    ['user_id' => auth()->id()]
);
```

### 3. Limit Version History

```php
config(['business-orchestration.version.max_versions' => 100]);

// Cleanup old versions
BusinessOrchestration::version()->cleanupOldVersions($model, 50);
```

## Performance Best Practices

### 1. Use Appropriate Storage Driver

```php
// Development: Database
config(['business-orchestration.driver' => 'database']);

// Production: Redis for speed
config(['business-orchestration.driver' => 'redis']);

// Heavy async: Queue
config(['business-orchestration.driver' => 'queue']);
```

### 2. Enable Async Processing

```php
config(['business-orchestration.saga.async_execution' => true]);
```

### 3. Add Database Indexes

```sql
CREATE INDEX idx_sagas_status ON sagas(status);
CREATE INDEX idx_workflows_entity ON workflows(entity_type, entity_id);
CREATE INDEX idx_events_entity ON event_store(entity_type, entity_id);
```

### 4. Use Eager Loading

```php
// Good
$sagas = Saga::with(['steps', 'transitions'])->get();

// Bad: N+1 problem
$sagas = Saga::all();
foreach ($sagas as $saga) {
    $steps = $saga->steps; // Separate query each time
}
```

## Security Best Practices

### 1. Validate Inputs

```php
class ValidateOrderStep implements SagaStepInterface
{
    public function execute(array $data): array
    {
        validator($data, [
            'order_id' => 'required|exists:orders,id',
            'amount' => 'required|numeric|min:0',
        ])->validate();

        // Continue processing
    }
}
```

### 2. Use Authorization

```php
'guard' => function ($workflow, $data) {
    return auth()->user()->can('approve', Entity::find($data['entity_id']));
}
```

### 3. Encrypt Sensitive Data

```php
config(['business-orchestration.event_sourcing.encrypt_events' => true]);
```

### 4. Exclude Sensitive Attributes

```php
config(['business-orchestration.version.excluded_attributes' => [
    'password',
    'remember_token',
    'api_token',
    'credit_card',
]]);
```

## Error Handling Best Practices

### 1. Use Specific Exceptions

```php
try {
    $saga = BusinessOrchestration::saga()->startSaga(...);
} catch (SagaStepFailedException $e) {
    // Handle step failure
} catch (SagaTimeoutException $e) {
    // Handle timeout
} catch (SagaException $e) {
    // Handle general saga error
}
```

### 2. Implement Retry Logic

```php
config([
    'business-orchestration.saga.retry_policy' => [
        'max_attempts' => 3,
        'backoff' => 'exponential',
    ],
]);
```

### 3. Enable Crash Recovery

```php
config(['business-orchestration.saga.crash_recovery.enabled' => true]);
```

### 4. Monitor Failed Operations

```php
$failedSagas = DB::table('sagas')
    ->where('status', 'failed')
    ->where('created_at', '>', now()->subHour())
    ->get();

if ($failedSagas->count() > 10) {
    // Alert administrators
}
```

## Testing Best Practices

### 1. Test Saga Steps Independently

```php
public function test_payment_step_executes_successfully()
{
    $step = new ChargePaymentStep();
    $result = $step->execute(['order_id' => 1, 'amount' => 100]);

    $this->assertArrayHasKey('payment_id', $result);
}
```

### 2. Test Compensation Logic

```php
public function test_payment_step_compensates()
{
    $payment = Payment::factory()->create();
    $step = new ChargePaymentStep();

    $step->compensate(['payment_id' => $payment->id]);

    $this->assertDatabaseHas('payments', [
        'id' => $payment->id,
        'status' => 'refunded',
    ]);
}
```

### 3. Test Complete Workflows

```php
public function test_order_processing_saga()
{
    $order = Order::factory()->create();

    $saga = BusinessOrchestration::saga()->startSaga(
        'OrderProcessing',
        $this->getSteps(),
        ['order_id' => $order->id]
    );

    $this->assertEquals('completed', $saga->status);
}
```

## Monitoring Best Practices

### 1. Track Metrics

```php
Metrics::increment('saga.started', ['name' => $saga->name]);
Metrics::timing('saga.duration', $duration);
Metrics::gauge('saga.active', $activeCount);
```

### 2. Implement Health Checks

```php
Route::get('/health/orchestration', function () {
    $health = [
        'database' => DB::connection()->getPdo() ? 'ok' : 'failed',
        'redis' => Redis::ping() ? 'ok' : 'failed',
        'queues' => Queue::size() < 1000 ? 'ok' : 'degraded',
    ];

    $status = collect($health)->every(fn($v) => $v === 'ok') ? 200 : 503;

    return response()->json($health, $status);
});
```

### 3. Set Up Alerts

```php
if ($saga->status === 'failed') {
    Notification::route('slack', config('services.slack.webhook'))
        ->notify(new SagaFailedNotification($saga));
}
```

## Documentation Best Practices

### 1. Document Complex Logic

```php
/**
 * Process order with inventory validation, payment, and shipping.
 *
 * This saga handles the complete order processing workflow:
 * 1. Validates inventory availability
 * 2. Charges payment via gateway
 * 3. Creates shipment with carrier
 * 4. Sends confirmation email
 *
 * Compensation: Refunds payment and restores inventory on failure
 *
 * @param Order $order
 * @return Saga
 */
public function processOrder(Order $order): Saga
{
    // Implementation
}
```

### 2. Document Configuration

```php
// config/business-orchestration.php

'saga' => [
    // Enable automatic compensation when a step fails
    'auto_compensation' => true,

    // Maximum saga execution time in seconds (5 minutes)
    'timeout' => 300,

    // Retry policy for failed steps
    'retry_policy' => [
        'max_attempts' => 3,
        'backoff' => 'exponential',
    ],
],
```

## Production Checklist

- [ ] Enable Redis caching
- [ ] Configure queue workers
- [ ] Add database indexes
- [ ] Enable compression
- [ ] Set up monitoring
- [ ] Configure error tracking (Sentry, etc.)
- [ ] Optimize timeouts
- [ ] Use async processing
- [ ] Enable crash recovery
- [ ] Set up log rotation
- [ ] Configure backups
- [ ] Implement health checks
- [ ] Set up alerts
- [ ] Document critical workflows
- [ ] Test failure scenarios
- [ ] Plan capacity scaling

## Next Steps

- [Performance Optimization](/docs/performance-optimization) - Optimize performance
- [Error Handling](/docs/error-handling) - Handle failures
- [Testing](/docs/testing) - Testing strategies

---

**Need help?** [Open an issue](https://github.com/DIMITA/laravel-business-orchestration-engine/issues)
