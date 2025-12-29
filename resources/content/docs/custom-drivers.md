# Custom Drivers

Learn how to create custom storage drivers for the Laravel Business Orchestration Engine.

## Overview

The Business Orchestration Engine supports custom storage drivers, allowing you to implement your own persistence mechanisms for different engines.

## Creating a Custom Driver

### Step 1: Implement the Driver Interface

Each engine has its own driver interface:

```php
namespace App\Drivers;

use Dimita\BusinessOrchestration\Contracts\SagaStorageDriverInterface;

class MongoDBSagaDriver implements SagaStorageDriverInterface
{
    public function saveSaga(string $sagaId, array $data): void
    {
        // Your MongoDB implementation
        DB::connection('mongodb')
            ->collection('sagas')
            ->updateOrInsert(
                ['saga_id' => $sagaId],
                $data
            );
    }

    public function getSaga(string $sagaId): ?array
    {
        $saga = DB::connection('mongodb')
            ->collection('sagas')
            ->where('saga_id', $sagaId)
            ->first();

        return $saga ? $saga->toArray() : null;
    }

    public function deleteSaga(string $sagaId): void
    {
        DB::connection('mongodb')
            ->collection('sagas')
            ->where('saga_id', $sagaId)
            ->delete();
    }

    public function getAllSagas(): array
    {
        return DB::connection('mongodb')
            ->collection('sagas')
            ->get()
            ->toArray();
    }
}
```

### Step 2: Register the Driver

Register your custom driver in a service provider:

```php
namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Drivers\MongoDBSagaDriver;
use Dimita\BusinessOrchestration\SagaEngine;

class CustomDriverServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('saga.driver.mongodb', function ($app) {
            return new MongoDBSagaDriver();
        });
    }

    public function boot(): void
    {
        SagaEngine::extend('mongodb', function ($app) {
            return $app->make('saga.driver.mongodb');
        });
    }
}
```

### Step 3: Configure the Driver

Update your configuration to use the custom driver:

```php
// config/business-orchestration.php

'saga' => [
    'driver' => 'mongodb',
    'mongodb' => [
        'connection' => 'mongodb',
        'collection' => 'sagas',
    ],
],
```

## Driver Interfaces

### Saga Driver Interface

```php
interface SagaStorageDriverInterface
{
    public function saveSaga(string $sagaId, array $data): void;
    public function getSaga(string $sagaId): ?array;
    public function deleteSaga(string $sagaId): void;
    public function getAllSagas(): array;
}
```

### Workflow Driver Interface

```php
interface WorkflowStorageDriverInterface
{
    public function saveWorkflow(string $workflowId, array $data): void;
    public function getWorkflow(string $workflowId): ?array;
    public function updateWorkflowState(string $workflowId, string $state): void;
    public function deleteWorkflow(string $workflowId): void;
}
```

### Event Sourcing Driver Interface

```php
interface EventStoreDriverInterface
{
    public function appendEvent(string $aggregateId, array $event): void;
    public function getEvents(string $aggregateId): array;
    public function getEventsFrom(string $aggregateId, int $version): array;
    public function getAllEvents(): array;
}
```

## Example: Elasticsearch Driver

Here's an example of an Elasticsearch driver for Event Sourcing:

```php
namespace App\Drivers;

use Dimita\BusinessOrchestration\Contracts\EventStoreDriverInterface;
use Elasticsearch\Client;

class ElasticsearchEventStoreDriver implements EventStoreDriverInterface
{
    protected Client $client;
    protected string $index;

    public function __construct(Client $client, string $index = 'events')
    {
        $this->client = $client;
        $this->index = $index;
    }

    public function appendEvent(string $aggregateId, array $event): void
    {
        $this->client->index([
            'index' => $this->index,
            'body' => array_merge($event, [
                'aggregate_id' => $aggregateId,
                'timestamp' => now()->toIso8601String(),
            ]),
        ]);
    }

    public function getEvents(string $aggregateId): array
    {
        $response = $this->client->search([
            'index' => $this->index,
            'body' => [
                'query' => [
                    'term' => ['aggregate_id' => $aggregateId],
                ],
                'sort' => [
                    'version' => ['order' => 'asc'],
                ],
            ],
        ]);

        return array_map(
            fn($hit) => $hit['_source'],
            $response['hits']['hits']
        );
    }

    public function getEventsFrom(string $aggregateId, int $version): array
    {
        $response = $this->client->search([
            'index' => $this->index,
            'body' => [
                'query' => [
                    'bool' => [
                        'must' => [
                            ['term' => ['aggregate_id' => $aggregateId]],
                            ['range' => ['version' => ['gte' => $version]]],
                        ],
                    ],
                ],
                'sort' => [
                    'version' => ['order' => 'asc'],
                ],
            ],
        ]);

        return array_map(
            fn($hit) => $hit['_source'],
            $response['hits']['hits']
        );
    }

    public function getAllEvents(): array
    {
        $response = $this->client->search([
            'index' => $this->index,
            'body' => [
                'query' => ['match_all' => new \stdClass()],
                'sort' => [
                    'timestamp' => ['order' => 'asc'],
                ],
            ],
        ]);

        return array_map(
            fn($hit) => $hit['_source'],
            $response['hits']['hits']
        );
    }
}
```

## Example: Redis Driver

Redis driver for Version Engine:

```php
namespace App\Drivers;

use Dimita\BusinessOrchestration\Contracts\VersionStorageDriverInterface;
use Illuminate\Support\Facades\Redis;

class RedisVersionDriver implements VersionStorageDriverInterface
{
    protected string $prefix = 'version:';

    public function saveSnapshot(string $entityId, int $version, array $data): void
    {
        $key = $this->getKey($entityId, $version);
        Redis::set($key, json_encode($data));
        Redis::zadd("{$this->prefix}{$entityId}:versions", $version, $version);
    }

    public function getSnapshot(string $entityId, int $version): ?array
    {
        $key = $this->getKey($entityId, $version);
        $data = Redis::get($key);

        return $data ? json_decode($data, true) : null;
    }

    public function getLatestSnapshot(string $entityId): ?array
    {
        $versions = Redis::zrevrange("{$this->prefix}{$entityId}:versions", 0, 0);

        if (empty($versions)) {
            return null;
        }

        return $this->getSnapshot($entityId, (int) $versions[0]);
    }

    public function getAllVersions(string $entityId): array
    {
        return Redis::zrange("{$this->prefix}{$entityId}:versions", 0, -1);
    }

    protected function getKey(string $entityId, int $version): string
    {
        return "{$this->prefix}{$entityId}:{$version}";
    }
}
```

## Testing Custom Drivers

Always test your custom drivers thoroughly:

```php
namespace Tests\Unit\Drivers;

use Tests\TestCase;
use App\Drivers\MongoDBSagaDriver;

class MongoDBSagaDriverTest extends TestCase
{
    protected MongoDBSagaDriver $driver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->driver = new MongoDBSagaDriver();
    }

    public function test_can_save_and_retrieve_saga(): void
    {
        $sagaId = 'test-saga-123';
        $data = [
            'saga_id' => $sagaId,
            'status' => 'pending',
            'steps' => [],
        ];

        $this->driver->saveSaga($sagaId, $data);
        $retrieved = $this->driver->getSaga($sagaId);

        $this->assertEquals($data, $retrieved);
    }

    public function test_can_delete_saga(): void
    {
        $sagaId = 'test-saga-456';
        $data = ['saga_id' => $sagaId, 'status' => 'completed'];

        $this->driver->saveSaga($sagaId, $data);
        $this->driver->deleteSaga($sagaId);

        $this->assertNull($this->driver->getSaga($sagaId));
    }
}
```

## Best Practices

### 1. Handle Errors Gracefully

```php
public function saveSaga(string $sagaId, array $data): void
{
    try {
        $this->connection->insert($data);
    } catch (\Exception $e) {
        logger()->error('Failed to save saga', [
            'saga_id' => $sagaId,
            'error' => $e->getMessage(),
        ]);
        throw new StorageException('Failed to save saga', 0, $e);
    }
}
```

### 2. Implement Connection Pooling

```php
class MongoDBSagaDriver implements SagaStorageDriverInterface
{
    protected function getConnection()
    {
        return app('mongodb.connection.pool')->getConnection();
    }
}
```

### 3. Add Caching Layer

```php
public function getSaga(string $sagaId): ?array
{
    return Cache::remember("saga:{$sagaId}", 3600, function () use ($sagaId) {
        return $this->fetchFromStorage($sagaId);
    });
}
```

### 4. Implement Retry Logic

```php
use Illuminate\Support\Facades\Retry;

public function saveSaga(string $sagaId, array $data): void
{
    Retry::times(3)
        ->sleep(100)
        ->throw(false)
        ->call(function () use ($sagaId, $data) {
            $this->connection->insert($data);
        });
}
```

## Next Steps

- Learn about [Best Practices](best-practices)
- Explore [Performance Optimization](performance-optimization)
- Review [Error Handling](error-handling)
