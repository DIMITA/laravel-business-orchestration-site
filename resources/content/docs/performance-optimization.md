# Performance Optimization

Best practices and strategies for optimizing the Laravel Business Orchestration Engine for production environments.

## Database Optimization

### Indexing

```sql
-- Add indexes to frequently queried columns
CREATE INDEX idx_sagas_status ON sagas(status);
CREATE INDEX idx_sagas_created_at ON sagas(created_at);
CREATE INDEX idx_workflows_entity ON workflows(entity_type, entity_id);
CREATE INDEX idx_events_entity ON event_store(entity_type, entity_id);
CREATE INDEX idx_events_occurred ON event_store(occurred_at);
```

### Query Optimization

```php
// Use eager loading
$sagas = Saga::with(['steps', 'transitions'])->get();

// Use chunk for large datasets
DB::table('sagas')->where('status', 'completed')
    ->orderBy('id')
    ->chunk(1000, function ($sagas) {
        // Process sagas
    });

// Use select to limit columns
$sagas = DB::table('sagas')
    ->select('id', 'name', 'status')
    ->where('status', 'running')
    ->get();
```

### Connection Pooling

```php
// config/database.php
'mysql' => [
    'options' => [
        PDO::ATTR_PERSISTENT => true,
    ],
],
```

## Caching

### Enable Caching

```php
// config/business-orchestration.php
'cache' => [
    'enabled' => true,
    'store' => 'redis',
    'ttl' => 3600,
    'prefix' => 'orchestration:',
],
```

### Cache Strategies

```php
// Cache compiled rules
config(['business-orchestration.rule.cache_compiled_rules' => true]);

// Cache dependency graphs
config(['business-orchestration.dependency.dependency_cache' => true]);

// Use cache for frequent reads
$saga = Cache::remember("saga:{$id}", 3600, function () use ($id) {
    return BusinessOrchestration::saga()->getSaga($id);
});
```

## Redis Optimization

### Use Redis for Storage

```php
config(['business-orchestration.driver' => 'redis']);

// Configure Redis connection
'redis' => [
    'client' => 'phpredis', // Faster than predis
    'options' => [
        'cluster' => 'redis',
        'prefix' => 'orchestration:',
    ],
],
```

### Pipeline Operations

```php
Redis::pipeline(function ($pipe) {
    foreach ($sagas as $saga) {
        $pipe->setex("saga:{$saga->id}", 3600, json_encode($saga));
    }
});
```

## Queue Optimization

### Multiple Workers

```bash
# Run multiple queue workers
supervisor start orchestration-worker:*

# Or manually
php artisan queue:work redis --queue=orchestration --tries=3 &
php artisan queue:work redis --queue=orchestration --tries=3 &
php artisan queue:work redis --queue=orchestration --tries=3 &
```

### Priority Queues

```php
// High priority
dispatch(new CriticalSagaJob($data))->onQueue('high');

// Normal priority
dispatch(new SagaJob($data))->onQueue('default');

// Low priority
dispatch(new AnalyticsJob($data))->onQueue('low');
```

## Async Processing

### Enable Async Execution

```php
config(['business-orchestration.saga.async_execution' => true]);
```

### Batch Operations

```php
// Batch saga executions
Bus::batch([
    new ProcessSagaJob($saga1),
    new ProcessSagaJob($saga2),
    new ProcessSagaJob($saga3),
])->dispatch();
```

## Code Optimization

### Lazy Loading

```php
// Only load what you need
$orchestration = app('business-orchestration');

// Saga engine loaded only when accessed
$saga = $orchestration->saga();
```

### Minimize Database Queries

```php
// Bad: N+1 query problem
foreach ($orders as $order) {
    $workflow = BusinessOrchestration::workflow()->getWorkflow('order', $order->id);
}

// Good: Batch query
$orderIds = $orders->pluck('id');
$workflows = DB::table('workflows')
    ->whereIn('entity_id', $orderIds)
    ->where('entity_type', 'order')
    ->get()
    ->keyBy('entity_id');

foreach ($orders as $order) {
    $workflow = $workflows[$order->id] ?? null;
}
```

## Memory Optimization

### Chunk Large Operations

```php
Order::chunk(100, function ($orders) {
    foreach ($orders as $order) {
        BusinessOrchestration::saga()->startSaga(...);
    }
});
```

### Unset Variables

```php
foreach ($largeDataset as $item) {
    // Process item
    $result = process($item);

    // Free memory
    unset($item, $result);
}
```

## Monitoring

### Performance Metrics

```php
class PerformanceMonitor
{
    public function trackSagaPerformance($saga, $duration)
    {
        Metrics::timing('saga.duration', $duration, [
            'saga_name' => $saga->name,
            'status' => $saga->status,
        ]);

        if ($duration > 5000) { // 5 seconds
            Log::warning('Slow saga', [
                'saga_id' => $saga->id,
                'duration' => $duration,
            ]);
        }
    }
}
```

## Best Practices

### 1. Use Appropriate Storage Driver

```php
// Development: Database
config(['business-orchestration.driver' => 'database']);

// Production: Redis
config(['business-orchestration.driver' => 'redis']);
```

### 2. Enable Compression

```php
config([
    'business-orchestration.version.compression' => true,
    'business-orchestration.sync.compression' => true,
]);
```

### 3. Limit Version History

```php
config(['business-orchestration.version.max_versions' => 100]);
```

### 4. Use Snapshots

```php
config([
    'business-orchestration.event_sourcing.snapshot_enabled' => true,
    'business-orchestration.event_sourcing.snapshot_frequency' => 100,
]);
```

## Production Checklist

- [ ] Enable Redis caching
- [ ] Configure queue workers
- [ ] Add database indexes
- [ ] Enable compression
- [ ] Set up monitoring
- [ ] Configure error tracking
- [ ] Optimize timeouts
- [ ] Use async processing
- [ ] Enable crash recovery
- [ ] Set up log rotation

## Next Steps

- [Async Processing](/docs/async-processing) - Background processing
- [Error Handling](/docs/error-handling) - Handle failures
- [Best Practices](/docs/best-practices) - Production tips

---

**Need help?** [Open an issue](https://github.com/DIMITA/laravel-business-orchestration-engine/issues)
