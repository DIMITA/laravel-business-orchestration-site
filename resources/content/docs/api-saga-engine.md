# Saga Engine API Reference

Complete API documentation for the Saga Engine.

## Overview

The Saga Engine provides methods for managing distributed transactions with automatic compensation on failure.

## API Methods

### startSaga

Start a new saga execution.

```php
BusinessOrchestration::saga()->startSaga(
    string $name,
    array $steps,
    array $data = [],
    array $options = []
): SagaInstance
```

**Parameters:**
- `$name` - Saga name for identification
- `$steps` - Array of step name => class mappings
- `$data` - Initial data passed to steps
- `$options` - Configuration options

**Returns:** SagaInstance object

**Example:**
```php
$saga = BusinessOrchestration::saga()->startSaga(
    'OrderProcessing',
    [
        'validate' => ValidateOrderStep::class,
        'charge' => ChargePaymentStep::class,
        'ship' => ShipOrderStep::class,
    ],
    ['order_id' => $order->id]
);
```

### getSaga

Retrieve a saga by ID.

```php
BusinessOrchestration::saga()->getSaga(string $sagaId): SagaInstance|null
```

**Parameters:**
- `$sagaId` - The saga ID

**Returns:** SagaInstance or null if not found

**Example:**
```php
$saga = BusinessOrchestration::saga()->getSaga('saga-123');

echo $saga->status;           // 'completed'
echo $saga->current_step;     // 'ship'
echo $saga->completed_steps;  // ['validate', 'charge', 'ship']
```

### setSaga

Update saga state (internal use).

```php
BusinessOrchestration::saga()->setSaga(string $sagaId, array $data): void
```

### setRetryPolicy

Configure retry behavior.

```php
BusinessOrchestration::saga()->setRetryPolicy(array $policy): self
```

**Policy Options:**
- `max_attempts` - Maximum retry attempts (default: 3)
- `backoff` - Strategy: 'linear', 'exponential', 'fixed'
- `initial_delay` - Initial delay in milliseconds
- `max_delay` - Maximum delay in milliseconds

**Example:**
```php
$saga = BusinessOrchestration::saga()
    ->setRetryPolicy([
        'max_attempts' => 5,
        'backoff' => 'exponential',
        'initial_delay' => 1000,
        'max_delay' => 60000,
    ])
    ->startSaga('OrderProcessing', $steps, $data);
```

### setTimeout

Set saga execution timeout.

```php
BusinessOrchestration::saga()->setTimeout(int $seconds): self
```

**Parameters:**
- `$seconds` - Timeout in seconds

**Example:**
```php
$saga = BusinessOrchestration::saga()
    ->setTimeout(300)  // 5 minutes
    ->startSaga('LongRunning', $steps, $data);
```

### recoverCrashedSagas

Recover sagas that crashed.

```php
BusinessOrchestration::saga()->recoverCrashedSagas(): Collection
```

**Returns:** Collection of recovered SagaInstance objects

**Example:**
```php
$recovered = BusinessOrchestration::saga()->recoverCrashedSagas();

foreach ($recovered as $saga) {
    Log::info("Recovered saga {$saga->id}");
}
```

### listSagas

List all sagas with optional filtering.

```php
BusinessOrchestration::saga()->listSagas(
    array $filters = [],
    int $limit = 50,
    int $offset = 0
): Collection
```

**Filter Options:**
- `status` - Filter by status
- `name` - Filter by saga name
- `entity_type` - Filter by entity type
- `entity_id` - Filter by entity ID

**Example:**
```php
$failed = BusinessOrchestration::saga()->listSagas([
    'status' => 'failed',
    'name' => 'OrderProcessing',
]);

$completed = BusinessOrchestration::saga()->listSagas(
    ['status' => 'completed'],
    100,
    0
);
```

## SagaInstance Object

### Properties

```php
$saga->id                  // string: Unique saga ID
$saga->name                // string: Saga name
$saga->status              // string: current status
$saga->current_step        // string: current step name
$saga->completed_steps     // array: completed step names
$saga->failed_step         // string: step that failed
$saga->error_message       // string: error message if failed
$saga->data                // array: saga data
$saga->started_at          // DateTime: start time
$saga->completed_at        // DateTime: completion time
$saga->created_at          // DateTime: creation time
$saga->updated_at          // DateTime: last update time
```

### Status Values

- `pending` - Waiting to start
- `running` - Currently executing
- `completed` - All steps completed successfully
- `failed` - A step failed
- `compensating` - Running compensation
- `compensated` - Compensation complete
- `timeout` - Execution timed out
- `recovered` - Recovered from crash

## Configuration

Configure sagas in `config/business-orchestration.php`:

```php
'saga' => [
    'driver' => 'database',
    'async_execution' => false,
    'timeout' => 300,
    'retry_policy' => [
        'max_attempts' => 3,
        'backoff' => 'exponential',
        'initial_delay' => 1000,
        'max_delay' => 60000,
    ],
    'crash_recovery' => [
        'enabled' => true,
        'check_interval' => 300,
    ],
    'middleware' => [],
],
```

## Events

Sagas dispatch events:

```php
// Before saga starts
Event::listen('saga:starting', function ($saga) {
    Log::info("Saga {$saga->id} starting");
});

// After step completes
Event::listen('saga:step_completed', function ($saga, $step) {
    Log::info("Step {$step} completed");
});

// On saga completion
Event::listen('saga:completed', function ($saga) {
    Log::info("Saga {$saga->id} completed");
});

// On step failure
Event::listen('saga:step_failed', function ($saga, $step, $error) {
    Log::error("Step {$step} failed: {$error}");
});

// On saga failure
Event::listen('saga:failed', function ($saga) {
    Log::error("Saga {$saga->id} failed");
});

// During compensation
Event::listen('saga:compensating', function ($saga) {
    Log::info("Saga {$saga->id} compensating");
});
```

## Error Handling

```php
try {
    $saga = BusinessOrchestration::saga()->startSaga(
        'OrderProcessing',
        $steps,
        $data
    );

    if ($saga->status === 'failed') {
        Log::error('Saga failed', [
            'saga_id' => $saga->id,
            'failed_step' => $saga->failed_step,
            'error' => $saga->error_message,
        ]);
    }
} catch (SagaException $e) {
    // Handle saga-specific errors
    Log::error('Saga exception: ' . $e->getMessage());
} catch (\Exception $e) {
    // Handle other errors
    Log::error('Unexpected error: ' . $e->getMessage());
}
```

## Advanced Usage

### Async Execution

```php
config(['business-orchestration.saga.async_execution' => true]);

$saga = BusinessOrchestration::saga()->startSaga(
    'LongRunning',
    $steps,
    $data
);

// Returns immediately with status 'pending'
// Steps run asynchronously
```

### Custom Middleware

```php
class SagaLogger
{
    public function handle($saga, $next)
    {
        Log::info('Saga started', ['saga_id' => $saga->id]);
        $result = $next($saga);
        Log::info('Saga completed', ['saga_id' => $saga->id, 'status' => $result->status]);
        return $result;
    }
}

// Register in config
'saga' => [
    'middleware' => [SagaLogger::class],
],
```

### Monitoring

```php
// Get saga statistics
$stats = [
    'total' => BusinessOrchestration::saga()->listSagas([], 1, 0)->count(),
    'completed' => BusinessOrchestration::saga()->listSagas(['status' => 'completed'], 1, 0)->count(),
    'failed' => BusinessOrchestration::saga()->listSagas(['status' => 'failed'], 1, 0)->count(),
    'pending' => BusinessOrchestration::saga()->listSagas(['status' => 'pending'], 1, 0)->count(),
];
```

## Next Steps

- [Saga Engine Documentation](/docs/saga-engine) - Detailed guide
- [Error Handling](/docs/error-handling) - Error handling patterns
- [API Reference](/docs/api-workflow-engine) - Workflow Engine API

---

**Need help?** [Open an issue](https://github.com/DIMITA/laravel-business-orchestration-engine/issues)
