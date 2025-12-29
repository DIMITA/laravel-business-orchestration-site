# Installation

This guide will walk you through installing and configuring the Laravel Business Orchestration Engine in your Laravel application.

## Requirements

Before installing, ensure your system meets these requirements:

- **PHP** 8.1 or higher
- **Laravel** 10.x or 11.x
- **Database** MySQL 5.7+, PostgreSQL 10+, or SQLite 3.8+
- **Composer** 2.0 or higher

## Installation Steps

### Step 1: Install via Composer

Install the package using Composer:

```bash
composer require dimita/laravel-business-orchestration-engine
```

### Step 2: Publish Configuration and Migrations

Publish the configuration file and database migrations:

```bash
php artisan vendor:publish --provider="Dimita\BusinessOrchestration\BusinessOrchestrationServiceProvider"
```

This will create:
- `config/business-orchestration.php` - Configuration file
- Migration files in `database/migrations/` directory

### Step 3: Run Migrations

Execute the migrations to create the required database tables:

```bash
php artisan migrate
```

This creates the following tables:
- `sagas` - Saga instances and steps
- `workflows` - Workflow instances and transitions
- `sync_log` - Synchronization history
- `model_versions` - Model version snapshots
- `event_store` - Event sourcing events
- `rules` - Business rules definitions
- `dependencies` - Dependency relationships
- `business_orchestration_cache` - Internal caching

### Step 4: Configure Environment Variables (Optional)

Add these optional environment variables to your `.env` file:

```env
# Enable/disable specific engines
ORCHESTRATION_SAGA_ENABLED=true
ORCHESTRATION_WORKFLOW_ENABLED=true
ORCHESTRATION_SYNC_ENABLED=true
ORCHESTRATION_VERSION_ENABLED=true
ORCHESTRATION_EVENT_SOURCING_ENABLED=true
ORCHESTRATION_RULE_ENABLED=true
ORCHESTRATION_DEPENDENCY_ENABLED=true

# Storage driver (database, redis, queue)
BUSINESS_ORCHESTRATION_DRIVER=database

# Database connection
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

## Verification

Verify the installation by checking if the engines are accessible:

```php
use Dimita\BusinessOrchestration\BusinessOrchestration;

// Test access to engines
$orchestration = app('business-orchestration');

$saga = $orchestration->saga();
$workflow = $orchestration->workflow();
$version = $orchestration->version();
$rule = $orchestration->rule();
$sync = $orchestration->sync();
$eventSourcing = $orchestration->eventSourcing();
$dependency = $orchestration->dependency();

// All should return engine instances
```

## Configuration Options

### Engine Enablement

Control which engines are loaded in `config/business-orchestration.php`:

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

### Storage Drivers

Configure the storage backend:

```php
'driver' => env('BUSINESS_ORCHESTRATION_DRIVER', 'database'),

'drivers' => [
    'database' => [
        'connection' => env('DB_CONNECTION', 'mysql'),
    ],
    'redis' => [
        'connection' => env('REDIS_CONNECTION', 'default'),
    ],
    'queue' => [
        'connection' => env('QUEUE_CONNECTION', 'sync'),
    ],
],
```

## Database Configuration

### MySQL

For MySQL, ensure your configuration in `config/database.php` is correct:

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
],
```

### PostgreSQL

For PostgreSQL:

```php
'pgsql' => [
    'driver' => 'pgsql',
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => env('DB_PORT', '5432'),
    'database' => env('DB_DATABASE', 'forge'),
    'username' => env('DB_USERNAME', 'forge'),
    'password' => env('DB_PASSWORD', ''),
    'charset' => 'utf8',
    'schema' => 'public',
],
```

### SQLite

For SQLite:

```php
'sqlite' => [
    'driver' => 'sqlite',
    'database' => env('DB_DATABASE', database_path('database.sqlite')),
    'prefix' => '',
    'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
],
```

## Queue Configuration (Optional)

For async saga processing, configure your queue:

```env
QUEUE_CONNECTION=redis
```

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
],
```

## Redis Configuration (Optional)

For Redis-based caching and storage:

```env
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

## Troubleshooting

### Migration Errors

If you encounter migration errors:

```bash
# Reset migrations
php artisan migrate:fresh

# Or rollback and re-run
php artisan migrate:rollback
php artisan migrate
```

### Permission Issues

Ensure storage directories have proper permissions:

```bash
chmod -R 775 storage
chmod -R 775 bootstrap/cache
```

### Class Not Found

Clear and rebuild cache:

```bash
php artisan config:clear
php artisan cache:clear
composer dump-autoload
```

## Uninstallation

To remove the package:

```bash
# Rollback migrations
php artisan migrate:rollback --step=8

# Remove package
composer remove dimita/laravel-business-orchestration-engine

# Remove published files
rm config/business-orchestration.php
```

## Next Steps

Now that you've installed the package, you're ready to:

1. [Quick Start Guide](/docs/quick-start) - Build your first workflow
2. [Configuration Guide](/docs/configuration) - Learn about advanced configuration
3. [Architecture Overview](/docs/architecture-overview) - Understand the system design

---

**Need help?** [Open an issue on GitHub](https://github.com/DIMITA/laravel-business-orchestration-engine/issues)
