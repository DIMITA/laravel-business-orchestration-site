# Engine System

The Laravel Business Orchestration Engine is built on a modular engine system where each engine is a self-contained component that can work independently or cooperate with other engines.

## Engine Architecture

### What is an Engine?

An engine is an independent module that provides specific orchestration functionality. Each engine:

- Has its own storage and state management
- Exposes a consistent API through the facade
- Can be enabled/disabled independently
- Follows Laravel conventions and best practices
- Is fully tested and production-ready

### The Seven Engines

1. **Saga Engine** - Distributed transaction management
2. **Workflow Engine** - State machine implementation
3. **Event Sourcing Engine** - Append-only event storage
4. **Version Engine** - Immutable state snapshots
5. **Rule Engine** - Dynamic business rule evaluation
6. **Sync Engine** - Multi-device data synchronization
7. **Dependency Engine** - Business constraint management

## Engine Lifecycle

### Registration

Engines are registered in the service provider:

```php
// vendor/dimita/laravel-business-orchestration-engine/src/BusinessOrchestrationServiceProvider.php

public function register()
{
    $this->mergeConfigFrom(__DIR__.'/../config/business-orchestration.php', 'business-orchestration');

    $this->app->singleton('business-orchestration', function ($app) {
        return new BusinessOrchestration($app['config']['business-orchestration']);
    });

    // Register each engine
    $this->registerEngines();
}

protected function registerEngines()
{
    $config = $this->app['config']['business-orchestration'];

    if ($config['engines']['saga']) {
        $this->app->singleton(SagaEngine::class, function ($app) use ($config) {
            return new SagaEngine($app['db'], $config['saga']);
        });
    }

    // Similar registration for other engines...
}
```

### Initialization

Engines are lazy-loaded on first access:

```php
class BusinessOrchestration
{
    protected ?SagaEngine $saga = null;

    public function saga(): SagaEngine
    {
        if ($this->saga === null) {
            $this->saga = app(SagaEngine::class);
        }

        return $this->saga;
    }
}
```

### Configuration

Each engine has its own configuration section:

```php
// config/business-orchestration.php

return [
    'engines' => [
        'saga' => true,
        'workflow' => true,
        // ...
    ],

    'saga' => [
        'auto_compensation' => true,
        'timeout' => 300,
        // ...
    ],

    'workflow' => [
        'auto_transition' => true,
        'guard_validation' => true,
        // ...
    ],
];
```

## Engine Communication

### Direct Communication

Engines can directly call each other:

```php
class SagaEngine
{
    public function __construct(
        protected DatabaseManager $db,
        protected array $config,
        protected ?EventSourcingEngine $eventSourcing = null
    ) {
        $this->eventSourcing = app(EventSourcingEngine::class);
    }

    public function executeSaga(Saga $saga): void
    {
        // Execute saga steps...

        // Log to event sourcing
        $this->eventSourcing->storeEvent(
            'SagaCompleted',
            'saga',
            $saga->id,
            ['saga_name' => $saga->name]
        );
    }
}
```

### Event-Based Communication

Engines communicate via Laravel events:

```php
// Saga engine dispatches event
event(new SagaCompleted($saga));

// Event sourcing engine listens
class EventSourcingEngine
{
    public function boot()
    {
        Event::listen(SagaCompleted::class, function ($event) {
            $this->storeEvent(
                'SagaCompleted',
                'saga',
                $event->saga->id,
                ['data' => $event->saga->data]
            );
        });
    }
}
```

### Shared State

Engines can share state through the database:

```php
// Workflow engine stores state
$workflow = $workflowEngine->createWorkflow(['entity_type' => 'order', 'entity_id' => 1]);

// Saga engine can access it
$workflow = DB::table('workflows')
    ->where('entity_type', 'order')
    ->where('entity_id', 1)
    ->first();
```

## Engine Interfaces

### Common Interface Pattern

All engines implement a consistent interface:

```php
interface EngineInterface
{
    public function getName(): string;
    public function getVersion(): string;
    public function isEnabled(): bool;
    public function getConfig(): array;
    public function validateConfig(): bool;
}
```

### Storage Interface

Engines use a common storage interface:

```php
interface StorageDriverInterface
{
    public function save(string $table, array $data): bool;
    public function retrieve(string $table, array $conditions): ?array;
    public function update(string $table, array $conditions, array $data): bool;
    public function delete(string $table, array $conditions): bool;
}
```

## Engine Dependencies

### Resolving Dependencies

Some engines depend on others:

```php
// Event Sourcing may use Version Engine for snapshots
class EventSourcingEngine
{
    public function __construct(
        protected StorageDriverInterface $storage,
        protected ?VersionEngine $version = null
    ) {
        if (config('business-orchestration.engines.version')) {
            $this->version = app(VersionEngine::class);
        }
    }

    public function createSnapshot($aggregate): void
    {
        if ($this->version) {
            $this->version->createVersion($aggregate, 'Event sourcing snapshot');
        }
    }
}
```

### Dependency Graph

```
Saga Engine
    ↓ (optional)
Event Sourcing Engine
    ↓ (optional)
Version Engine

Workflow Engine
    ↓ (optional)
Rule Engine
    ↓ (optional)
Dependency Engine

Sync Engine
    ↓ (optional)
Event Sourcing Engine
```

## Engine States

### Enabled/Disabled

Control engine availability:

```php
// config/business-orchestration.php
'engines' => [
    'saga' => env('ORCHESTRATION_SAGA_ENABLED', true),
    'workflow' => env('ORCHESTRATION_WORKFLOW_ENABLED', true),
],

// Check if enabled
if (config('business-orchestration.engines.saga')) {
    $saga = BusinessOrchestration::saga();
}
```

### Healthy/Unhealthy

Monitor engine health:

```php
class EngineHealthCheck
{
    public function check(string $engine): array
    {
        return [
            'name' => $engine,
            'status' => $this->isHealthy($engine) ? 'healthy' : 'unhealthy',
            'metrics' => $this->getMetrics($engine),
        ];
    }

    protected function isHealthy(string $engine): bool
    {
        try {
            // Test database connectivity
            DB::connection()->getPdo();

            // Test engine-specific health
            return match($engine) {
                'saga' => $this->checkSagaHealth(),
                'workflow' => $this->checkWorkflowHealth(),
                default => true,
            };
        } catch (\Exception $e) {
            return false;
        }
    }
}
```

## Engine Isolation

### Namespace Isolation

Each engine has its own namespace:

```text
Dimita\BusinessOrchestration\
├── Engines\
│   ├── Saga\
│   │   ├── SagaEngine.php
│   │   ├── SagaStep.php
│   │   └── CompensationHandler.php
│   ├── Workflow\
│   │   ├── WorkflowEngine.php
│   │   └── StateMachine.php
│   └── ...
```

### Database Isolation

Each engine has its own tables:

```sql
-- Saga tables
CREATE TABLE sagas (...);
CREATE TABLE saga_steps (...);

-- Workflow tables
CREATE TABLE workflows (...);
CREATE TABLE workflow_transitions (...);

-- Event Sourcing tables
CREATE TABLE event_store (...);
CREATE TABLE snapshots (...);
```

### Configuration Isolation

Each engine has its own configuration:

```php
config('business-orchestration.saga.timeout');
config('business-orchestration.workflow.guard_validation');
config('business-orchestration.sync.conflict_resolution');
```

## Engine Extension

### Creating Custom Engines

You can create custom engines:

```php
namespace App\Engines;

use Dimita\BusinessOrchestration\Contracts\EngineInterface;

class NotificationEngine implements EngineInterface
{
    public function __construct(
        protected StorageDriverInterface $storage,
        protected array $config
    ) {}

    public function sendNotification(string $type, array $data): void
    {
        // Custom engine logic
    }

    public function getName(): string
    {
        return 'notification';
    }
}
```

### Registering Custom Engines

Register in your service provider:

```php
// app/Providers/AppServiceProvider.php

public function register()
{
    $this->app->singleton(NotificationEngine::class, function ($app) {
        return new NotificationEngine(
            $app['business-orchestration.storage'],
            config('business-orchestration.notification')
        );
    });
}

public function boot()
{
    // Extend BusinessOrchestration
    BusinessOrchestration::macro('notification', function () {
        return app(NotificationEngine::class);
    });
}
```

### Using Custom Engines

```php
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

BusinessOrchestration::notification()->sendNotification('email', [
    'to' => 'user@example.com',
    'subject' => 'Order Confirmed',
]);
```

## Engine Performance

### Lazy Loading

Engines are only loaded when accessed:

```php
// No engines loaded yet
$orchestration = app('business-orchestration');

// Saga engine loaded now
$saga = $orchestration->saga();

// Workflow engine loaded now
$workflow = $orchestration->workflow();
```

### Connection Pooling

Engines share database connections:

```php
class BusinessOrchestration
{
    protected ?Connection $connection = null;

    protected function getConnection(): Connection
    {
        if ($this->connection === null) {
            $this->connection = DB::connection(
                config('business-orchestration.drivers.database.connection')
            );
        }

        return $this->connection;
    }
}
```

### Caching

Engines use shared caching:

```php
class BaseEngine
{
    protected function cache(string $key, callable $callback, int $ttl = 3600)
    {
        $cacheKey = 'orchestration:' . $this->getName() . ':' . $key;

        return Cache::remember($cacheKey, $ttl, $callback);
    }
}
```

## Engine Monitoring

### Metrics Collection

Track engine metrics:

```php
class EngineMetrics
{
    public function recordSagaExecution(Saga $saga, float $duration): void
    {
        DB::table('orchestration_metrics')->insert([
            'engine' => 'saga',
            'operation' => 'execution',
            'entity_id' => $saga->id,
            'duration' => $duration,
            'success' => $saga->status === 'completed',
            'created_at' => now(),
        ]);
    }
}
```

### Health Checks

Implement health check endpoints:

```php
Route::get('/health/orchestration', function () {
    $engines = ['saga', 'workflow', 'event_sourcing', 'version', 'rule', 'sync', 'dependency'];

    $health = collect($engines)->map(function ($engine) {
        return [
            'engine' => $engine,
            'enabled' => config("business-orchestration.engines.{$engine}"),
            'status' => app(EngineHealthCheck::class)->check($engine),
        ];
    });

    return response()->json([
        'overall' => $health->every(fn($e) => $e['status']['status'] === 'healthy') ? 'healthy' : 'degraded',
        'engines' => $health,
    ]);
});
```

## Engine Testing

### Unit Testing Engines

```php
use Dimita\BusinessOrchestration\Engines\Saga\SagaEngine;
use Tests\TestCase;

class SagaEngineTest extends TestCase
{
    protected SagaEngine $engine;

    public function setUp(): void
    {
        parent::setUp();
        $this->engine = app(SagaEngine::class);
    }

    public function test_can_start_saga(): void
    {
        $saga = $this->engine->startSaga('TestSaga', $steps, $data);

        $this->assertNotNull($saga->id);
        $this->assertEquals('running', $saga->status);
    }
}
```

### Integration Testing

```php
public function test_engines_work_together(): void
{
    // Start saga
    $saga = BusinessOrchestration::saga()->startSaga('Order', $steps, $data);

    // Check event was stored
    $events = BusinessOrchestration::eventSourcing()
        ->getEvents('saga', $saga->id);

    $this->assertCount(1, $events);

    // Check version was created
    $versions = BusinessOrchestration::version()
        ->listVersions($saga);

    $this->assertNotEmpty($versions);
}
```

## Engine Best Practices

### 1. Keep Engines Independent

Each engine should work without requiring others:

```php
// Good: Optional dependency
if (config('business-orchestration.engines.event_sourcing')) {
    $this->eventSourcing->storeEvent(...);
}

// Bad: Hard dependency
$this->eventSourcing->storeEvent(...); // Fails if engine disabled
```

### 2. Use Consistent APIs

Follow the same patterns across engines:

```php
// All engines follow similar patterns
$saga = BusinessOrchestration::saga()->startSaga(...);
$workflow = BusinessOrchestration::workflow()->createWorkflow(...);
$version = BusinessOrchestration::version()->createVersion(...);
```

### 3. Handle Failures Gracefully

```php
try {
    $saga = BusinessOrchestration::saga()->startSaga(...);
} catch (SagaException $e) {
    // Handle saga-specific errors
    Log::error('Saga failed', ['error' => $e->getMessage()]);
    throw $e;
}
```

### 4. Use Dependency Injection

```php
// Good: Injected dependency
public function __construct(protected SagaEngine $saga) {}

// Bad: Static access
$saga = BusinessOrchestration::saga();
```

## Next Steps

- [Independent vs Combined](/docs/independent-vs-combined) - When to use engines together
- [Saga Engine](/docs/saga-engine) - Learn about the Saga engine
- [Workflow Engine](/docs/workflow-engine) - Master workflow orchestration
- [Custom Drivers](/docs/custom-drivers) - Create custom engines

---

**Questions?** [Join the discussion](https://github.com/DIMITA/laravel-business-orchestration-engine/discussions)
