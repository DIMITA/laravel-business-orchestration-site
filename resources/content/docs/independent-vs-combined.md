# Independent vs Combined Engine Usage

One of the key features of the Laravel Business Orchestration Engine is the flexibility to use engines independently or in combination. This guide explains when and how to use each approach.

## Using Engines Independently

Each engine can function as a standalone solution for specific problems.

### When to Use Independently

Use a single engine when:

- You have a focused, specific requirement
- You want to minimize complexity
- Your application doesn't need the full orchestration suite
- You're adding orchestration incrementally

### Independent Usage Examples

#### Saga Engine Only

Perfect for distributed transaction management:

```php
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

class PaymentService
{
    public function processPayment(Payment $payment)
    {
        // Only using Saga Engine
        $saga = BusinessOrchestration::saga()->startSaga(
            'PaymentProcessing',
            [
                'validate' => ValidatePaymentStep::class,
                'charge' => ChargeStep::class,
                'notify' => NotifyStep::class,
            ],
            ['payment_id' => $payment->id]
        );

        return $saga->status === 'completed';
    }
}
```

**Benefits:**
- Simple, focused implementation
- Lower overhead
- Easier to understand and maintain
- Quick to implement

#### Workflow Engine Only

Ideal for state machine requirements:

```php
class DocumentService
{
    public function createDocumentWorkflow(Document $document)
    {
        // Only using Workflow Engine
        return BusinessOrchestration::workflow()->createWorkflow([
            'name' => 'DocumentApproval',
            'entity_type' => 'document',
            'entity_id' => $document->id,
            'initial_state' => 'draft',
            'states' => [
                'draft' => [],
                'under_review' => [],
                'approved' => [],
                'rejected' => [],
            ],
            'transitions' => [
                'submit' => ['from' => 'draft', 'to' => 'under_review'],
                'approve' => ['from' => 'under_review', 'to' => 'approved'],
                'reject' => ['from' => 'under_review', 'to' => 'rejected'],
            ],
        ]);
    }
}
```

#### Event Sourcing Only

Great for audit trails and event history:

```php
class AuditService
{
    public function trackUserAction(User $user, string $action, array $data)
    {
        // Only using Event Sourcing Engine
        BusinessOrchestration::eventSourcing()->storeEvent(
            $action,
            User::class,
            $user->id,
            $data
        );
    }

    public function getUserHistory(User $user)
    {
        return BusinessOrchestration::eventSourcing()
            ->getEvents(User::class, $user->id);
    }
}
```

#### Version Engine Only

Perfect for snapshot and rollback functionality:

```php
class ConfigurationService
{
    public function saveConfiguration(Configuration $config)
    {
        // Create version before saving
        BusinessOrchestration::version()->createVersion(
            $config,
            'Configuration update by ' . auth()->user()->name
        );

        $config->save();
    }

    public function rollbackConfiguration(Configuration $config, int $versionId)
    {
        BusinessOrchestration::version()->restoreVersion($config, $versionId);
    }
}
```

#### Rule Engine Only

Excellent for dynamic business rules:

```php
class DiscountService
{
    public function checkEligibility(Order $order)
    {
        // Define and evaluate rule
        BusinessOrchestration::rule()->defineRule('VIPDiscount', [
            'type' => 'AND',
            'conditions' => [
                ['field' => 'customer.vip', 'operator' => '=', 'value' => true],
                ['field' => 'total', 'operator' => '>', 'value' => 1000],
            ],
        ]);

        return BusinessOrchestration::rule()->evaluate('VIPDiscount', [
            'customer' => $order->customer,
            'total' => $order->total,
        ]);
    }
}
```

#### Sync Engine Only

Ideal for multi-device synchronization:

```php
class NoteSyncService
{
    public function syncNote(Note $note, string $deviceId)
    {
        BusinessOrchestration::sync()->logChange(
            'notes',
            $note->id,
            $note->toArray(),
            $deviceId
        );
    }

    public function pullChanges(string $deviceId, int $since)
    {
        return BusinessOrchestration::sync()->getChanges($deviceId, $since);
    }
}
```

#### Dependency Engine Only

Perfect for constraint management:

```php
class FeatureService
{
    public function enableFeature(Feature $feature)
    {
        // Check dependencies
        if (!BusinessOrchestration::dependency()->validateDependencies('feature', $feature->id)) {
            $violations = BusinessOrchestration::dependency()
                ->getDependencyViolations('feature', $feature->id);

            throw new \Exception('Cannot enable: ' . implode(', ', $violations));
        }

        $feature->update(['enabled' => true]);
    }
}
```

## Using Engines Combined

Combining engines creates powerful orchestration solutions.

### When to Combine Engines

Use multiple engines when:

- You need comprehensive business process management
- You want full auditability and tracking
- You're building complex workflows with multiple requirements
- You need robust error handling and recovery

### Combined Usage Patterns

#### Pattern 1: Saga + Event Sourcing

Track every step of your saga execution:

```php
class OrderProcessingService
{
    public function processOrder(Order $order)
    {
        // Start saga with event sourcing
        $saga = BusinessOrchestration::saga()->startSaga(
            'OrderProcessing',
            $this->getSteps(),
            ['order_id' => $order->id]
        );

        // Event sourcing automatically tracks saga events
        if (config('business-orchestration.saga.track_events')) {
            $events = BusinessOrchestration::eventSourcing()
                ->getEvents('saga', $saga->id);

            // Full history of saga execution
            foreach ($events as $event) {
                Log::info('Saga event', [
                    'type' => $event->event_type,
                    'data' => $event->data,
                ]);
            }
        }

        return $saga;
    }
}
```

**Benefits:**
- Complete audit trail of saga execution
- Ability to replay saga steps
- Debug complex saga failures
- Compliance and auditing

#### Pattern 2: Workflow + Version

Track state changes with snapshots:

```php
class DocumentApprovalService
{
    public function submitDocument(Document $document)
    {
        // Create version before state change
        $version = BusinessOrchestration::version()->createVersion(
            $document,
            'Before submission'
        );

        // Transition workflow state
        $workflow = BusinessOrchestration::workflow()
            ->getWorkflow('document', $document->id);

        $success = BusinessOrchestration::workflow()
            ->transition($workflow->id, 'submit');

        if ($success) {
            $document->update([
                'status' => 'under_review',
                'last_version_id' => $version->id,
            ]);
        }

        return $success;
    }

    public function rollbackSubmission(Document $document)
    {
        // Restore previous version
        $lastVersion = $document->last_version_id;
        BusinessOrchestration::version()->restoreVersion($document, $lastVersion);

        // Revert workflow state
        $workflow = BusinessOrchestration::workflow()
            ->getWorkflow('document', $document->id);

        BusinessOrchestration::workflow()->transition($workflow->id, 'revise');
    }
}
```

**Benefits:**
- State changes with rollback capability
- Point-in-time recovery
- Workflow state history

#### Pattern 3: Saga + Workflow + Event Sourcing + Version

Full orchestration with complete tracking:

```php
class ComprehensiveOrderService
{
    public function processOrder(Order $order)
    {
        // 1. Create initial version
        $initialVersion = BusinessOrchestration::version()->createVersion(
            $order,
            'Order processing started'
        );

        // 2. Create workflow
        $workflow = BusinessOrchestration::workflow()->createWorkflow([
            'name' => 'OrderProcessing',
            'entity_type' => 'order',
            'entity_id' => $order->id,
            'initial_state' => 'pending',
            'states' => ['pending', 'processing', 'completed', 'failed'],
            'transitions' => [
                'start' => ['from' => 'pending', 'to' => 'processing'],
                'complete' => ['from' => 'processing', 'to' => 'completed'],
                'fail' => ['from' => 'processing', 'to' => 'failed'],
            ],
        ]);

        // 3. Transition to processing
        BusinessOrchestration::workflow()->transition($workflow->id, 'start');

        try {
            // 4. Execute saga
            $saga = BusinessOrchestration::saga()->startSaga(
                'OrderProcessing',
                [
                    'validate' => ValidateOrderStep::class,
                    'charge' => ChargePaymentStep::class,
                    'fulfill' => FulfillOrderStep::class,
                ],
                [
                    'order_id' => $order->id,
                    'workflow_id' => $workflow->id,
                    'version_id' => $initialVersion->id,
                ]
            );

            // 5. Create version after successful completion
            $finalVersion = BusinessOrchestration::version()->createVersion(
                $order->fresh(),
                'Order processing completed'
            );

            // 6. Transition workflow to completed
            BusinessOrchestration::workflow()->transition($workflow->id, 'complete');

            // 7. Store completion event
            BusinessOrchestration::eventSourcing()->storeEvent(
                'OrderCompleted',
                Order::class,
                $order->id,
                [
                    'saga_id' => $saga->id,
                    'workflow_id' => $workflow->id,
                    'initial_version' => $initialVersion->id,
                    'final_version' => $finalVersion->id,
                ]
            );

            return [
                'success' => true,
                'saga' => $saga,
                'workflow' => $workflow,
            ];

        } catch (\Exception $e) {
            // Workflow to failed state
            BusinessOrchestration::workflow()->transition($workflow->id, 'fail');

            // Store failure event
            BusinessOrchestration::eventSourcing()->storeEvent(
                'OrderFailed',
                Order::class,
                $order->id,
                [
                    'error' => $e->getMessage(),
                    'workflow_id' => $workflow->id,
                ]
            );

            throw $e;
        }
    }

    public function getOrderHistory(Order $order)
    {
        return [
            'versions' => BusinessOrchestration::version()->listVersions($order),
            'events' => BusinessOrchestration::eventSourcing()->getEvents(Order::class, $order->id),
            'workflow' => BusinessOrchestration::workflow()->getWorkflow('order', $order->id),
        ];
    }
}
```

**Benefits:**
- Complete audit trail
- State management with rollback
- Distributed transaction handling
- Full process visibility
- Point-in-time recovery

#### Pattern 4: Rule Engine + Dependency Engine

Dynamic rules with constraint validation:

```php
class SubscriptionService
{
    public function enableFeature(User $user, Feature $feature)
    {
        // 1. Check dependencies
        if (!BusinessOrchestration::dependency()->validateDependencies('feature', $feature->id)) {
            throw new \Exception('Feature dependencies not met');
        }

        // 2. Evaluate eligibility rules
        $eligible = BusinessOrchestration::rule()->evaluate('FeatureEligibility', [
            'user' => $user,
            'feature' => $feature,
            'subscription' => $user->subscription,
        ]);

        if (!$eligible) {
            throw new \Exception('User not eligible for this feature');
        }

        // 3. Enable feature
        $user->features()->attach($feature->id);

        return true;
    }
}
```

#### Pattern 5: Sync Engine + Event Sourcing

Multi-device sync with complete history:

```php
class MultiDeviceSyncService
{
    public function syncData(string $deviceId, array $changes)
    {
        foreach ($changes as $change) {
            // 1. Log sync change
            BusinessOrchestration::sync()->logChange(
                $change['entity_type'],
                $change['entity_id'],
                $change['data'],
                $deviceId
            );

            // 2. Store event for history
            BusinessOrchestration::eventSourcing()->storeEvent(
                'DataSynced',
                $change['entity_type'],
                $change['entity_id'],
                [
                    'device_id' => $deviceId,
                    'changes' => $change['data'],
                    'timestamp' => now(),
                ]
            );
        }

        // 3. Detect and resolve conflicts
        $conflicts = BusinessOrchestration::sync()->detectConflicts(
            $change['entity_type'],
            $change['entity_id']
        );

        if ($conflicts) {
            $this->resolveConflicts($conflicts);
        }
    }
}
```

## Decision Matrix

| Requirement | Recommended Engines | Reasoning |
|------------|-------------------|-----------|
| Distributed transactions | Saga | Handles compensation automatically |
| State machine | Workflow | Clean state management |
| Audit trail | Event Sourcing | Immutable event log |
| Versioning/Rollback | Version | Snapshot and restore |
| Dynamic rules | Rule | AST-based evaluation |
| Multi-device sync | Sync | Conflict resolution |
| Dependencies | Dependency | Constraint validation |
| Complex workflows | Saga + Workflow + Event Sourcing | Comprehensive orchestration |
| Document management | Workflow + Version | State tracking with rollback |
| E-commerce orders | Saga + Event Sourcing + Version | Transaction management with full history |
| SaaS subscriptions | Rule + Dependency + Workflow | Rules with constraints and states |

## Performance Considerations

### Independent Engines
- **Lower overhead** - Only one engine loaded
- **Faster execution** - No cross-engine communication
- **Less storage** - Fewer tables to maintain
- **Simpler debugging** - Single concern

### Combined Engines
- **Higher overhead** - Multiple engines loaded
- **Richer data** - Complete tracking across engines
- **More storage** - Multiple tables for different aspects
- **Complex debugging** - Multiple moving parts

## Migration Strategy

### Start Independent, Scale to Combined

```php
// Phase 1: Start with Saga only
class OrderService
{
    public function process(Order $order)
    {
        return BusinessOrchestration::saga()->startSaga('Order', $steps, $data);
    }
}

// Phase 2: Add Event Sourcing for audit
class OrderService
{
    public function process(Order $order)
    {
        $saga = BusinessOrchestration::saga()->startSaga('Order', $steps, $data);

        BusinessOrchestration::eventSourcing()->storeEvent(
            'OrderProcessed',
            Order::class,
            $order->id,
            ['saga_id' => $saga->id]
        );

        return $saga;
    }
}

// Phase 3: Add Workflow for state management
class OrderService
{
    public function process(Order $order)
    {
        $workflow = BusinessOrchestration::workflow()->createWorkflow([...]);
        $saga = BusinessOrchestration::saga()->startSaga('Order', $steps, [
            'order_id' => $order->id,
            'workflow_id' => $workflow->id,
        ]);

        BusinessOrchestration::eventSourcing()->storeEvent(...);

        return $saga;
    }
}
```

## Best Practices

### 1. Start Simple

Begin with one engine and add more as needed:

```php
// Start here
$saga = BusinessOrchestration::saga()->startSaga(...);

// Add when needed
$version = BusinessOrchestration::version()->createVersion(...);
```

### 2. Document Your Approach

```php
/**
 * Process order using Saga for distributed transactions,
 * Event Sourcing for audit trail, and Workflow for state management.
 */
public function processOrder(Order $order)
{
    // Implementation
}
```

### 3. Consider Performance

```php
// Independent: Fast, simple
$saga = BusinessOrchestration::saga()->startSaga(...);

// Combined: Comprehensive but slower
$saga = $this->processWithAllEngines($order);
```

### 4. Test Incrementally

```php
public function test_saga_only(): void
{
    $saga = BusinessOrchestration::saga()->startSaga(...);
    $this->assertEquals('completed', $saga->status);
}

public function test_saga_with_events(): void
{
    $saga = BusinessOrchestration::saga()->startSaga(...);
    $events = BusinessOrchestration::eventSourcing()->getEvents('saga', $saga->id);
    $this->assertNotEmpty($events);
}
```

## Next Steps

- [Saga Engine](/docs/saga-engine) - Learn about saga implementation
- [Workflow Engine](/docs/workflow-engine) - Master workflows
- [Best Practices](/docs/best-practices) - Optimization tips
- [Use Cases](/docs/use-case-ecommerce) - Real-world examples

---

**Need help deciding?** [Ask the community](https://github.com/DIMITA/laravel-business-orchestration-engine/discussions)
