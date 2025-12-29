# E-Commerce Use Case

Complete example of using the Laravel Business Orchestration Engine for e-commerce order processing.

## Overview

This use case demonstrates how to build a robust order processing system using multiple engines working together.

## Architecture

```
Order Submission
    ↓
Workflow (Order states)
    ↓
Saga (Processing steps)
    ↓
Event Sourcing (Audit trail)
    ↓
Version (Snapshots)
```

## Implementation

### 1. Order Model

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Dimita\BusinessOrchestration\Traits\HasVersions;
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

class Order extends Model
{
    use HasVersions;

    protected $fillable = [
        'customer_id', 'total', 'status', 'payment_status',
        'shipping_address', 'tracking_number',
    ];

    protected static function booted()
    {
        static::created(function ($order) {
            // Create workflow
            BusinessOrchestration::workflow()->createWorkflow([
                'name' => 'OrderProcessing',
                'entity_type' => 'order',
                'entity_id' => $order->id,
                'initial_state' => 'pending',
                'states' => [
                    'pending', 'processing', 'paid',
                    'shipped', 'delivered', 'cancelled',
                ],
                'transitions' => [
                    'process' => ['from' => 'pending', 'to' => 'processing'],
                    'pay' => ['from' => 'processing', 'to' => 'paid'],
                    'ship' => ['from' => 'paid', 'to' => 'shipped'],
                    'deliver' => ['from' => 'shipped', 'to' => 'delivered'],
                    'cancel' => ['from' => ['pending', 'processing'], 'to' => 'cancelled'],
                ],
            ]);

            // Log event
            BusinessOrchestration::eventSourcing()->storeEvent(
                'OrderCreated',
                Order::class,
                $order->id,
                $order->toArray()
            );
        });
    }
}
```

### 2. Saga Steps

```php
namespace App\Sagas\OrderProcessing;

use Dimita\BusinessOrchestration\Contracts\SagaStepInterface;

class ValidateInventoryStep implements SagaStepInterface
{
    public function execute(array $data): array
    {
        $order = Order::findOrFail($data['order_id']);

        foreach ($order->items as $item) {
            if ($item->product->stock < $item->quantity) {
                throw new \Exception("Insufficient stock for {$item->product->name}");
            }
        }

        return array_merge($data, ['inventory_validated' => true]);
    }

    public function compensate(array $data): void
    {
        // Nothing to compensate for validation
    }
}

class ChargePaymentStep implements SagaStepInterface
{
    public function execute(array $data): array
    {
        $order = Order::findOrFail($data['order_id']);

        $payment = PaymentGateway::charge([
            'amount' => $order->total,
            'customer_id' => $order->customer_id,
            'description' => "Order #{$order->id}",
        ]);

        if (!$payment->successful) {
            throw new \Exception('Payment failed: ' . $payment->error);
        }

        $order->update([
            'payment_status' => 'paid',
            'payment_id' => $payment->id,
        ]);

        return array_merge($data, ['payment_id' => $payment->id]);
    }

    public function compensate(array $data): void
    {
        if (isset($data['payment_id'])) {
            PaymentGateway::refund($data['payment_id']);

            Order::find($data['order_id'])?->update([
                'payment_status' => 'refunded',
            ]);
        }
    }
}

class ReserveInventoryStep implements SagaStepInterface
{
    public function execute(array $data): array
    {
        $order = Order::findOrFail($data['order_id']);

        foreach ($order->items as $item) {
            $item->product->decrement('stock', $item->quantity);
        }

        return array_merge($data, ['inventory_reserved' => true]);
    }

    public function compensate(array $data): void
    {
        $order = Order::find($data['order_id']);

        if ($order) {
            foreach ($order->items as $item) {
                $item->product->increment('stock', $item->quantity);
            }
        }
    }
}

class CreateShipmentStep implements SagaStepInterface
{
    public function execute(array $data): array
    {
        $order = Order::findOrFail($data['order_id']);

        $shipment = Shipment::create([
            'order_id' => $order->id,
            'address' => $order->shipping_address,
            'carrier' => 'UPS',
        ]);

        $tracking = ShippingAPI::createShipment($shipment);

        $shipment->update(['tracking_number' => $tracking->number]);
        $order->update(['tracking_number' => $tracking->number]);

        return array_merge($data, ['shipment_id' => $shipment->id]);
    }

    public function compensate(array $data): void
    {
        if (isset($data['shipment_id'])) {
            $shipment = Shipment::find($data['shipment_id']);

            if ($shipment && $shipment->tracking_number) {
                ShippingAPI::cancelShipment($shipment->tracking_number);
            }

            $shipment?->delete();
        }
    }
}

class SendConfirmationStep implements SagaStepInterface
{
    public function execute(array $data): array
    {
        $order = Order::findOrFail($data['order_id']);

        Mail::to($order->customer)->send(new OrderConfirmedMail($order));

        return $data;
    }

    public function compensate(array $data): void
    {
        $order = Order::find($data['order_id']);

        if ($order) {
            Mail::to($order->customer)->send(new OrderCancelledMail($order));
        }
    }
}
```

### 3. Order Service

```php
namespace App\Services;

use App\Models\Order;
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

class OrderProcessingService
{
    public function processOrder(Order $order)
    {
        // Create version before processing
        $version = BusinessOrchestration::version()->createVersion(
            $order,
            'Before order processing'
        );

        // Transition workflow
        $workflow = BusinessOrchestration::workflow()->getWorkflow('order', $order->id);
        BusinessOrchestration::workflow()->transition($workflow->id, 'process');

        // Start saga
        $saga = BusinessOrchestration::saga()->startSaga(
            'OrderProcessing',
            [
                'validate' => \App\Sagas\OrderProcessing\ValidateInventoryStep::class,
                'charge' => \App\Sagas\OrderProcessing\ChargePaymentStep::class,
                'reserve' => \App\Sagas\OrderProcessing\ReserveInventoryStep::class,
                'ship' => \App\Sagas\OrderProcessing\CreateShipmentStep::class,
                'notify' => \App\Sagas\OrderProcessing\SendConfirmationStep::class,
            ],
            [
                'order_id' => $order->id,
                'version_id' => $version->id,
            ]
        );

        if ($saga->status === 'completed') {
            // Update workflow
            BusinessOrchestration::workflow()->transition($workflow->id, 'pay');
            BusinessOrchestration::workflow()->transition($workflow->id, 'ship');

            // Log event
            BusinessOrchestration::eventSourcing()->storeEvent(
                'OrderProcessed',
                Order::class,
                $order->id,
                [
                    'saga_id' => $saga->id,
                    'workflow_id' => $workflow->id,
                    'version_id' => $version->id,
                ]
            );

            return ['success' => true, 'saga' => $saga];
        }

        // Handle failure
        BusinessOrchestration::workflow()->transition($workflow->id, 'cancel');

        BusinessOrchestration::eventSourcing()->storeEvent(
            'OrderFailed',
            Order::class,
            $order->id,
            [
                'saga_id' => $saga->id,
                'error' => $saga->error_message,
            ]
        );

        return ['success' => false, 'error' => $saga->error_message];
    }

    public function getOrderHistory(Order $order)
    {
        return [
            'versions' => BusinessOrchestration::version()->listVersions($order),
            'events' => BusinessOrchestration::eventSourcing()->getEvents(Order::class, $order->id),
            'workflow' => BusinessOrchestration::workflow()->getWorkflow('order', $order->id),
            'saga' => $this->getOrderSaga($order),
        ];
    }
}
```

### 4. Controller

```php
namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderProcessingService;

class OrderController extends Controller
{
    public function __construct(
        protected OrderProcessingService $orderService
    ) {}

    public function store(Request $request)
    {
        $validated = $request->validate([
            'items' => 'required|array',
            'shipping_address' => 'required|array',
        ]);

        $order = Order::create([
            'customer_id' => auth()->id(),
            'total' => $this->calculateTotal($validated['items']),
            'shipping_address' => $validated['shipping_address'],
        ]);

        $this->createOrderItems($order, $validated['items']);

        return response()->json([
            'order_id' => $order->id,
            'message' => 'Order created successfully',
        ]);
    }

    public function process(Order $order)
    {
        $result = $this->orderService->processOrder($order);

        if ($result['success']) {
            return response()->json([
                'message' => 'Order processed successfully',
                'saga_id' => $result['saga']->id,
            ]);
        }

        return response()->json([
            'message' => 'Order processing failed',
            'error' => $result['error'],
        ], 422);
    }

    public function history(Order $order)
    {
        return response()->json(
            $this->orderService->getOrderHistory($order)
        );
    }
}
```

## Benefits

1. **Automatic compensation** - Payment refunded if shipping fails
2. **Complete audit trail** - Every state change tracked
3. **Version history** - Order snapshots at each stage
4. **State management** - Clear order lifecycle
5. **Crash recovery** - Handles system failures gracefully

## Next Steps

- [SaaS Use Case](/docs/use-case-saas) - Subscription management
- [Document Approval](/docs/use-case-document-approval) - Approval workflows
- [Best Practices](/docs/best-practices) - Production tips

---

**Need help?** [Open an issue](https://github.com/DIMITA/laravel-business-orchestration-engine/issues)
