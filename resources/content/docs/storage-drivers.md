# Storage Drivers

The Laravel Business Orchestration Engine supports multiple storage backends through a flexible driver system. This guide covers all available drivers and how to create custom ones.

## Available Drivers

The package includes three built-in storage drivers:

1. **Database Driver** - Default, uses relational database
2. **Redis Driver** - Fast in-memory storage
3. **Queue Driver** - Async processing via Laravel queues

## Database Driver

The database driver stores all orchestration data in your relational database.

### Configuration

```php
// config/business-orchestration.php
'driver' => 'database',

'drivers' => [
    'database' => [
        'connection' => env('DB_CONNECTION', 'mysql'),
        'table_prefix' => '',
        'enable_foreign_keys' => true,
    ],
],
```

### Environment Variables

```env
BUSINESS_ORCHESTRATION_DRIVER=database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

### Supported Databases

- **MySQL** 5.7+ or 8.0+
- **PostgreSQL** 10+
- **SQLite** 3.8+
- **SQL Server** 2017+
- **MariaDB** 10.3+

### Database-Specific Configuration

#### MySQL

```php
'mysql' => [
    'driver' => 'mysql',
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => env('DB_PORT', '3306'),
    'database' => env('DB_DATABASE', 'forge'),
    'username' => env('DB_USERNAME', 'forge'),
    'password' => env('DB_PASSWORD', ''),
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'engine' => 'InnoDB',
    'options' => [
        PDO::ATTR_EMULATE_PREPARES => true,
    ],
],
```

#### PostgreSQL

```php
'pgsql' => [
    'driver' => 'pgsql',
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => env('DB_PORT', '5432'),
    'database' => env('DB_DATABASE', 'forge'),
    'username' => env('DB_USERNAME', 'forge'),
    'password' => env('DB_PASSWORD', ''),
    'charset' => 'utf8',
    'prefix' => '',
    'schema' => 'public',
    'sslmode' => 'prefer',
],
```

#### SQLite

```php
'sqlite' => [
    'driver' => 'sqlite',
    'database' => env('DB_DATABASE', database_path('database.sqlite')),
    'prefix' => '',
    'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
],
```

### Advantages

- **ACID compliance** - Full transaction support
- **Relationships** - Foreign key constraints
- **Query capabilities** - Complex queries with joins
- **Backup friendly** - Standard database backups
- **Tool support** - Works with all database tools

### Disadvantages

- **Slower** - Disk I/O overhead
- **Scaling complexity** - Requires database scaling
- **Connection limits** - Database connection pooling needed

### Best For

- Production applications
- Applications requiring ACID guarantees
- Complex queries and reporting
- Long-term data retention

## Redis Driver

The Redis driver stores data in-memory for high-performance access.

### Configuration

```php
// config/business-orchestration.php
'driver' => 'redis',

'drivers' => [
    'redis' => [
        'connection' => env('REDIS_CONNECTION', 'default'),
        'prefix' => 'orchestration:',
        'ttl' => 86400, // 24 hours
        'serializer' => 'json', // json, php, igbinary
    ],
],
```

### Environment Variables

```env
BUSINESS_ORCHESTRATION_DRIVER=redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
REDIS_CONNECTION=cache
```

### Redis Configuration

```php
// config/database.php
'redis' => [
    'client' => env('REDIS_CLIENT', 'phpredis'),

    'default' => [
        'host' => env('REDIS_HOST', '127.0.0.1'),
        'password' => env('REDIS_PASSWORD', null),
        'port' => env('REDIS_PORT', 6379),
        'database' => env('REDIS_DB', 0),
    ],

    'cache' => [
        'host' => env('REDIS_HOST', '127.0.0.1'),
        'password' => env('REDIS_PASSWORD', null),
        'port' => env('REDIS_PORT', 6379),
        'database' => env('REDIS_CACHE_DB', 1),
    ],
],
```

### Data Structure

Redis stores data using hash sets:

```
orchestration:saga:{id} => {
    "id": 1,
    "name": "OrderProcessing",
    "status": "completed",
    "data": {...}
}

orchestration:workflow:{id} => {...}
orchestration:event:{id} => {...}
```

### Serialization Options

#### JSON Serializer (Default)

```php
'serializer' => 'json',
```

**Pros:** Human-readable, debuggable
**Cons:** Slower, larger size

#### PHP Serializer

```php
'serializer' => 'php',
```

**Pros:** Fast, preserves PHP objects
**Cons:** Not human-readable, security concerns

#### Igbinary Serializer

```php
'serializer' => 'igbinary',
```

**Pros:** Fastest, smallest size
**Cons:** Requires igbinary extension

### TTL Management

```php
// Set custom TTL
config(['business-orchestration.drivers.redis.ttl' => 3600]); // 1 hour

// Disable TTL (data never expires)
config(['business-orchestration.drivers.redis.ttl' => null]);
```

### Advantages

- **Very fast** - In-memory operations
- **Low latency** - Sub-millisecond response times
- **Scalable** - Easy to add Redis instances
- **Pub/Sub support** - Real-time event distribution

### Disadvantages

- **Volatile** - Data lost on restart (unless using persistence)
- **Memory constraints** - Limited by available RAM
- **Cost** - May require separate Redis instances
- **TTL management** - Data expiration needs handling

### Best For

- High-traffic applications
- Temporary/session data
- Caching layer
- Real-time applications
- Development/testing

## Queue Driver

The queue driver processes orchestration operations asynchronously.

### Configuration

```php
// config/business-orchestration.php
'driver' => 'queue',

'drivers' => [
    'queue' => [
        'connection' => env('QUEUE_CONNECTION', 'redis'),
        'queue' => 'orchestration',
        'retry_after' => 90,
        'max_attempts' => 3,
    ],
],
```

### Environment Variables

```env
BUSINESS_ORCHESTRATION_DRIVER=queue
QUEUE_CONNECTION=redis
REDIS_QUEUE=orchestration
```

### Queue Configuration

```php
// config/queue.php
'connections' => [
    'redis' => [
        'driver' => 'redis',
        'connection' => 'default',
        'queue' => env('REDIS_QUEUE', 'default'),
        'retry_after' => 90,
        'block_for' => null,
    ],

    'database' => [
        'driver' => 'database',
        'table' => 'jobs',
        'queue' => 'default',
        'retry_after' => 90,
    ],

    'sqs' => [
        'driver' => 'sqs',
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'prefix' => env('SQS_PREFIX'),
        'queue' => env('SQS_QUEUE'),
        'region' => env('AWS_DEFAULT_REGION'),
    ],
],
```

### Starting Queue Workers

```bash
# Single worker
php artisan queue:work redis --queue=orchestration

# Multiple workers
php artisan queue:work redis --queue=orchestration --tries=3 --timeout=90

# Supervisor configuration
[program:orchestration-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/artisan queue:work redis --queue=orchestration --sleep=3 --tries=3
autostart=true
autorestart=true
numprocs=8
user=www-data
```

### Advantages

- **Non-blocking** - Immediate response to client
- **Scalable** - Add more workers
- **Resilient** - Automatic retries
- **Load distribution** - Work distributed across workers

### Disadvantages

- **Complexity** - Requires queue infrastructure
- **Delayed execution** - Not immediate
- **Monitoring needed** - Failed jobs need attention
- **Resource overhead** - Queue workers consume resources

### Best For

- Long-running operations
- Background processing
- High-volume processing
- Decoupled architecture

## Hybrid Approach

Combine multiple drivers for optimal performance:

```php
class HybridStorageService
{
    public function saveSaga(Saga $saga): void
    {
        // Save to database for persistence
        DB::table('sagas')->insert($saga->toArray());

        // Cache in Redis for fast access
        Redis::setex(
            "orchestration:saga:{$saga->id}",
            3600,
            json_encode($saga)
        );

        // Queue for async processing
        dispatch(new ProcessSagaJob($saga));
    }

    public function getSaga(int $id): ?Saga
    {
        // Try Redis first
        $cached = Redis::get("orchestration:saga:{$id}");
        if ($cached) {
            return json_decode($cached);
        }

        // Fallback to database
        $saga = DB::table('sagas')->find($id);

        // Cache for next time
        if ($saga) {
            Redis::setex(
                "orchestration:saga:{$id}",
                3600,
                json_encode($saga)
            );
        }

        return $saga;
    }
}
```

## Custom Storage Driver

Create a custom driver for specific needs.

### Step 1: Create Driver Class

```php
namespace App\Orchestration\Drivers;

use Dimita\BusinessOrchestration\Contracts\StorageDriverInterface;

class MongoDBDriver implements StorageDriverInterface
{
    protected $client;
    protected $database;

    public function __construct(array $config)
    {
        $this->client = new \MongoDB\Client($config['connection']);
        $this->database = $this->client->selectDatabase($config['database']);
    }

    public function save(string $collection, array $data): bool
    {
        $result = $this->database
            ->selectCollection($collection)
            ->insertOne($data);

        return $result->getInsertedCount() === 1;
    }

    public function retrieve(string $collection, array $conditions): ?array
    {
        $document = $this->database
            ->selectCollection($collection)
            ->findOne($conditions);

        return $document ? $document->getArrayCopy() : null;
    }

    public function update(string $collection, array $conditions, array $data): bool
    {
        $result = $this->database
            ->selectCollection($collection)
            ->updateOne($conditions, ['$set' => $data]);

        return $result->getModifiedCount() > 0;
    }

    public function delete(string $collection, array $conditions): bool
    {
        $result = $this->database
            ->selectCollection($collection)
            ->deleteOne($conditions);

        return $result->getDeletedCount() > 0;
    }

    public function query(string $collection, array $conditions = [], array $options = []): array
    {
        $cursor = $this->database
            ->selectCollection($collection)
            ->find($conditions, $options);

        return iterator_to_array($cursor);
    }
}
```

### Step 2: Register Driver

```php
// app/Providers/AppServiceProvider.php

use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;
use App\Orchestration\Drivers\MongoDBDriver;

public function register()
{
    BusinessOrchestration::extend('mongodb', function ($app, $config) {
        return new MongoDBDriver($config['drivers']['mongodb']);
    });
}
```

### Step 3: Configure Driver

```php
// config/business-orchestration.php
'driver' => env('BUSINESS_ORCHESTRATION_DRIVER', 'mongodb'),

'drivers' => [
    'mongodb' => [
        'connection' => env('MONGODB_CONNECTION', 'mongodb://localhost:27017'),
        'database' => env('MONGODB_DATABASE', 'orchestration'),
    ],
],
```

### Step 4: Use Custom Driver

```env
BUSINESS_ORCHESTRATION_DRIVER=mongodb
MONGODB_CONNECTION=mongodb://localhost:27017
MONGODB_DATABASE=orchestration
```

## Driver Comparison

| Feature | Database | Redis | Queue |
|---------|----------|-------|-------|
| **Speed** | Medium | Very Fast | Async |
| **Persistence** | Permanent | Configurable | Permanent |
| **Scalability** | Vertical | Horizontal | Horizontal |
| **Complexity** | Low | Medium | High |
| **ACID** | Yes | Limited | Via Database |
| **Cost** | Low | Medium | Medium |
| **Best For** | Production | High Traffic | Background |

## Performance Tips

### Database Driver

```php
// Enable query caching
config(['business-orchestration.cache.enabled' => true]);

// Use indexes
Schema::table('sagas', function (Blueprint $table) {
    $table->index(['status', 'created_at']);
    $table->index('saga_name');
});

// Chunk large queries
DB::table('sagas')->where('status', 'completed')
    ->orderBy('id')
    ->chunk(1000, function ($sagas) {
        // Process sagas
    });
```

### Redis Driver

```php
// Use pipeline for bulk operations
Redis::pipeline(function ($pipe) {
    foreach ($sagas as $saga) {
        $pipe->setex("orchestration:saga:{$saga->id}", 3600, json_encode($saga));
    }
});

// Use hash for related data
Redis::hmset("orchestration:saga:1", [
    'id' => 1,
    'name' => 'OrderProcessing',
    'status' => 'completed',
]);
```

### Queue Driver

```php
// Batch dispatching
Bus::batch([
    new ProcessSagaJob($saga1),
    new ProcessSagaJob($saga2),
    new ProcessSagaJob($saga3),
])->dispatch();

// Priority queues
dispatch(new CriticalSagaJob($saga))->onQueue('high');
dispatch(new RegularSagaJob($saga))->onQueue('default');
```

## Troubleshooting

### Database Connection Issues

```bash
# Test connection
php artisan tinker
>>> DB::connection()->getPdo();

# Clear config cache
php artisan config:clear
```

### Redis Connection Issues

```bash
# Test Redis
php artisan tinker
>>> Redis::ping();

# Check Redis info
redis-cli INFO
```

### Queue Worker Issues

```bash
# Check failed jobs
php artisan queue:failed

# Retry failed jobs
php artisan queue:retry all

# Restart workers
php artisan queue:restart
```

## Next Steps

- [Performance Optimization](/docs/performance-optimization) - Optimize driver performance
- [Custom Drivers](/docs/custom-drivers) - Build advanced custom drivers
- [Best Practices](/docs/best-practices) - Driver best practices

---

**Questions?** [Ask the community](https://github.com/DIMITA/laravel-business-orchestration-engine/discussions)
