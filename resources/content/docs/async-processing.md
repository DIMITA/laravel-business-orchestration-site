# Async Processing

Learn how to leverage Laravel queues for asynchronous saga execution, improving performance and user experience.

## Overview

Async processing allows long-running sagas to execute in the background without blocking the user interface.

## Configuration

### Enable Async Execution

```php
// config/business-orchestration.php
'saga' => [
    'async_execution' => env('SAGA_ASYNC_ENABLED', false),
],

// .env
SAGA_ASYNC_ENABLED=true
QUEUE_CONNECTION=redis
```

### Queue Configuration

```php
// config/queue.php
'connections' => [
    'redis' => [
        'driver' => 'redis',
        'connection' => 'default',
        'queue' => env('REDIS_QUEUE', 'default'),
        'retry_after' => 90,
        'block_for' => null,
    ],
],
```

## Usage

### Async Saga Execution

```php
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

// Enable async for this saga
config(['business-orchestration.saga.async_execution' => true]);

$saga = BusinessOrchestration::saga()->startSaga(
    'OrderProcessing',
    $steps,
    ['order_id' => $order->id]
);

// Returns immediately with status 'pending'
// Actual execution happens in queue

// Check status later
$saga = BusinessOrchestration::saga()->getSaga($saga->id);
if ($saga->status === 'completed') {
    // Process results
}
```

### Monitoring Async Sagas

```php
// Check saga status
$saga = BusinessOrchestration::saga()->getSaga($sagaId);

switch ($saga->status) {
    case 'pending':
        return 'Queued for processing';
    case 'running':
        return 'Currently processing';
    case 'completed':
        return 'Completed successfully';
    case 'failed':
        return 'Failed: ' . $saga->error_message;
}
```

### Queue Workers

```bash
# Start queue worker
php artisan queue:work redis --queue=orchestration --tries=3

# Multiple workers
php artisan queue:work redis --queue=orchestration --tries=3 &
php artisan queue:work redis --queue=orchestration --tries=3 &
php artisan queue:work redis --queue=orchestration --tries=3 &
```

## Supervisor Configuration

```ini
[program:orchestration-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/artisan queue:work redis --queue=orchestration --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
numprocs=4
user=www-data
redirect_stderr=true
stdout_logfile=/path/to/storage/logs/worker.log
stopwaitsecs=3600
```

## Real-World Examples

### Long-Running Order Processing

```php
class OrderService
{
    public function processOrder(Order $order)
    {
        // Enable async
        config(['business-orchestration.saga.async_execution' => true]);

        $saga = BusinessOrchestration::saga()->startSaga(
            'OrderProcessing',
            [
                'validate' => ValidateOrderStep::class,
                'charge' => ChargePaymentStep::class,
                'fulfill' => FulfillOrderStep::class,
                'ship' => ShipOrderStep::class,
                'notify' => NotifyCustomerStep::class,
            ],
            ['order_id' => $order->id]
        );

        // Return immediately
        return response()->json([
            'message' => 'Order is being processed',
            'saga_id' => $saga->id,
            'status_url' => route('saga.status', $saga->id),
        ]);
    }

    public function checkStatus($sagaId)
    {
        $saga = BusinessOrchestration::saga()->getSaga($sagaId);

        return response()->json([
            'status' => $saga->status,
            'current_step' => $saga->current_step,
            'completed_steps' => $saga->completed_steps,
        ]);
    }
}
```

### Real-Time Status Updates

```php
// Using Laravel Echo and broadcasting
class SagaProgressBroadcaster
{
    public function broadcastProgress($saga)
    {
        broadcast(new SagaProgressUpdated($saga))->toOthers();
    }
}

// In your frontend
Echo.channel('saga.' + sagaId)
    .listen('SagaProgressUpdated', (e) => {
        console.log('Progress:', e.saga.current_step);
    });
```

## Best Practices

### 1. Use Appropriate Queue Connections

```php
// High priority
dispatch(new CriticalSaga($data))->onQueue('high');

// Normal priority
dispatch(new RegularSaga($data))->onQueue('default');

// Low priority
dispatch(new BatchSaga($data))->onQueue('low');
```

### 2. Implement Timeout Handling

```php
config(['business-orchestration.saga.timeout' => 600]); // 10 minutes

if ($saga->status === 'timeout') {
    // Handle timeout
    Log::error('Saga timeout', ['saga_id' => $saga->id]);
}
```

### 3. Monitor Failed Jobs

```bash
# Check failed jobs
php artisan queue:failed

# Retry failed jobs
php artisan queue:retry all
```

## Next Steps

- [Error Handling](/docs/error-handling) - Handle failures
- [Performance Optimization](/docs/performance-optimization) - Optimize performance
- [Best Practices](/docs/best-practices) - Production tips

---

**Need help?** [Open an issue](https://github.com/DIMITA/laravel-business-orchestration-engine/issues)
