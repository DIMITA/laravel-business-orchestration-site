# Error Handling

Comprehensive guide to handling errors in the Laravel Business Orchestration Engine, including retry logic, compensation, and recovery strategies.

## Exception Hierarchy

```text
OrchestrationException (base)
├── SagaException
│   ├── SagaStepFailedException
│   ├── CompensationFailedException
│   └── SagaTimeoutException
├── WorkflowException
│   ├── InvalidTransitionException
│   └── GuardFailedException
├── EventSourcingException
├── VersionException
├── RuleException
├── SyncException
└── DependencyException
```text

## Saga Error Handling

### Basic Error Handling

```php
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;
use Dimita\BusinessOrchestration\Exceptions\SagaException;

try {
    $saga = BusinessOrchestration::saga()->startSaga('OrderProcessing', $steps, $data);

    if ($saga->status === 'completed') {
        return response()->json(['success' => true]);
    }

} catch (SagaException $e) {
    Log::error('Saga failed', [
        'message' => $e->getMessage(),
        'saga_id' => $e->getSagaId(),
        'failed_step' => $e->getFailedStep(),
    ]);

    return response()->json(['error' => $e->getMessage()], 422);
}
```text

### Step-Level Error Handling

```php
class PaymentStep implements SagaStepInterface
{
    public function execute(array $data): array
    {
        try {
            $payment = PaymentGateway::charge($data);

            return array_merge($data, ['payment_id' => $payment->id]);

        } catch (PaymentGatewayException $e) {
            // Log specific error
            Log::error('Payment gateway error', [
                'order_id' => $data['order_id'],
                'error' => $e->getMessage(),
            ]);

            // Rethrow for saga to handle
            throw new \Exception('Payment failed: ' . $e->getMessage());
        }
    }

    public function compensate(array $data): void
    {
        try {
            if (isset($data['payment_id'])) {
                PaymentGateway::refund($data['payment_id']);
            }
        } catch (\Exception $e) {
            // Log compensation failure
            Log::critical('Compensation failed', [
                'payment_id' => $data['payment_id'],
                'error' => $e->getMessage(),
            ]);

            // Queue for manual review
            ManualReviewJob::dispatch($data);
        }
    }
}
```text

## Retry Logic

### Automatic Retries

```php
// Configure retry policy
config([
    'business-orchestration.saga.retry_policy' => [
        'max_attempts' => 3,
        'backoff' => 'exponential',
        'initial_delay' => 1000, // 1 second
        'max_delay' => 60000, // 1 minute
    ],
]);

// Custom retry for specific saga
$saga = BusinessOrchestration::saga()
    ->setRetryPolicy([
        'max_attempts' => 5,
        'backoff' => 'linear',
    ])
    ->startSaga('CriticalOperation', $steps, $data);
```text

### Custom Retry Logic

```php
class RetryableStep implements SagaStepInterface
{
    protected $maxRetries = 3;
    protected $retryDelay = 1000; // ms

    public function execute(array $data): array
    {
        $attempts = 0;

        while ($attempts < $this->maxRetries) {
            try {
                return $this->performOperation($data);

            } catch (\Exception $e) {
                $attempts++;

                if ($attempts >= $this->maxRetries) {
                    throw $e;
                }

                // Wait before retry
                usleep($this->retryDelay * 1000 * $attempts);
            }
        }
    }
}
```text

## Compensation Strategies

### Idempotent Compensation

```php
class IdempotentCompensation implements SagaStepInterface
{
    public function compensate(array $data): void
    {
        // Check if already compensated
        $payment = Payment::find($data['payment_id']);

        if ($payment && $payment->status !== 'refunded') {
            PaymentGateway::refund($payment->id);
            $payment->update(['status' => 'refunded']);
        }
    }
}
```text

### Multi-Level Compensation

```php
class ComplexCompensation implements SagaStepInterface
{
    public function compensate(array $data): void
    {
        try {
            // Primary compensation
            $this->refundPayment($data['payment_id']);

        } catch (RefundException $e) {
            // Secondary compensation
            $this->queueManualRefund($data['payment_id']);

        } catch (\Exception $e) {
            // Ultimate fallback
            $this->notifyAdministrator($data, $e);
        }
    }
}
```text

## Crash Recovery

### Automatic Recovery

```php
// Enable crash recovery
config(['business-orchestration.saga.crash_recovery.enabled' => true]);

// Run recovery command
php artisan orchestration:recover-sagas

// Or programmatically
$recovered = BusinessOrchestration::saga()->recoverCrashedSagas();

foreach ($recovered as $saga) {
    Log::info('Recovered saga', ['saga_id' => $saga->id]);
}
```text

### Manual Recovery

```php
class SagaRecoveryService
{
    public function recoverSaga($sagaId)
    {
        $saga = BusinessOrchestration::saga()->getSaga($sagaId);

        if ($saga->status === 'running' && $this->isCrashed($saga)) {
            // Determine recovery strategy
            if ($this->canResume($saga)) {
                return $this->resumeSaga($saga);
            } else {
                return $this->compensateSaga($saga);
            }
        }
    }

    protected function isCrashed($saga)
    {
        // Check if saga has been running too long
        return $saga->updated_at->diffInMinutes(now()) > 10;
    }
}
```text

## Workflow Error Handling

### Transition Failures

```php
use Dimita\BusinessOrchestration\Exceptions\InvalidTransitionException;

try {
    $success = BusinessOrchestration::workflow()->transition($workflow->id, 'approve');

} catch (InvalidTransitionException $e) {
    Log::warning('Invalid transition attempted', [
        'workflow_id' => $workflow->id,
        'transition' => 'approve',
        'current_state' => $workflow->current_state,
    ]);

    return response()->json([
        'error' => 'Cannot approve from current state',
        'current_state' => $workflow->current_state,
    ], 422);
}
```text

### Guard Failures

```php
$canTransition = BusinessOrchestration::workflow()
    ->canTransition($workflow->id, 'approve');

if (!$canTransition) {
    // Check why guard failed
    $guard = $this->getGuard($workflow, 'approve');

    Log::info('Guard failed', [
        'workflow_id' => $workflow->id,
        'guard' => $guard,
        'user_id' => auth()->id(),
    ]);

    return response()->json([
        'error' => 'You do not have permission to approve',
    ], 403);
}
```text

## Logging Best Practices

### Structured Logging

```php
Log::error('Saga failed', [
    'saga_id' => $saga->id,
    'saga_name' => $saga->name,
    'failed_step' => $saga->failed_step,
    'error_message' => $saga->error_message,
    'data' => $saga->data,
    'user_id' => auth()->id(),
    'ip_address' => request()->ip(),
    'timestamp' => now(),
]);
```text

### Log Levels

```php
// Debug - Development information
Log::debug('Saga step started', ['step' => 'validate']);

// Info - General information
Log::info('Saga completed', ['saga_id' => $saga->id]);

// Warning - Unusual but handled
Log::warning('Retry attempt', ['attempt' => 2, 'max' => 3]);

// Error - Error that was handled
Log::error('Step failed', ['error' => $e->getMessage()]);

// Critical - Requires immediate attention
Log::critical('Compensation failed', ['saga_id' => $saga->id]);
```text

## Monitoring and Alerts

### Failed Saga Monitoring

```php
class SagaMonitor
{
    public function checkFailedSagas()
    {
        $failed = DB::table('sagas')
            ->where('status', 'failed')
            ->where('created_at', '>', now()->subHour())
            ->get();

        if ($failed->count() > 10) {
            // Alert administrators
            Notification::route('slack', config('services.slack.webhook'))
                ->notify(new HighFailureRate($failed->count()));
        }
    }
}
```text

### Performance Monitoring

```php
class SagaPerformanceMonitor
{
    public function monitorSagaPerformance()
    {
        $slowSagas = DB::table('sagas')
            ->whereRaw('TIMESTAMPDIFF(SECOND, created_at, updated_at) > 300')
            ->where('created_at', '>', now()->subDay())
            ->get();

        foreach ($slowSagas as $saga) {
            Log::warning('Slow saga detected', [
                'saga_id' => $saga->id,
                'duration' => now()->diffInSeconds($saga->created_at),
            ]);
        }
    }
}
```text

## Error Recovery Patterns

### Circuit Breaker

```php
class CircuitBreaker
{
    protected $threshold = 5;
    protected $timeout = 60; // seconds

    public function execute(callable $operation)
    {
        if ($this->isOpen()) {
            throw new \Exception('Circuit breaker is open');
        }

        try {
            $result = $operation();
            $this->recordSuccess();
            return $result;

        } catch (\Exception $e) {
            $this->recordFailure();
            throw $e;
        }
    }

    protected function isOpen()
    {
        $failures = Cache::get('circuit_breaker_failures', 0);
        return $failures >= $this->threshold;
    }
}
```text

### Fallback Strategy

```php
class FallbackStep implements SagaStepInterface
{
    public function execute(array $data): array
    {
        try {
            // Primary operation
            return $this->primaryOperation($data);

        } catch (\Exception $e) {
            // Fallback operation
            Log::warning('Using fallback', ['error' => $e->getMessage()]);
            return $this->fallbackOperation($data);
        }
    }
}
```text

## Next Steps

- [Async Processing](/docs/async-processing) - Background processing
- [Performance Optimization](/docs/performance-optimization) - Optimize performance
- [Best Practices](/docs/best-practices) - Production tips

---

**Need help?** [Open an issue](https://github.com/DIMITA/laravel-business-orchestration-engine/issues)
