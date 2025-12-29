# Quick Start

Get up and running with the Laravel Business Orchestration Engine in minutes. This tutorial will guide you through creating your first saga, workflow, and using the other powerful engines.

## Prerequisites

Before starting, ensure you have:

- Installed the package ([Installation Guide](/docs/installation))
- Run migrations successfully
- Published the configuration file

## Your First Saga

Let's create a simple order processing saga with three steps: validation, payment, and shipping.

### Step 1: Create Saga Steps

Create a new directory for your saga steps:

```bash
mkdir -p app/Sagas/OrderProcessing
```

Create the validation step:

```php
// app/Sagas/OrderProcessing/ValidateOrderStep.php
namespace App\Sagas\OrderProcessing;

use Dimita\BusinessOrchestration\Contracts\SagaStepInterface;

class ValidateOrderStep implements SagaStepInterface
{
    public function execute(array $data): array
    {
        $order = Order::findOrFail($data['order_id']);

        // Validate order
        if ($order->items->isEmpty()) {
            throw new \Exception('Order has no items');
        }

        if ($order->total <= 0) {
            throw new \Exception('Invalid order total');
        }

        $order->update(['status' => 'validated']);

        return ['order_id' => $order->id, 'validated' => true];
    }

    public function compensate(array $data): void
    {
        $order = Order::find($data['order_id']);
        $order?->update(['status' => 'validation_failed']);
    }
}
```

Create the payment step:

```php
// app/Sagas/OrderProcessing/ChargePaymentStep.php
namespace App\Sagas\OrderProcessing;

use Dimita\BusinessOrchestration\Contracts\SagaStepInterface;

class ChargePaymentStep implements SagaStepInterface
{
    public function execute(array $data): array
    {
        $order = Order::findOrFail($data['order_id']);

        // Process payment
        $payment = Payment::charge([
            'amount' => $order->total,
            'customer_id' => $order->customer_id,
            'order_id' => $order->id,
        ]);

        if (!$payment->successful) {
            throw new \Exception('Payment failed');
        }

        $order->update(['status' => 'paid', 'payment_id' => $payment->id]);

        return array_merge($data, ['payment_id' => $payment->id]);
    }

    public function compensate(array $data): void
    {
        if (isset($data['payment_id'])) {
            $payment = Payment::find($data['payment_id']);
            $payment?->refund();
        }

        $order = Order::find($data['order_id']);
        $order?->update(['status' => 'payment_failed']);
    }
}
```

Create the shipping step:

```php
// app/Sagas/OrderProcessing/ShipOrderStep.php
namespace App\Sagas\OrderProcessing;

use Dimita\BusinessOrchestration\Contracts\SagaStepInterface;

class ShipOrderStep implements SagaStepInterface
{
    public function execute(array $data): array
    {
        $order = Order::findOrFail($data['order_id']);

        // Create shipment
        $shipment = Shipment::create([
            'order_id' => $order->id,
            'address' => $order->shipping_address,
            'carrier' => 'UPS',
        ]);

        $order->update(['status' => 'shipped', 'shipment_id' => $shipment->id]);

        return array_merge($data, ['shipment_id' => $shipment->id]);
    }

    public function compensate(array $data): void
    {
        if (isset($data['shipment_id'])) {
            $shipment = Shipment::find($data['shipment_id']);
            $shipment?->cancel();
        }

        $order = Order::find($data['order_id']);
        $order?->update(['status' => 'shipping_failed']);
    }
}
```

### Step 2: Execute the Saga

In your controller or service:

```php
// app/Http/Controllers/OrderController.php
namespace App\Http\Controllers;

use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;
use App\Sagas\OrderProcessing\ValidateOrderStep;
use App\Sagas\OrderProcessing\ChargePaymentStep;
use App\Sagas\OrderProcessing\ShipOrderStep;

class OrderController extends Controller
{
    public function processOrder(Order $order)
    {
        try {
            $saga = BusinessOrchestration::saga()->startSaga(
                'OrderProcessing',
                [
                    'validate' => ValidateOrderStep::class,
                    'charge' => ChargePaymentStep::class,
                    'ship' => ShipOrderStep::class,
                ],
                ['order_id' => $order->id]
            );

            if ($saga->status === 'completed') {
                return response()->json([
                    'success' => true,
                    'message' => 'Order processed successfully',
                    'saga_id' => $saga->id,
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Order processing failed',
                'saga_id' => $saga->id,
            ], 422);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
```

### Step 3: Test Your Saga

Create a route and test:

```php
// routes/web.php
Route::post('/orders/{order}/process', [OrderController::class, 'processOrder']);
```

Test with:

```bash
curl -X POST http://your-app.test/orders/1/process
```

## Your First Workflow

Let's create a document approval workflow with states and transitions.

### Step 1: Define the Workflow

```php
// app/Services/DocumentWorkflow.php
namespace App\Services;

use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

class DocumentWorkflow
{
    public function createWorkflow(Document $document)
    {
        return BusinessOrchestration::workflow()->createWorkflow([
            'name' => 'DocumentApproval',
            'entity_type' => 'document',
            'entity_id' => $document->id,
            'initial_state' => 'draft',
            'states' => [
                'draft' => ['label' => 'Draft'],
                'pending_review' => ['label' => 'Pending Review'],
                'approved' => ['label' => 'Approved'],
                'rejected' => ['label' => 'Rejected'],
                'published' => ['label' => 'Published'],
            ],
            'transitions' => [
                'submit' => [
                    'from' => 'draft',
                    'to' => 'pending_review',
                    'guard' => function ($workflow, $data) {
                        $document = Document::find($data['entity_id']);
                        return $document->content !== null;
                    },
                ],
                'approve' => [
                    'from' => 'pending_review',
                    'to' => 'approved',
                    'guard' => function ($workflow, $data) {
                        return auth()->user()->hasRole('approver');
                    },
                ],
                'reject' => [
                    'from' => 'pending_review',
                    'to' => 'rejected',
                ],
                'publish' => [
                    'from' => 'approved',
                    'to' => 'published',
                ],
                'revise' => [
                    'from' => ['rejected', 'pending_review'],
                    'to' => 'draft',
                ],
            ],
        ]);
    }
}
```

### Step 2: Use the Workflow

```php
// app/Http/Controllers/DocumentController.php
namespace App\Http\Controllers;

use App\Services\DocumentWorkflow;
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

class DocumentController extends Controller
{
    public function submit(Document $document)
    {
        $workflowService = new DocumentWorkflow();
        $workflow = $workflowService->createWorkflow($document);

        // Transition to pending_review
        $result = BusinessOrchestration::workflow()
            ->transition($workflow->id, 'submit');

        if ($result) {
            $document->update(['status' => 'pending_review']);
            return response()->json(['success' => true]);
        }

        return response()->json(['success' => false], 422);
    }

    public function approve(Document $document)
    {
        $workflow = BusinessOrchestration::workflow()
            ->getWorkflow('document', $document->id);

        $result = BusinessOrchestration::workflow()
            ->transition($workflow->id, 'approve');

        if ($result) {
            $document->update(['status' => 'approved']);
            return response()->json(['success' => true]);
        }

        return response()->json(['success' => false], 422);
    }
}
```

## Using Event Sourcing

Track all changes to your models with event sourcing.

```php
// app/Models/Order.php
namespace App\Models;

use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected static function booted()
    {
        static::created(function ($order) {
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
        });

        static::updated(function ($order) {
            BusinessOrchestration::eventSourcing()->storeEvent(
                'OrderUpdated',
                Order::class,
                $order->id,
                [
                    'changes' => $order->getChanges(),
                    'original' => $order->getOriginal(),
                ]
            );
        });
    }
}

// Retrieve event history
$events = BusinessOrchestration::eventSourcing()
    ->getEvents(Order::class, $orderId);

// Replay events
$order = BusinessOrchestration::eventSourcing()
    ->replayEvents(Order::class, $orderId);
```

## Using Version Engine

Create immutable snapshots of your models.

```php
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

// Create a version
$version = BusinessOrchestration::version()->createVersion(
    $order,
    'Order confirmed by customer',
    ['user_id' => auth()->id()]
);

// List all versions
$versions = BusinessOrchestration::version()->listVersions($order);

// Restore previous version
BusinessOrchestration::version()->restoreVersion($order, $version->id);

// Compare versions
$diff = BusinessOrchestration::version()->compareVersions(
    $order,
    $version1->id,
    $version2->id
);
```

## Using Rule Engine

Evaluate business rules dynamically.

```php
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

// Define a rule
$rule = BusinessOrchestration::rule()->defineRule(
    'DiscountEligibility',
    [
        'type' => 'AND',
        'conditions' => [
            ['field' => 'total', 'operator' => '>', 'value' => 100],
            ['field' => 'customer.loyalty_points', 'operator' => '>=', 'value' => 500],
        ],
    ]
);

// Evaluate the rule
$context = [
    'total' => 150,
    'customer' => ['loyalty_points' => 600],
];

$result = BusinessOrchestration::rule()->evaluate('DiscountEligibility', $context);

if ($result) {
    // Apply discount
    $order->applyDiscount(10);
}
```

## Using Sync Engine

Synchronize data across devices.

```php
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

// Client A makes changes
BusinessOrchestration::sync()->logChange(
    'notes',
    $noteId,
    ['content' => 'Updated note text'],
    'device_A'
);

// Sync to server
$changesToPush = BusinessOrchestration::sync()->getChanges('device_A', $lastSyncTimestamp);
// Push to server...

// Client B pulls changes
$changesToPull = BusinessOrchestration::sync()->getChanges('server', $lastSyncTimestamp);
BusinessOrchestration::sync()->applyChanges($changesToPull, 'device_B');

// Handle conflicts
$conflicts = BusinessOrchestration::sync()->detectConflicts('notes', $noteId);
if ($conflicts) {
    BusinessOrchestration::sync()->resolveConflict(
        $conflicts[0]->id,
        'last_write_wins'
    );
}
```

## Using Dependency Engine

Manage business constraints and dependencies.

```php
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

// Define dependencies
BusinessOrchestration::dependency()->addDependency(
    'feature',
    $premiumFeatureId,
    'requires',
    'subscription',
    $premiumSubscriptionId
);

BusinessOrchestration::dependency()->addDependency(
    'module',
    $moduleAId,
    'conflicts_with',
    'module',
    $moduleBId
);

// Check if operation is allowed
$canEnable = BusinessOrchestration::dependency()->validateDependencies(
    'feature',
    $premiumFeatureId
);

if ($canEnable) {
    // Enable feature
} else {
    $violations = BusinessOrchestration::dependency()->getDependencyViolations(
        'feature',
        $premiumFeatureId
    );

    // Show user what's missing
    return response()->json([
        'error' => 'Cannot enable feature',
        'requirements' => $violations,
    ]);
}
```

## Combining Multiple Engines

The real power comes from using engines together:

```php
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

class OrderService
{
    public function processOrder(Order $order)
    {
        // 1. Check dependencies
        if (!BusinessOrchestration::dependency()->validateDependencies('order', $order->id)) {
            throw new \Exception('Order dependencies not met');
        }

        // 2. Create version before changes
        $version = BusinessOrchestration::version()->createVersion($order, 'Before processing');

        // 3. Start saga for order processing
        $saga = BusinessOrchestration::saga()->startSaga(
            'OrderProcessing',
            [
                'validate' => ValidateOrderStep::class,
                'charge' => ChargePaymentStep::class,
                'ship' => ShipOrderStep::class,
            ],
            ['order_id' => $order->id]
        );

        // 4. Track with event sourcing
        BusinessOrchestration::eventSourcing()->storeEvent(
            'OrderProcessed',
            Order::class,
            $order->id,
            ['saga_id' => $saga->id, 'version_id' => $version->id]
        );

        // 5. Update workflow state
        $workflow = BusinessOrchestration::workflow()->getWorkflow('order', $order->id);
        BusinessOrchestration::workflow()->transition($workflow->id, 'process');

        return $saga;
    }
}
```

## Next Steps

Now that you've created your first workflows, learn more about:

- [Architecture Overview](/docs/architecture-overview) - Understand the system design
- [Saga Engine](/docs/saga-engine) - Deep dive into saga patterns
- [Workflow Engine](/docs/workflow-engine) - Master state machines
- [Event Sourcing Engine](/docs/event-sourcing-engine) - Event sourcing patterns
- [Best Practices](/docs/best-practices) - Tips for production use

## Common Patterns

### Error Handling

```php
try {
    $saga = BusinessOrchestration::saga()->startSaga('OrderProcessing', $steps, $data);
} catch (\Dimita\BusinessOrchestration\Exceptions\SagaException $e) {
    Log::error('Saga failed', ['message' => $e->getMessage()]);
    // Handle saga-specific error
} catch (\Exception $e) {
    Log::error('Unexpected error', ['message' => $e->getMessage()]);
    // Handle general error
}
```

### Async Processing

```php
// Enable async in config
config(['business-orchestration.saga.async_execution' => true]);

// Saga steps will now run in queue
$saga = BusinessOrchestration::saga()->startSaga('LongRunning', $steps, $data);

// Check status later
$saga = BusinessOrchestration::saga()->getSaga($sagaId);
if ($saga->status === 'completed') {
    // Process results
}
```

### Testing

```php
// tests/Feature/OrderProcessingTest.php
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

public function test_order_processing_saga()
{
    $order = Order::factory()->create();

    $saga = BusinessOrchestration::saga()->startSaga(
        'OrderProcessing',
        $this->getSteps(),
        ['order_id' => $order->id]
    );

    $this->assertEquals('completed', $saga->status);
    $this->assertEquals('shipped', $order->fresh()->status);
}
```

---

**Ready to build?** Explore the [complete documentation](/docs) or [view examples on GitHub](https://github.com/DIMITA/laravel-business-orchestration-engine/tree/main/examples)
