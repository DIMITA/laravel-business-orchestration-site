# Saga Engine

The Saga Engine implements the Saga Pattern for managing distributed transactions across multiple services or steps with automatic compensation on failure.

## What is the Saga Pattern?

The Saga Pattern is a design pattern for managing long-running transactions and ensuring data consistency in distributed systems. Instead of a single ACID transaction, a saga breaks down the operation into a series of smaller steps, each with its own compensation logic.

### Key Concepts

- **Steps**: Individual units of work in a saga
- **Compensation**: Undo logic for each step when failures occur
- **Coordination**: Orchestration of step execution
- **State Management**: Tracking saga progress and status

## Basic Usage

### Creating Saga Steps

Each saga step implements the `SagaStepInterface`:

```php
namespace App\Sagas\Payment;

use Dimita\BusinessOrchestration\Contracts\SagaStepInterface;

class ChargeCustomerStep implements SagaStepInterface
{
    public function execute(array $data): array
    {
        $order = Order::findOrFail($data['order_id']);

        // Process payment
        $payment = PaymentGateway::charge([
            'amount' => $order->total,
            'customer_id' => $order->customer_id,
        ]);

        if (!$payment->successful) {
            throw new \Exception('Payment failed: ' . $payment->error);
        }

        // Return data for next step
        return array_merge($data, [
            'payment_id' => $payment->id,
            'transaction_id' => $payment->transaction_id,
        ]);
    }

    public function compensate(array $data): void
    {
        // Undo the payment
        if (isset($data['payment_id'])) {
            $payment = Payment::find($data['payment_id']);

            if ($payment && $payment->can_refund) {
                PaymentGateway::refund($payment->transaction_id);
                $payment->update(['status' => 'refunded']);
            }
        }

        // Update order status
        if (isset($data['order_id'])) {
            Order::find($data['order_id'])?->update(['status' => 'payment_failed']);
        }
    }
}
```

### Starting a Saga

```php
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

$saga = BusinessOrchestration::saga()->startSaga(
    'OrderProcessing',
    [
        'validate' => ValidateOrderStep::class,
        'charge' => ChargeCustomerStep::class,
        'reserve' => ReserveInventoryStep::class,
        'ship' => CreateShipmentStep::class,
        'notify' => NotifyCustomerStep::class,
    ],
    [
        'order_id' => $order->id,
        'customer_id' => $customer->id,
    ]
);

if ($saga->status === 'completed') {
    return response()->json(['success' => true, 'saga_id' => $saga->id]);
}

return response()->json(['success' => false, 'error' => $saga->error_message], 422);
```

## Saga Execution Flow

### Success Flow

```
1. Validate Order (execute) ✓
   ↓
2. Charge Customer (execute) ✓
   ↓
3. Reserve Inventory (execute) ✓
   ↓
4. Create Shipment (execute) ✓
   ↓
5. Notify Customer (execute) ✓
   ↓
Saga Completed
```

### Failure Flow with Compensation

```
1. Validate Order (execute) ✓
   ↓
2. Charge Customer (execute) ✓
   ↓
3. Reserve Inventory (execute) ✗ FAILED
   ↓
Compensation Started
   ↓
2. Charge Customer (compensate) ✓ Refund
   ↓
1. Validate Order (compensate) ✓ Reset
   ↓
Saga Failed
```

## Advanced Features

### Async Execution

Execute saga steps asynchronously via queues:

```php
// Enable async in configuration
config(['business-orchestration.saga.async_execution' => true]);

// Saga steps will run in queue
$saga = BusinessOrchestration::saga()->startSaga(
    'OrderProcessing',
    $steps,
    $data
);

// Returns immediately with status 'pending'
// Check status later
$saga = BusinessOrchestration::saga()->getSaga($saga->id);
```

### Retry Policy

Configure automatic retries for failed steps:

```php
// config/business-orchestration.php
'saga' => [
    'retry_policy' => [
        'max_attempts' => 3,
        'backoff' => 'exponential', // linear, exponential, fixed
        'initial_delay' => 1000, // ms
        'max_delay' => 60000, // 1 minute
    ],
],

// Custom retry for specific saga
$saga = BusinessOrchestration::saga()
    ->setRetryPolicy([
        'max_attempts' => 5,
        'backoff' => 'exponential',
    ])
    ->startSaga('CriticalOperation', $steps, $data);
```

### Timeout Management

Set timeouts to prevent hanging sagas:

```php
// Global timeout
config(['business-orchestration.saga.timeout' => 300]); // 5 minutes

// Per-saga timeout
$saga = BusinessOrchestration::saga()
    ->setTimeout(600) // 10 minutes
    ->startSaga('LongRunning', $steps, $data);
```

### Conditional Steps

Execute steps based on conditions:

```php
class ConditionalSaga
{
    public function execute(Order $order)
    {
        $steps = [
            'validate' => ValidateOrderStep::class,
            'charge' => ChargeCustomerStep::class,
        ];

        // Add international shipping if needed
        if ($order->isInternational()) {
            $steps['customs'] = CustomsDeclarationStep::class;
        }

        // Add gift wrapping if requested
        if ($order->hasGiftWrapping()) {
            $steps['gift_wrap'] = GiftWrapStep::class;
        }

        $steps['ship'] = CreateShipmentStep::class;

        return BusinessOrchestration::saga()->startSaga(
            'OrderProcessing',
            $steps,
            ['order_id' => $order->id]
        );
    }
}
```

### Parallel Steps

Execute independent steps in parallel:

```php
class ParallelShippingStep implements SagaStepInterface
{
    public function execute(array $data): array
    {
        $order = Order::findOrFail($data['order_id']);

        // Execute shipments in parallel
        $shipments = [];

        foreach ($order->items->groupBy('warehouse_id') as $warehouseId => $items) {
            $shipments[] = dispatch(new CreateShipmentJob($warehouseId, $items))->onQueue('shipments');
        }

        // Wait for all shipments
        $results = collect($shipments)->map(fn($job) => $job->get());

        return array_merge($data, ['shipments' => $results->toArray()]);
    }

    public function compensate(array $data): void
    {
        foreach ($data['shipments'] ?? [] as $shipment) {
            Shipment::find($shipment['id'])?->cancel();
        }
    }
}
```

### Saga State Inspection

Check saga state at any time:

```php
$saga = BusinessOrchestration::saga()->getSaga($sagaId);

// Check status
if ($saga->status === 'running') {
    // Still processing
}

// Get current step
$currentStep = $saga->current_step; // 'charge'

// Get completed steps
$completed = $saga->completed_steps; // ['validate', 'charge']

// Get failed step
if ($saga->status === 'failed') {
    $failedStep = $saga->failed_step;
    $error = $saga->error_message;
}

// Get saga data
$data = $saga->data;
```

### Crash Recovery

Automatically recover crashed sagas:

```php
// Enable crash recovery
config(['business-orchestration.saga.crash_recovery.enabled' => true]);

// Run recovery command
php artisan orchestration:recover-sagas

// Or programmatically
$recovered = BusinessOrchestration::saga()->recoverCrashedSagas();

foreach ($recovered as $saga) {
    Log::info("Recovered saga {$saga->id}");
}
```

## Saga Middleware

Add cross-cutting concerns to saga execution:

### Creating Middleware

```php
namespace App\Sagas\Middleware;

class SagaLogger
{
    public function handle($saga, $next)
    {
        Log::info('Saga started', [
            'saga_id' => $saga->id,
            'name' => $saga->name,
        ]);

        $result = $next($saga);

        Log::info('Saga completed', [
            'saga_id' => $saga->id,
            'status' => $result->status,
        ]);

        return $result;
    }
}

class SagaMetrics
{
    public function handle($saga, $next)
    {
        $start = microtime(true);

        $result = $next($saga);

        $duration = microtime(true) - $start;

        Metrics::record('saga.execution_time', $duration, [
            'saga_name' => $saga->name,
            'status' => $result->status,
        ]);

        return $result;
    }
}
```

### Registering Middleware

```php
// config/business-orchestration.php
'saga' => [
    'middleware' => [
        \App\Sagas\Middleware\SagaLogger::class,
        \App\Sagas\Middleware\SagaMetrics::class,
    ],
],
```

## Testing Sagas

### Unit Testing Steps

```php
namespace Tests\Unit\Sagas;

use Tests\TestCase;
use App\Sagas\Payment\ChargeCustomerStep;

class ChargeCustomerStepTest extends TestCase
{
    public function test_executes_payment_successfully()
    {
        $step = new ChargeCustomerStep();
        $order = Order::factory()->create(['total' => 100]);

        $result = $step->execute(['order_id' => $order->id]);

        $this->assertArrayHasKey('payment_id', $result);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'status' => 'completed',
        ]);
    }

    public function test_compensates_payment()
    {
        $payment = Payment::factory()->create();
        $step = new ChargeCustomerStep();

        $step->compensate([
            'payment_id' => $payment->id,
            'order_id' => $payment->order_id,
        ]);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'refunded',
        ]);
    }
}
```

### Integration Testing Sagas

```php
namespace Tests\Feature\Sagas;

use Tests\TestCase;
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

class OrderProcessingSagaTest extends TestCase
{
    public function test_successful_order_processing()
    {
        $order = Order::factory()->create();

        $saga = BusinessOrchestration::saga()->startSaga(
            'OrderProcessing',
            [
                'validate' => ValidateOrderStep::class,
                'charge' => ChargeCustomerStep::class,
                'ship' => CreateShipmentStep::class,
            ],
            ['order_id' => $order->id]
        );

        $this->assertEquals('completed', $saga->status);
        $this->assertCount(3, $saga->completed_steps);

        $order->refresh();
        $this->assertEquals('shipped', $order->status);
    }

    public function test_compensation_on_failure()
    {
        $order = Order::factory()->create(['inventory_available' => false]);

        $saga = BusinessOrchestration::saga()->startSaga(
            'OrderProcessing',
            [
                'validate' => ValidateOrderStep::class,
                'charge' => ChargeCustomerStep::class,
                'reserve' => ReserveInventoryStep::class, // Will fail
            ],
            ['order_id' => $order->id]
        );

        $this->assertEquals('failed', $saga->status);
        $this->assertEquals('reserve', $saga->failed_step);

        // Payment should be refunded
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'status' => 'refunded',
        ]);
    }
}
```

### Mocking Saga Steps

```php
public function test_with_mocked_payment()
{
    $mockStep = Mockery::mock(ChargeCustomerStep::class);
    $mockStep->shouldReceive('execute')
        ->once()
        ->andReturn(['payment_id' => 123]);

    $this->app->instance(ChargeCustomerStep::class, $mockStep);

    $saga = BusinessOrchestration::saga()->startSaga(
        'OrderProcessing',
        ['charge' => ChargeCustomerStep::class],
        ['order_id' => 1]
    );

    $this->assertEquals('completed', $saga->status);
}
```

## Real-World Examples

### E-Commerce Order Processing

```php
class OrderProcessingSaga
{
    public function process(Order $order)
    {
        return BusinessOrchestration::saga()->startSaga(
            'OrderProcessing',
            [
                'validate_order' => ValidateOrderStep::class,
                'validate_inventory' => ValidateInventoryStep::class,
                'charge_payment' => ChargePaymentStep::class,
                'reserve_inventory' => ReserveInventoryStep::class,
                'create_shipment' => CreateShipmentStep::class,
                'send_confirmation' => SendConfirmationStep::class,
                'update_analytics' => UpdateAnalyticsStep::class,
            ],
            [
                'order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'total' => $order->total,
            ]
        );
    }
}
```

### SaaS Subscription Provisioning

```php
class SubscriptionProvisioningSaga
{
    public function provision(Subscription $subscription)
    {
        return BusinessOrchestration::saga()->startSaga(
            'SubscriptionProvisioning',
            [
                'validate_plan' => ValidatePlanStep::class,
                'charge_initial' => ChargeInitialPaymentStep::class,
                'create_tenant' => CreateTenantStep::class,
                'setup_database' => SetupDatabaseStep::class,
                'configure_services' => ConfigureServicesStep::class,
                'send_welcome' => SendWelcomeEmailStep::class,
                'activate' => ActivateSubscriptionStep::class,
            ],
            [
                'subscription_id' => $subscription->id,
                'plan_id' => $subscription->plan_id,
                'user_id' => $subscription->user_id,
            ]
        );
    }
}
```

### Multi-Service Travel Booking

```php
class TravelBookingSaga
{
    public function book(TravelBooking $booking)
    {
        return BusinessOrchestration::saga()->startSaga(
            'TravelBooking',
            [
                'reserve_flight' => ReserveFlightStep::class,
                'reserve_hotel' => ReserveHotelStep::class,
                'reserve_car' => ReserveCarRentalStep::class,
                'charge_total' => ChargeTotalStep::class,
                'confirm_flight' => ConfirmFlightStep::class,
                'confirm_hotel' => ConfirmHotelStep::class,
                'confirm_car' => ConfirmCarStep::class,
                'send_itinerary' => SendItineraryStep::class,
            ],
            ['booking_id' => $booking->id]
        );
    }
}
```

## Best Practices

### 1. Keep Steps Idempotent

Steps should be safe to retry:

```php
class IdempotentChargeStep implements SagaStepInterface
{
    public function execute(array $data): array
    {
        // Check if already charged
        $existing = Payment::where('order_id', $data['order_id'])
            ->where('status', 'completed')
            ->first();

        if ($existing) {
            return array_merge($data, ['payment_id' => $existing->id]);
        }

        // Proceed with charge
        $payment = PaymentGateway::charge([...]);

        return array_merge($data, ['payment_id' => $payment->id]);
    }
}
```

### 2. Implement Robust Compensation

```php
class RobustCompensationStep implements SagaStepInterface
{
    public function compensate(array $data): void
    {
        try {
            // Attempt primary compensation
            $this->refundPayment($data['payment_id']);
        } catch (\Exception $e) {
            // Log failure
            Log::error('Compensation failed', [
                'payment_id' => $data['payment_id'],
                'error' => $e->getMessage(),
            ]);

            // Attempt alternative compensation
            $this->queueManualRefund($data['payment_id']);
        }
    }
}
```

### 3. Use Descriptive Step Names

```php
// Good: Clear purpose
$steps = [
    'validate_customer_credit' => ValidateCustomerCreditStep::class,
    'charge_card' => ChargeCardStep::class,
    'send_receipt' => SendReceiptStep::class,
];

// Bad: Unclear purpose
$steps = [
    'step1' => Step1::class,
    'step2' => Step2::class,
];
```

### 4. Handle External Service Failures

```php
class ExternalServiceStep implements SagaStepInterface
{
    public function execute(array $data): array
    {
        try {
            $result = ExternalAPI::call($data);
        } catch (ConnectionException $e) {
            // Retry logic
            sleep(2);
            $result = ExternalAPI::call($data);
        } catch (RateLimitException $e) {
            // Wait and retry
            sleep(60);
            $result = ExternalAPI::call($data);
        }

        return array_merge($data, ['external_id' => $result->id]);
    }
}
```

### 5. Log Extensively

```php
class LoggingStep implements SagaStepInterface
{
    public function execute(array $data): array
    {
        Log::info('Step executing', ['step' => 'charge', 'data' => $data]);

        try {
            $result = $this->processPayment($data);

            Log::info('Step completed', ['step' => 'charge', 'result' => $result]);

            return $result;
        } catch (\Exception $e) {
            Log::error('Step failed', [
                'step' => 'charge',
                'error' => $e->getMessage(),
                'data' => $data,
            ]);

            throw $e;
        }
    }
}
```

## Common Patterns

### Fork-Join Pattern

```php
// Execute parallel branches, wait for all to complete
class ForkJoinSaga
{
    public function execute(Order $order)
    {
        // Fork: Start parallel processes
        $inventoryJob = dispatch(new ReserveInventoryJob($order));
        $shippingJob = dispatch(new CalculateShippingJob($order));
        $taxJob = dispatch(new CalculateTaxJob($order));

        // Join: Wait for all to complete
        $inventory = $inventoryJob->get();
        $shipping = $shippingJob->get();
        $tax = $taxJob->get();

        // Continue with next step
        return ['inventory' => $inventory, 'shipping' => $shipping, 'tax' => $tax];
    }
}
```

### Saga with Timeout

```php
class TimeoutSaga
{
    public function execute()
    {
        $saga = BusinessOrchestration::saga()
            ->setTimeout(120) // 2 minutes
            ->startSaga('QuickProcess', $steps, $data);

        if ($saga->status === 'timeout') {
            // Handle timeout
            $this->handleTimeout($saga);
        }
    }
}
```

## Next Steps

- [Workflow Engine](/docs/workflow-engine) - Learn about state machines
- [Event Sourcing](/docs/event-sourcing-engine) - Track saga events
- [Error Handling](/docs/error-handling) - Handle saga failures
- [API Reference](/docs/api-saga-engine) - Complete API documentation

---

**Need help?** [Open an issue](https://github.com/DIMITA/laravel-business-orchestration-engine/issues)
