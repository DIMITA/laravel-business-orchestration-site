# Configuration

This guide provides comprehensive information about configuring the Laravel Business Orchestration Engine for your specific needs.

## Configuration File

The main configuration file is located at `config/business-orchestration.php`. This file is created when you publish the package assets:

```bash
php artisan vendor:publish --provider="Dimita\BusinessOrchestration\BusinessOrchestrationServiceProvider"
```

## Core Configuration Options

### Engine Enablement

Control which engines are loaded and available in your application:

```php
'engines' => [
    'saga' => env('ORCHESTRATION_SAGA_ENABLED', true),
    'workflow' => env('ORCHESTRATION_WORKFLOW_ENABLED', true),
    'sync' => env('ORCHESTRATION_SYNC_ENABLED', true),
    'version' => env('ORCHESTRATION_VERSION_ENABLED', true),
    'event_sourcing' => env('ORCHESTRATION_EVENT_SOURCING_ENABLED', true),
    'rule' => env('ORCHESTRATION_RULE_ENABLED', true),
    'dependency' => env('ORCHESTRATION_DEPENDENCY_ENABLED', true),
],
```

Set environment variables to disable specific engines:

```env
ORCHESTRATION_SAGA_ENABLED=true
ORCHESTRATION_WORKFLOW_ENABLED=true
ORCHESTRATION_SYNC_ENABLED=false
ORCHESTRATION_VERSION_ENABLED=true
ORCHESTRATION_EVENT_SOURCING_ENABLED=true
ORCHESTRATION_RULE_ENABLED=true
ORCHESTRATION_DEPENDENCY_ENABLED=false
```

### Storage Driver

Configure the primary storage backend for all engines:

```php
'driver' => env('BUSINESS_ORCHESTRATION_DRIVER', 'database'),
```

Available drivers:
- `database` - Store data in relational database (default)
- `redis` - Store data in Redis for faster access
- `queue` - Process operations asynchronously via Laravel queues

### Driver-Specific Configuration

#### Database Driver

```php
'drivers' => [
    'database' => [
        'connection' => env('DB_CONNECTION', 'mysql'),
        'table_prefix' => env('ORCHESTRATION_TABLE_PREFIX', ''),
        'enable_foreign_keys' => true,
    ],
],
```

**Options:**
- `connection` - Laravel database connection to use
- `table_prefix` - Prefix for all orchestration tables
- `enable_foreign_keys` - Enable foreign key constraints

#### Redis Driver

```php
'drivers' => [
    'redis' => [
        'connection' => env('REDIS_CONNECTION', 'default'),
        'prefix' => 'orchestration:',
        'ttl' => 86400, // 24 hours
        'serializer' => 'json', // json, php, igbinary
    ],
],
```

**Options:**
- `connection` - Redis connection name from `config/database.php`
- `prefix` - Key prefix for all orchestration data
- `ttl` - Default time-to-live for cached data (seconds)
- `serializer` - Data serialization format

#### Queue Driver

```php
'drivers' => [
    'queue' => [
        'connection' => env('QUEUE_CONNECTION', 'sync'),
        'queue' => 'orchestration',
        'retry_after' => 90,
        'max_attempts' => 3,
    ],
],
```

**Options:**
- `connection` - Queue connection to use
- `queue` - Queue name for orchestration jobs
- `retry_after` - Seconds before job timeout
- `max_attempts` - Maximum retry attempts for failed jobs

## Saga Engine Configuration

```php
'saga' => [
    'auto_compensation' => true,
    'isolation_level' => 'serializable',
    'timeout' => 300, // 5 minutes
    'retry_policy' => [
        'max_attempts' => 3,
        'backoff' => 'exponential', // linear, exponential, fixed
        'initial_delay' => 1000, // milliseconds
        'max_delay' => 60000, // 1 minute
    ],
    'async_execution' => env('SAGA_ASYNC_ENABLED', false),
    'middleware' => [],
    'crash_recovery' => [
        'enabled' => true,
        'check_interval' => 60, // seconds
        'stale_threshold' => 300, // 5 minutes
    ],
],
```

**Key Options:**

- `auto_compensation` - Automatically run compensation when a step fails
- `isolation_level` - Transaction isolation level (serializable, repeatable_read, read_committed)
- `timeout` - Maximum saga execution time in seconds
- `retry_policy` - Configuration for automatic retries
- `async_execution` - Execute saga steps asynchronously via queues
- `crash_recovery` - Automatically recover crashed sagas

## Workflow Engine Configuration

```php
'workflow' => [
    'auto_transition' => true,
    'guard_validation' => true,
    'event_dispatch' => true,
    'state_persistence' => 'eager', // eager, lazy
    'transition_log' => true,
    'default_initial_state' => 'draft',
    'middleware' => [],
],
```

**Key Options:**

- `auto_transition` - Automatically apply transitions when conditions are met
- `guard_validation` - Validate guards before allowing transitions
- `event_dispatch` - Dispatch Laravel events on state changes
- `state_persistence` - When to persist state changes
- `transition_log` - Log all state transitions

## Event Sourcing Configuration

```php
'event_sourcing' => [
    'snapshot_frequency' => 100, // Create snapshot every N events
    'snapshot_enabled' => true,
    'event_serializer' => 'json', // json, php
    'projection_enabled' => true,
    'projection_batch_size' => 1000,
    'store_metadata' => true,
    'encrypt_events' => false,
    'encryption_key' => env('ORCHESTRATION_ENCRYPTION_KEY'),
],
```

**Key Options:**

- `snapshot_frequency` - Create aggregate snapshots every N events
- `event_serializer` - Format for storing event data
- `projection_enabled` - Enable read model projections
- `encrypt_events` - Encrypt sensitive event data
- `store_metadata` - Include metadata (user, IP, timestamp) with events

## Version Engine Configuration

```php
'version' => [
    'auto_versioning' => false,
    'version_on_create' => false,
    'version_on_update' => true,
    'version_on_delete' => true,
    'max_versions' => 100,
    'compression' => true,
    'diff_algorithm' => 'optimal', // optimal, fast
    'excluded_attributes' => ['password', 'remember_token'],
],
```

**Key Options:**

- `auto_versioning` - Automatically version models on changes
- `max_versions` - Maximum versions to keep per model
- `compression` - Compress version data to save space
- `diff_algorithm` - Algorithm for computing diffs
- `excluded_attributes` - Attributes to exclude from versioning

## Rule Engine Configuration

```php
'rule' => [
    'cache_compiled_rules' => true,
    'cache_ttl' => 3600, // 1 hour
    'validation_mode' => 'strict', // strict, lenient
    'allow_dynamic_rules' => true,
    'max_rule_depth' => 10,
    'operators' => [
        'comparison' => ['=', '!=', '>', '<', '>=', '<='],
        'logical' => ['AND', 'OR', 'NOT'],
        'membership' => ['IN', 'NOT_IN'],
        'pattern' => ['LIKE', 'REGEX'],
    ],
],
```

**Key Options:**

- `cache_compiled_rules` - Cache compiled AST for performance
- `validation_mode` - How strictly to validate rule syntax
- `allow_dynamic_rules` - Allow rules to be created at runtime
- `max_rule_depth` - Maximum nested rule depth to prevent recursion

## Sync Engine Configuration

```php
'sync' => [
    'conflict_resolution' => 'last_write_wins', // last_write_wins, merge, manual
    'vector_clock' => true,
    'batch_sync' => true,
    'batch_size' => 100,
    'incremental_sync' => true,
    'compression' => true,
    'encryption' => false,
    'sync_interval' => 300, // 5 minutes
    'offline_support' => true,
],
```

**Key Options:**

- `conflict_resolution` - Strategy for resolving sync conflicts
- `vector_clock` - Use vector clocks for conflict detection
- `batch_sync` - Sync multiple changes in batches
- `incremental_sync` - Only sync changed data
- `offline_support` - Support offline operations with queue

## Dependency Engine Configuration

```php
'dependency' => [
    'cycle_detection' => true,
    'auto_resolve' => false,
    'dependency_cache' => true,
    'max_depth' => 100,
    'validation_on_change' => true,
    'constraint_types' => [
        'requires',
        'conflicts_with',
        'depends_on',
        'blocks',
    ],
],
```

**Key Options:**

- `cycle_detection` - Detect circular dependencies
- `auto_resolve` - Automatically resolve dependencies
- `dependency_cache` - Cache dependency graphs
- `validation_on_change` - Validate dependencies on every change

## Logging Configuration

```php
'logging' => [
    'enabled' => true,
    'channel' => env('ORCHESTRATION_LOG_CHANNEL', 'stack'),
    'level' => env('ORCHESTRATION_LOG_LEVEL', 'info'),
    'log_queries' => env('APP_DEBUG', false),
    'log_performance' => true,
    'slow_query_threshold' => 1000, // milliseconds
],
```

## Cache Configuration

```php
'cache' => [
    'enabled' => true,
    'store' => env('ORCHESTRATION_CACHE_STORE', 'redis'),
    'ttl' => 3600, // 1 hour
    'prefix' => 'orchestration:',
    'tags_enabled' => true,
],
```

## Performance Configuration

```php
'performance' => [
    'lazy_loading' => true,
    'eager_load_relations' => ['steps', 'transitions', 'events'],
    'query_cache' => true,
    'connection_pooling' => true,
    'batch_operations' => true,
    'chunk_size' => 1000,
],
```

## Security Configuration

```php
'security' => [
    'authentication_required' => false,
    'authorization_enabled' => false,
    'audit_trail' => true,
    'ip_whitelist' => [],
    'rate_limiting' => [
        'enabled' => false,
        'max_requests' => 60,
        'decay_seconds' => 60,
    ],
],
```

## Environment-Specific Configuration

### Development Environment

```env
APP_ENV=local
APP_DEBUG=true
ORCHESTRATION_LOG_LEVEL=debug
BUSINESS_ORCHESTRATION_DRIVER=database
SAGA_ASYNC_ENABLED=false
```

### Testing Environment

```env
APP_ENV=testing
APP_DEBUG=true
BUSINESS_ORCHESTRATION_DRIVER=database
DB_CONNECTION=sqlite
QUEUE_CONNECTION=sync
```

### Production Environment

```env
APP_ENV=production
APP_DEBUG=false
ORCHESTRATION_LOG_LEVEL=warning
BUSINESS_ORCHESTRATION_DRIVER=redis
SAGA_ASYNC_ENABLED=true
QUEUE_CONNECTION=redis
REDIS_CONNECTION=cache
```

## Runtime Configuration

You can override configuration at runtime:

```php
use Dimita\BusinessOrchestration\BusinessOrchestration;

// Override saga timeout for specific instance
config(['business-orchestration.saga.timeout' => 600]);

$saga = BusinessOrchestration::saga()->startSaga('LongRunning', $steps, $data);

// Or use fluent configuration
$saga = BusinessOrchestration::saga()
    ->setTimeout(600)
    ->setRetryAttempts(5)
    ->startSaga('LongRunning', $steps, $data);
```

## Configuration Best Practices

### 1. Use Environment Variables

Keep environment-specific values in `.env`:

```env
BUSINESS_ORCHESTRATION_DRIVER=database
SAGA_ASYNC_ENABLED=true
ORCHESTRATION_LOG_LEVEL=info
```

### 2. Enable Caching in Production

```php
'cache' => [
    'enabled' => true,
    'store' => 'redis',
],
```

### 3. Configure Timeouts Appropriately

```php
'saga' => [
    'timeout' => 300, // Adjust based on your needs
],
```

### 4. Enable Crash Recovery

```php
'saga' => [
    'crash_recovery' => [
        'enabled' => true,
    ],
],
```

### 5. Use Async Processing for Long-Running Tasks

```php
'saga' => [
    'async_execution' => true,
],
```

## Advanced Configuration

### Custom Storage Driver

Register a custom storage driver:

```php
// In AppServiceProvider
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

public function boot()
{
    BusinessOrchestration::extend('custom', function ($app) {
        return new CustomStorageDriver($app['config']['business-orchestration.drivers.custom']);
    });
}
```

### Custom Middleware

Add middleware to saga execution:

```php
'saga' => [
    'middleware' => [
        \App\Middleware\SagaLogger::class,
        \App\Middleware\SagaMetrics::class,
    ],
],
```

### Multiple Configurations

Use different configurations for different sagas:

```php
// config/business-orchestration.php
'saga_profiles' => [
    'payment' => [
        'timeout' => 60,
        'retry_policy' => ['max_attempts' => 5],
    ],
    'shipping' => [
        'timeout' => 300,
        'async_execution' => true,
    ],
],
```

## Troubleshooting Configuration

### Configuration Not Loading

Clear configuration cache:

```bash
php artisan config:clear
php artisan config:cache
```

### Environment Variables Not Working

Check `.env` file is in project root and not `.env.example`:

```bash
cp .env.example .env
```

### Driver Not Found

Ensure driver is registered in configuration:

```php
'drivers' => [
    'your_driver' => [
        // configuration
    ],
],
```

## Configuration Validation

Validate your configuration:

```php
use Dimita\BusinessOrchestration\BusinessOrchestration;

$validation = BusinessOrchestration::validateConfig();

if ($validation->fails()) {
    foreach ($validation->errors() as $error) {
        echo $error . "\n";
    }
}
```

## Next Steps

- [Quick Start](/docs/quick-start) - Build your first workflow
- [Architecture Overview](/docs/architecture-overview) - Understand the system design
- [Storage Drivers](/docs/storage-drivers) - Learn about storage options
- [Performance Optimization](/docs/performance-optimization) - Optimize your configuration

---

**Need help?** [Open an issue on GitHub](https://github.com/DIMITA/laravel-business-orchestration-engine/issues)
