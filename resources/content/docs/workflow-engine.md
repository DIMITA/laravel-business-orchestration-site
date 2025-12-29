# Workflow Engine

The Workflow Engine provides a powerful state machine implementation for managing business processes with explicit states, transitions, and guard conditions.

## Overview

The Workflow Engine allows you to define complex state machines where entities transition between states based on specific rules and conditions. It's perfect for approval workflows, order processing, document management, and any scenario requiring state tracking.

## Basic Usage

### Creating a Workflow

```php
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

$workflow = BusinessOrchestration::workflow()->createWorkflow([
    'name' => 'OrderApproval',
    'entity_type' => 'order',
    'entity_id' => $order->id,
    'initial_state' => 'pending',
    'states' => [
        'pending' => ['label' => 'Pending Review'],
        'approved' => ['label' => 'Approved'],
        'rejected' => ['label' => 'Rejected'],
        'completed' => ['label' => 'Completed'],
    ],
    'transitions' => [
        'approve' => [
            'from' => 'pending',
            'to' => 'approved',
        ],
        'reject' => [
            'from' => 'pending',
            'to' => 'rejected',
        ],
        'complete' => [
            'from' => 'approved',
            'to' => 'completed',
        ],
    ],
]);
```

### Transitioning States

```php
// Perform a transition
$success = BusinessOrchestration::workflow()->transition($workflow->id, 'approve');

if ($success) {
    // Transition successful
    $workflow = BusinessOrchestration::workflow()->getWorkflow('order', $order->id);
    echo $workflow->current_state; // 'approved'
}
```

### Getting Workflow

```php
// Get by workflow ID
$workflow = BusinessOrchestration::workflow()->getWorkflowById($workflowId);

// Get by entity
$workflow = BusinessOrchestration::workflow()->getWorkflow('order', $order->id);

// Check current state
if ($workflow->current_state === 'approved') {
    // Process approved order
}
```

## Advanced Features

### Guard Conditions

Guards prevent invalid transitions:

```php
$workflow = BusinessOrchestration::workflow()->createWorkflow([
    'name' => 'DocumentApproval',
    'entity_type' => 'document',
    'entity_id' => $document->id,
    'initial_state' => 'draft',
    'states' => [
        'draft' => [],
        'under_review' => [],
        'approved' => [],
        'published' => [],
    ],
    'transitions' => [
        'submit_for_review' => [
            'from' => 'draft',
            'to' => 'under_review',
            'guard' => function ($workflow, $data) {
                $document = Document::find($data['entity_id']);
                // Only allow if document has content
                return !empty($document->content);
            },
        ],
        'approve' => [
            'from' => 'under_review',
            'to' => 'approved',
            'guard' => function ($workflow, $data) {
                // Only approvers can approve
                return auth()->user()->hasRole('approver');
            },
        ],
        'publish' => [
            'from' => 'approved',
            'to' => 'published',
            'guard' => function ($workflow, $data) {
                $document = Document::find($data['entity_id']);
                // Only publish if all required fields are complete
                return $document->isComplete();
            },
        ],
    ],
]);

// Transition will fail if guard returns false
$success = BusinessOrchestration::workflow()->transition($workflow->id, 'approve');
```

### Multiple Source States

Allow transitions from multiple states:

```php
'transitions' => [
    'cancel' => [
        'from' => ['pending', 'approved', 'under_review'],
        'to' => 'cancelled',
    ],
    'revise' => [
        'from' => ['rejected', 'approved'],
        'to' => 'draft',
    ],
]
```

### Transition Callbacks

Execute code during transitions:

```php
'transitions' => [
    'approve' => [
        'from' => 'pending',
        'to' => 'approved',
        'before' => function ($workflow, $data) {
            // Execute before transition
            Log::info('Approving order', ['order_id' => $data['entity_id']]);
        },
        'after' => function ($workflow, $data) {
            // Execute after transition
            $order = Order::find($data['entity_id']);
            $order->update(['approved_at' => now(), 'approved_by' => auth()->id()]);

            // Send notification
            Notification::send($order->customer, new OrderApprovedNotification($order));
        },
    ],
]
```

### Metadata Storage

Store additional data with transitions:

```php
$success = BusinessOrchestration::workflow()->transition(
    $workflow->id,
    'approve',
    [
        'approved_by' => auth()->id(),
        'comments' => 'All requirements met',
        'approved_at' => now(),
    ]
);

// Retrieve transition history
$history = BusinessOrchestration::workflow()->getTransitionHistory($workflow->id);

foreach ($history as $transition) {
    echo "{$transition->from_state} → {$transition->to_state}";
    echo "By: {$transition->metadata['approved_by']}";
    echo "Comments: {$transition->metadata['comments']}";
}
```

### Available Transitions

Get possible transitions from current state:

```php
$availableTransitions = BusinessOrchestration::workflow()
    ->getAvailableTransitions($workflow->id);

// Returns: ['approve', 'reject', 'cancel']

// In a view
@foreach($availableTransitions as $transition)
    <button wire:click="transition('{{ $transition }}')">
        {{ ucfirst($transition) }}
    </button>
@endforeach
```

### State Validation

Check if transition is allowed:

```php
$canApprove = BusinessOrchestration::workflow()
    ->canTransition($workflow->id, 'approve');

if ($canApprove) {
    // Show approve button
}
```

## Real-World Examples

### Document Approval Workflow

```php
class DocumentWorkflowService
{
    public function createWorkflow(Document $document)
    {
        return BusinessOrchestration::workflow()->createWorkflow([
            'name' => 'DocumentApproval',
            'entity_type' => 'document',
            'entity_id' => $document->id,
            'initial_state' => 'draft',
            'states' => [
                'draft' => ['label' => 'Draft', 'color' => 'gray'],
                'pending_review' => ['label' => 'Pending Review', 'color' => 'yellow'],
                'approved' => ['label' => 'Approved', 'color' => 'green'],
                'rejected' => ['label' => 'Rejected', 'color' => 'red'],
                'published' => ['label' => 'Published', 'color' => 'blue'],
                'archived' => ['label' => 'Archived', 'color' => 'gray'],
            ],
            'transitions' => [
                'submit' => [
                    'from' => 'draft',
                    'to' => 'pending_review',
                    'guard' => fn($w, $d) => Document::find($d['entity_id'])->isComplete(),
                    'after' => function ($w, $d) {
                        $doc = Document::find($d['entity_id']);
                        $doc->notify_approvers();
                    },
                ],
                'approve' => [
                    'from' => 'pending_review',
                    'to' => 'approved',
                    'guard' => fn() => auth()->user()->hasRole('approver'),
                    'after' => function ($w, $d) {
                        Document::find($d['entity_id'])->update([
                            'approved_by' => auth()->id(),
                            'approved_at' => now(),
                        ]);
                    },
                ],
                'reject' => [
                    'from' => 'pending_review',
                    'to' => 'rejected',
                    'guard' => fn() => auth()->user()->hasRole('approver'),
                ],
                'revise' => [
                    'from' => ['rejected', 'pending_review'],
                    'to' => 'draft',
                ],
                'publish' => [
                    'from' => 'approved',
                    'to' => 'published',
                    'guard' => fn() => auth()->user()->hasRole('publisher'),
                ],
                'archive' => [
                    'from' => ['published', 'rejected'],
                    'to' => 'archived',
                ],
            ],
        ]);
    }
}
```

### Order Processing Workflow

```php
class OrderWorkflowService
{
    public function createWorkflow(Order $order)
    {
        return BusinessOrchestration::workflow()->createWorkflow([
            'name' => 'OrderProcessing',
            'entity_type' => 'order',
            'entity_id' => $order->id,
            'initial_state' => 'cart',
            'states' => [
                'cart' => ['label' => 'Shopping Cart'],
                'pending_payment' => ['label' => 'Pending Payment'],
                'paid' => ['label' => 'Payment Confirmed'],
                'processing' => ['label' => 'Processing'],
                'shipped' => ['label' => 'Shipped'],
                'delivered' => ['label' => 'Delivered'],
                'cancelled' => ['label' => 'Cancelled'],
                'refunded' => ['label' => 'Refunded'],
            ],
            'transitions' => [
                'checkout' => [
                    'from' => 'cart',
                    'to' => 'pending_payment',
                    'guard' => fn($w, $d) => Order::find($d['entity_id'])->items->isNotEmpty(),
                ],
                'confirm_payment' => [
                    'from' => 'pending_payment',
                    'to' => 'paid',
                    'after' => function ($w, $d) {
                        dispatch(new ProcessOrderJob($d['entity_id']));
                    },
                ],
                'start_processing' => [
                    'from' => 'paid',
                    'to' => 'processing',
                ],
                'ship' => [
                    'from' => 'processing',
                    'to' => 'shipped',
                    'after' => function ($w, $d) {
                        $order = Order::find($d['entity_id']);
                        Mail::to($order->customer)->send(new OrderShippedMail($order));
                    },
                ],
                'deliver' => [
                    'from' => 'shipped',
                    'to' => 'delivered',
                ],
                'cancel' => [
                    'from' => ['cart', 'pending_payment', 'paid'],
                    'to' => 'cancelled',
                ],
                'refund' => [
                    'from' => ['paid', 'processing', 'shipped'],
                    'to' => 'refunded',
                    'after' => function ($w, $d) {
                        dispatch(new ProcessRefundJob($d['entity_id']));
                    },
                ],
            ],
        ]);
    }
}
```

### Ticket Support Workflow

```php
class SupportTicketWorkflow
{
    public function create(SupportTicket $ticket)
    {
        return BusinessOrchestration::workflow()->createWorkflow([
            'name' => 'SupportTicket',
            'entity_type' => 'support_ticket',
            'entity_id' => $ticket->id,
            'initial_state' => 'open',
            'states' => [
                'open' => ['label' => 'Open'],
                'assigned' => ['label' => 'Assigned'],
                'in_progress' => ['label' => 'In Progress'],
                'waiting_customer' => ['label' => 'Waiting for Customer'],
                'resolved' => ['label' => 'Resolved'],
                'closed' => ['label' => 'Closed'],
            ],
            'transitions' => [
                'assign' => [
                    'from' => 'open',
                    'to' => 'assigned',
                    'after' => function ($w, $d) {
                        $ticket = SupportTicket::find($d['entity_id']);
                        $ticket->update(['assigned_to' => $d['metadata']['agent_id']]);
                    },
                ],
                'start_work' => [
                    'from' => 'assigned',
                    'to' => 'in_progress',
                ],
                'request_info' => [
                    'from' => ['assigned', 'in_progress'],
                    'to' => 'waiting_customer',
                ],
                'customer_replied' => [
                    'from' => 'waiting_customer',
                    'to' => 'in_progress',
                ],
                'resolve' => [
                    'from' => 'in_progress',
                    'to' => 'resolved',
                ],
                'close' => [
                    'from' => 'resolved',
                    'to' => 'closed',
                ],
                'reopen' => [
                    'from' => 'closed',
                    'to' => 'open',
                ],
            ],
        ]);
    }
}
```

## Integration with Laravel

### Model Integration

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

class Order extends Model
{
    protected static function booted()
    {
        static::created(function ($order) {
            // Create workflow when order is created
            $workflowService = new OrderWorkflowService();
            $workflowService->createWorkflow($order);
        });
    }

    public function workflow()
    {
        return BusinessOrchestration::workflow()->getWorkflow('order', $this->id);
    }

    public function transitionTo(string $transition, array $metadata = [])
    {
        $workflow = $this->workflow();
        return BusinessOrchestration::workflow()->transition($workflow->id, $transition, $metadata);
    }

    public function canTransitionTo(string $transition): bool
    {
        $workflow = $this->workflow();
        return BusinessOrchestration::workflow()->canTransition($workflow->id, $transition);
    }
}

// Usage
$order->transitionTo('approve', ['approved_by' => auth()->id()]);
```

### Events Integration

```php
// Listen to workflow events
Event::listen('workflow.transitioned', function ($event) {
    Log::info('Workflow transitioned', [
        'workflow_id' => $event->workflow->id,
        'from' => $event->fromState,
        'to' => $event->toState,
    ]);
});

// Dispatch custom events
'transitions' => [
    'approve' => [
        'from' => 'pending',
        'to' => 'approved',
        'after' => function ($workflow, $data) {
            event(new OrderApproved(Order::find($data['entity_id'])));
        },
    ],
]
```

## Testing

```php
use Tests\TestCase;
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

class WorkflowTest extends TestCase
{
    public function test_document_approval_workflow()
    {
        $document = Document::factory()->create();

        $workflow = BusinessOrchestration::workflow()->createWorkflow([
            'name' => 'DocumentApproval',
            'entity_type' => 'document',
            'entity_id' => $document->id,
            'initial_state' => 'draft',
            'states' => ['draft', 'approved'],
            'transitions' => [
                'approve' => ['from' => 'draft', 'to' => 'approved'],
            ],
        ]);

        $this->assertEquals('draft', $workflow->current_state);

        BusinessOrchestration::workflow()->transition($workflow->id, 'approve');

        $workflow = BusinessOrchestration::workflow()->getWorkflowById($workflow->id);
        $this->assertEquals('approved', $workflow->current_state);
    }

    public function test_guard_prevents_invalid_transition()
    {
        $this->actingAs(User::factory()->create(['role' => 'user']));

        $workflow = BusinessOrchestration::workflow()->createWorkflow([
            'name' => 'Test',
            'entity_type' => 'test',
            'entity_id' => 1,
            'initial_state' => 'pending',
            'states' => ['pending', 'approved'],
            'transitions' => [
                'approve' => [
                    'from' => 'pending',
                    'to' => 'approved',
                    'guard' => fn() => auth()->user()->hasRole('approver'),
                ],
            ],
        ]);

        $result = BusinessOrchestration::workflow()->transition($workflow->id, 'approve');

        $this->assertFalse($result);
    }
}
```

## Best Practices

### 1. Use Descriptive State Names

```php
// Good
'states' => ['draft', 'pending_approval', 'approved', 'published']

// Bad
'states' => ['state1', 'state2', 'state3']
```

### 2. Implement Comprehensive Guards

```php
'guard' => function ($workflow, $data) {
    $entity = Model::find($data['entity_id']);

    return $entity->isValid()
        && auth()->user()->can('approve', $entity)
        && $entity->meetsRequirements();
}
```

### 3. Log State Changes

```php
'after' => function ($workflow, $data) {
    Log::info('State changed', [
        'workflow_id' => $workflow->id,
        'entity_type' => $data['entity_type'],
        'entity_id' => $data['entity_id'],
        'from' => $workflow->previous_state,
        'to' => $workflow->current_state,
        'user_id' => auth()->id(),
    ]);
}
```

### 4. Handle Failed Transitions

```php
$success = BusinessOrchestration::workflow()->transition($workflow->id, 'approve');

if (!$success) {
    // Get reason for failure
    $canTransition = BusinessOrchestration::workflow()->canTransition($workflow->id, 'approve');

    if (!$canTransition) {
        return response()->json(['error' => 'Transition not allowed from current state'], 422);
    }

    // Check guard failure
    // Log and handle appropriately
}
```

## Next Steps

- [Saga Engine](/docs/saga-engine) - Distributed transactions
- [Event Sourcing](/docs/event-sourcing-engine) - Track workflow history
- [API Reference](/docs/api-workflow-engine) - Complete API documentation

---

**Questions?** [Join the discussion](https://github.com/DIMITA/laravel-business-orchestration-engine/discussions)
