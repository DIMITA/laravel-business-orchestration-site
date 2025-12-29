# Workflow Engine API Reference

Complete API documentation for the Workflow Engine.

## Overview

The Workflow Engine implements state machines with guards, allowing you to define complex workflows with validation rules.

## API Methods

### createWorkflow

Create a new workflow.

```php
BusinessOrchestration::workflow()->createWorkflow(array $config): Workflow
```

**Configuration Structure:**
```php
[
    'name' => 'DocumentApproval',
    'entity_type' => 'document',
    'entity_id' => 1,
    'initial_state' => 'draft',
    'states' => [
        'draft' => ['label' => 'Draft'],
        'review' => ['label' => 'Under Review'],
        'approved' => ['label' => 'Approved'],
    ],
    'transitions' => [
        'submit' => [
            'from' => 'draft',
            'to' => 'review',
            'guard' => fn($workflow, $data) => true,
        ],
        'approve' => [
            'from' => 'review',
            'to' => 'approved',
            'guard' => fn($workflow, $data) => auth()->user()->hasRole('approver'),
        ],
    ],
]
```

### getWorkflow

Retrieve a workflow by ID.

```php
BusinessOrchestration::workflow()->getWorkflow(
    string $entityType,
    int|string $entityId
): Workflow|null
```

**Example:**
```php
$workflow = BusinessOrchestration::workflow()->getWorkflow('document', $documentId);

echo $workflow->current_state;  // 'review'
```

### transition

Move to a different state.

```php
BusinessOrchestration::workflow()->transition(
    int|string $workflowId,
    string $transitionName,
    array $data = []
): bool
```

**Parameters:**
- `$workflowId` - Workflow ID
- `$transitionName` - Name of the transition
- `$data` - Additional data for guards

**Returns:** true if transition succeeded, false if guard failed

**Example:**
```php
$success = BusinessOrchestration::workflow()->transition(
    $workflow->id,
    'submit',
    ['notes' => 'Document ready']
);

if (!$success) {
    // Guard condition failed
}
```

### canTransition

Check if a transition is allowed.

```php
BusinessOrchestration::workflow()->canTransition(
    int|string $workflowId,
    string $transitionName,
    array $data = []
): bool
```

**Example:**
```php
if (BusinessOrchestration::workflow()->canTransition($workflow->id, 'approve')) {
    // Show approve button
}
```

### getAvailableTransitions

Get all available transitions from current state.

```php
BusinessOrchestration::workflow()->getAvailableTransitions(
    int|string $workflowId
): array
```

**Returns:** Array of transition names

**Example:**
```php
$transitions = BusinessOrchestration::workflow()->getAvailableTransitions($workflow->id);

// ['approve', 'reject', 'revise']
```

### getState

Get the current state.

```php
BusinessOrchestration::workflow()->getState(int|string $workflowId): string
```

### setState

Directly set the state (use with caution).

```php
BusinessOrchestration::workflow()->setState(
    int|string $workflowId,
    string $state
): bool
```

### listWorkflows

List workflows with filters.

```php
BusinessOrchestration::workflow()->listWorkflows(
    array $filters = [],
    int $limit = 50
): Collection
```

**Filter Options:**
- `entity_type` - Filter by entity type
- `entity_id` - Filter by entity ID
- `current_state` - Filter by current state
- `name` - Filter by workflow name

**Example:**
```php
$pending = BusinessOrchestration::workflow()->listWorkflows([
    'entity_type' => 'document',
    'current_state' => 'review',
]);
```

## Workflow Object

### Properties

```php
$workflow->id                   // int: Workflow ID
$workflow->name                 // string: Workflow name
$workflow->entity_type          // string: Entity type
$workflow->entity_id            // int: Entity ID
$workflow->current_state        // string: Current state
$workflow->created_at           // DateTime: Creation time
$workflow->updated_at           // DateTime: Last update time
$workflow->transitioned_at      // DateTime: Last transition time
```

### Methods

```php
$workflow->canTransitionTo($state)           // Check if can transition
$workflow->getAvailableTransitions()         // Get possible transitions
$workflow->getHistory()                      // Get transition history
```

## Guard Conditions

Guards are closures that validate transitions:

```php
'transitions' => [
    'approve' => [
        'from' => 'review',
        'to' => 'approved',
        'guard' => function ($workflow, $data) {
            // Validate permission
            if (!auth()->user()->hasRole('approver')) {
                return false;
            }

            // Validate business logic
            $document = Document::find($workflow->entity_id);
            if (!$document->allReviewsComplete()) {
                return false;
            }

            return true;
        },
    ],
],
```

## Configuration

Configure in `config/business-orchestration.php`:

```php
'workflow' => [
    'driver' => 'database',
    'history' => [
        'enabled' => true,
        'retention_days' => 365,
    ],
    'events' => [
        'enabled' => true,
    ],
],
```

## Events

```php
// When transition starts
Event::listen('workflow:transitioning', function ($workflow, $transition) {
    // Can log or validate
});

// When transition completes
Event::listen('workflow:transitioned', function ($workflow, $transition) {
    Log::info("Transitioned from {$transition['from']} to {$transition['to']}");
});

// When guard fails
Event::listen('workflow:guard_failed', function ($workflow, $transition) {
    Log::warning("Guard failed for {$transition}");
});
```

## History Tracking

Automatically tracks all transitions:

```php
$history = $workflow->getHistory();

foreach ($history as $record) {
    echo $record->from_state;      // Previous state
    echo $record->to_state;         // New state
    echo $record->transition_name;  // Transition used
    echo $record->timestamp;        // When it happened
}
```

## Common Patterns

### Multi-State Transitions

```php
'transitions' => [
    'reset' => [
        'from' => ['rejected', 'approved'],
        'to' => 'draft',
    ],
],
```

### Conditional Workflows

```php
if ($document->requiresExternalApproval()) {
    $config['states']['external_review'] = ['label' => 'External Review'];
    $config['transitions']['send_external'] = [
        'from' => 'review',
        'to' => 'external_review',
    ];
}

$workflow = BusinessOrchestration::workflow()->createWorkflow($config);
```

### Workflow with Data

```php
BusinessOrchestration::workflow()->transition(
    $workflow->id,
    'submit',
    [
        'notes' => $request->input('notes'),
        'urgency' => $request->input('urgency'),
    ]
);
```

## Error Handling

```php
try {
    $success = BusinessOrchestration::workflow()->transition($workflow->id, 'approve');

    if (!$success) {
        throw new \Exception('Guard condition failed');
    }
} catch (\Exception $e) {
    Log::error('Workflow transition error: ' . $e->getMessage());
}
```

## Next Steps

- [Workflow Engine Documentation](/docs/workflow-engine) - Detailed guide
- [Event Sourcing API](/docs/api-event-sourcing) - Event tracking
- [API Reference](/docs/api-version-engine) - Version Engine API

---

**Need help?** [Open an issue](https://github.com/DIMITA/laravel-business-orchestration-engine/issues)
