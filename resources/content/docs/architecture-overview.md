# Architecture Overview

This document provides a comprehensive overview of the Laravel Business Orchestration Engine's architecture, design patterns, and system components.

## System Architecture

The Laravel Business Orchestration Engine is built on a modular, extensible architecture that allows engines to work independently or in combination.

### High-Level Architecture

The system is organized into four main layers:

#### 1. Application Layer
**Controllers, Services, Commands, Jobs, Event Listeners**

Your Laravel application code that uses the Business Orchestration Engine.

↓

#### 2. Facade Layer
**BusinessOrchestration Facade (Unified Entry Point)**

Single point of access to all engines with a clean, consistent API.

↓

#### 3. Engine Layer
**Seven Independent Engines**

- **Saga Engine** - Distributed transaction management with compensation
- **Workflow Engine** - State machine and workflow management
- **Event Sourcing Engine** - Event store and event replay
- **Version Engine** - Entity versioning and snapshots
- **Rule Engine** - Business rules evaluation with AST
- **Sync Engine** - Multi-device synchronization
- **Dependency Engine** - Constraint and dependency management

↓

#### 4. Storage Layer
**Pluggable Storage Drivers**

- Database Driver (MySQL, PostgreSQL, SQLite)
- Redis Driver (In-memory fast storage)
- Queue Driver (Async processing)

All drivers implement a unified interface for consistency.

↓

#### 5. Infrastructure Layer
**Physical Resources**

MySQL, PostgreSQL, SQLite, Redis, Queue Workers

---

**Visual Diagram:**

```text
┌───────────────────────────────────────────────────┐
│         Application Layer (Your Code)             │
│   Controllers │ Services │ Commands │ Jobs        │
└───────────────────────┬───────────────────────────┘
                        ↓
┌───────────────────────────────────────────────────┐
│       BusinessOrchestration Facade                │
│           (Unified Entry Point)                   │
└───────────────────────┬───────────────────────────┘
                        ↓
┌───────────────────────────────────────────────────┐
│              Engine Layer                         │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐       │
│  │   Saga   │  │ Workflow │  │  Event   │       │
│  │  Engine  │  │  Engine  │  │Sourcing  │       │
│  └──────────┘  └──────────┘  └──────────┘       │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐       │
│  │ Version  │  │   Rule   │  │   Sync   │       │
│  │  Engine  │  │  Engine  │  │  Engine  │       │
│  └──────────┘  └──────────┘  └──────────┘       │
│  ┌──────────┐                                    │
│  │Dependency│                                    │
│  │  Engine  │                                    │
│  └──────────┘                                    │
└───────────────────────┬───────────────────────────┘
                        ↓
┌───────────────────────────────────────────────────┐
│            Storage Layer                          │
│  Database │ Redis │ Queue (Unified Interface)    │
└───────────────────────┬───────────────────────────┘
                        ↓
┌───────────────────────────────────────────────────┐
│         Infrastructure Layer                      │
│  MySQL │ PostgreSQL │ SQLite │ Redis │ Queues    │
└───────────────────────────────────────────────────┘
```

## Core Design Patterns

### 1. Facade Pattern

The `BusinessOrchestration` facade provides a unified interface to all engines:

```php
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

// Single entry point for all engines
$saga = BusinessOrchestration::saga();
$workflow = BusinessOrchestration::workflow();
$version = BusinessOrchestration::version();
```

**Benefits:**
- Simplified API for developers
- Consistent interface across engines
- Easy to mock for testing
- Centralized configuration

### 2. Strategy Pattern

Storage drivers implement the Strategy pattern for flexible storage backends:

```php
interface StorageDriverInterface
{
    public function save(string $key, array $data): bool;
    public function retrieve(string $key): ?array;
    public function delete(string $key): bool;
}

// Different strategies
class DatabaseDriver implements StorageDriverInterface { }
class RedisDriver implements StorageDriverInterface { }
class QueueDriver implements StorageDriverInterface { }
```

**Benefits:**
- Swap storage backends without code changes
- Optimize for different use cases
- Easy to add custom drivers

### 3. Command Pattern

Saga steps use the Command pattern for encapsulation:

```php
interface SagaStepInterface
{
    public function execute(array $data): array;
    public function compensate(array $data): void;
}

class ChargePaymentStep implements SagaStepInterface
{
    public function execute(array $data): array
    {
        // Execute payment
    }

    public function compensate(array $data): void
    {
        // Refund payment
    }
}
```

**Benefits:**
- Encapsulates operations as objects
- Supports undo (compensation)
- Easy to test and compose

### 4. State Pattern

Workflow engine implements the State pattern:

```php
class Workflow
{
    protected string $currentState;
    protected array $states;
    protected array $transitions;

    public function transition(string $transitionName): bool
    {
        $transition = $this->transitions[$transitionName];

        if ($this->canTransition($transition)) {
            $this->currentState = $transition['to'];
            return true;
        }

        return false;
    }
}
```

**Benefits:**
- Clean state management
- Explicit transitions
- Guard conditions prevent invalid states

### 5. Observer Pattern

Event sourcing uses the Observer pattern:

```php
class EventSourcingEngine
{
    public function storeEvent(string $type, string $entityType, $entityId, array $data): void
    {
        $event = $this->createEvent($type, $entityType, $entityId, $data);

        // Store event
        $this->storage->save($event);

        // Notify subscribers
        event(new EventStored($event));
    }
}
```

**Benefits:**
- Decoupled event producers and consumers
- Multiple handlers for single event
- Flexible event processing

### 6. Chain of Responsibility Pattern

Middleware in sagas uses Chain of Responsibility:

```php
class SagaEngine
{
    protected array $middleware = [];

    public function executeSaga(Saga $saga): void
    {
        $pipeline = array_reduce(
            array_reverse($this->middleware),
            fn($next, $middleware) => fn($saga) => $middleware($saga, $next),
            fn($saga) => $this->runSaga($saga)
        );

        $pipeline($saga);
    }
}
```

**Benefits:**
- Flexible request processing
- Easy to add cross-cutting concerns
- Reusable middleware components

## Component Architecture

### Saga Engine Components

```text
SagaEngine
├── SagaOrchestrator (coordinates execution)
├── StepExecutor (runs individual steps)
├── CompensationHandler (handles rollbacks)
├── RecoveryManager (crash recovery)
└── StateManager (tracks saga state)
```

### Workflow Engine Components

```text
WorkflowEngine
├── StateMachine (manages states)
├── TransitionValidator (validates transitions)
├── GuardEvaluator (checks guard conditions)
├── TransitionLogger (logs state changes)
└── EventDispatcher (dispatches events)
```

### Event Sourcing Components

```text
EventSourcingEngine
├── EventStore (stores events)
├── EventBus (distributes events)
├── SnapshotManager (creates snapshots)
├── ProjectionBuilder (builds read models)
└── EventReplayer (replays event history)
```

## Data Flow

### Saga Execution Flow

```text
1. Client initiates saga
   ↓
2. SagaEngine validates configuration
   ↓
3. Middleware pipeline processes request
   ↓
4. For each step:
   4a. Execute step
   4b. Store result
   4c. Update state
   4d. If fails → trigger compensation
   ↓
5. Return final result
```

### Event Sourcing Flow

```text
1. Domain event occurs
   ↓
2. Event is serialized
   ↓
3. Event stored in event store
   ↓
4. Event dispatched to projections
   ↓
5. Projections update read models
   ↓
6. Optional: Create snapshot if threshold reached
```

### Sync Flow

```text
1. Device A makes change
   ↓
2. Change logged locally
   ↓
3. Sync initiated
   ↓
4. Changes sent to server
   ↓
5. Server detects conflicts
   ↓
6. Conflicts resolved (strategy-based)
   ↓
7. Device B pulls changes
   ↓
8. Changes applied locally
```

## Storage Architecture

### Database Schema

The package uses a well-designed database schema optimized for performance:

**Sagas Table:**
```sql
CREATE TABLE sagas (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    saga_name VARCHAR(255) NOT NULL,
    status VARCHAR(50) NOT NULL,
    data JSON,
    current_step VARCHAR(255),
    completed_steps JSON,
    failed_step VARCHAR(255),
    error_message TEXT,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_saga_name (saga_name)
);
```

**Event Store Table:**
```sql
CREATE TABLE event_store (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_type VARCHAR(255) NOT NULL,
    entity_type VARCHAR(255) NOT NULL,
    entity_id VARCHAR(255) NOT NULL,
    data JSON NOT NULL,
    metadata JSON,
    occurred_at TIMESTAMP NOT NULL,
    INDEX idx_entity (entity_type, entity_id),
    INDEX idx_event_type (event_type),
    INDEX idx_occurred_at (occurred_at)
);
```

### Indexing Strategy

Optimized indexes for common query patterns:

- **Composite indexes** for multi-column queries
- **Partial indexes** for status-based queries
- **JSON indexes** for frequently accessed JSON fields
- **Covering indexes** to avoid table lookups

## Scalability Architecture

### Horizontal Scaling

The architecture supports horizontal scaling:

1. **Stateless engines** - No server-side state
2. **Database-backed persistence** - Shared state across instances
3. **Queue-based async processing** - Distribute work across workers
4. **Redis caching** - Reduce database load

### Vertical Scaling

Optimize single-instance performance:

1. **Connection pooling** - Reuse database connections
2. **Query optimization** - Efficient queries with proper indexes
3. **Lazy loading** - Load data only when needed
4. **Caching layers** - Multi-level caching strategy

### Load Distribution

```text
┌──────────┐  ┌──────────┐  ┌──────────┐
│  Web 1   │  │  Web 2   │  │  Web 3   │
└────┬─────┘  └────┬─────┘  └────┬─────┘
     │             │             │
     └──────┬──────┴──────┬──────┘
            │             │
     ┌──────▼─────┐ ┌────▼──────┐
     │  Database  │ │   Redis   │
     │  (Primary) │ │  (Cache)  │
     └──────┬─────┘ └───────────┘
            │
     ┌──────▼─────┐
     │  Database  │
     │ (Replica)  │
     └────────────┘
```

## Security Architecture

### Authentication & Authorization

```php
// Optional authentication layer
class SagaEngine
{
    public function startSaga(string $name, array $steps, array $data): Saga
    {
        if (config('business-orchestration.security.authentication_required')) {
            $this->authenticate();
        }

        if (config('business-orchestration.security.authorization_enabled')) {
            $this->authorize('start-saga', $name);
        }

        // Execute saga
    }
}
```

### Data Encryption

Sensitive data can be encrypted at rest:

```php
// Event sourcing with encryption
config(['business-orchestration.event_sourcing.encrypt_events' => true]);

// Data encrypted before storage
$event = [
    'type' => 'PaymentProcessed',
    'data' => encrypt($paymentData),
];
```

### Audit Trail

All operations are logged for audit:

```php
class AuditLogger
{
    public function log(string $action, array $context): void
    {
        Log::info('Orchestration action', [
            'action' => $action,
            'user_id' => auth()->id(),
            'ip_address' => request()->ip(),
            'timestamp' => now(),
            'context' => $context,
        ]);
    }
}
```

## Error Handling Architecture

### Layered Error Handling

```
Application Layer
    ↓ (try-catch)
Engine Layer
    ↓ (engine-specific exceptions)
Storage Layer
    ↓ (storage exceptions)
Infrastructure Layer
```

### Exception Hierarchy

```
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
```

### Recovery Mechanisms

1. **Automatic retry** with exponential backoff
2. **Compensation** for failed saga steps
3. **Crash recovery** for interrupted sagas
4. **Dead letter queue** for unrecoverable failures

## Performance Optimization

### Caching Strategy

```text
┌─────────────────┐
│  Application    │
└────────┬────────┘
         │
┌────────▼────────┐
│  Memory Cache   │  (Runtime cache)
└────────┬────────┘
         │ (miss)
┌────────▼────────┐
│  Redis Cache    │  (Distributed cache)
└────────┬────────┘
         │ (miss)
┌────────▼────────┐
│  Database       │  (Persistent storage)
└─────────────────┘
```

### Query Optimization

- **Eager loading** for related data
- **Chunk processing** for large datasets
- **Batch operations** to reduce round trips
- **Index hints** for complex queries

### Async Processing

```php
// Synchronous (blocking)
$saga = BusinessOrchestration::saga()->startSaga('Order', $steps, $data);

// Asynchronous (non-blocking)
config(['business-orchestration.saga.async_execution' => true]);
$saga = BusinessOrchestration::saga()->startSaga('Order', $steps, $data);
// Returns immediately, processes in queue
```

## Testing Architecture

### Test Layers

1. **Unit tests** - Individual components
2. **Integration tests** - Engine interactions
3. **Feature tests** - End-to-end scenarios
4. **Performance tests** - Load and stress testing

### Mock Strategy

```php
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

// Mock in tests
BusinessOrchestration::shouldReceive('saga->startSaga')
    ->once()
    ->andReturn($mockSaga);
```

## Extension Points

The architecture provides multiple extension points:

1. **Custom storage drivers** - Implement `StorageDriverInterface`
2. **Custom saga steps** - Implement `SagaStepInterface`
3. **Custom middleware** - Add to saga pipeline
4. **Custom event handlers** - Subscribe to orchestration events
5. **Custom guards** - Add workflow transition guards

## Best Practices

### Separation of Concerns

```php
// Good: Separated concerns
class OrderService
{
    public function processOrder(Order $order)
    {
        // Business logic
        $this->validateOrder($order);

        // Orchestration
        $saga = $this->orchestrator->startOrderProcessing($order);

        return $saga;
    }
}

// Bad: Mixed concerns
class OrderController
{
    public function process(Order $order)
    {
        // Business logic mixed with orchestration
        if ($order->total > 0) {
            $saga = BusinessOrchestration::saga()->startSaga(...);
        }
    }
}
```

### Dependency Injection

```php
// Good: Use dependency injection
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

## Next Steps

- [Engine System](/docs/engine-system) - Deep dive into engine architecture
- [Storage Drivers](/docs/storage-drivers) - Learn about storage options
- [Performance Optimization](/docs/performance-optimization) - Optimize your setup
- [Custom Drivers](/docs/custom-drivers) - Create custom storage drivers

---

**Want to contribute?** See our [Contributing Guide](/docs/contributing)
