# Sync Engine API Reference

Complete API documentation for the Sync Engine.

## Overview

The Sync Engine enables data synchronization across devices with intelligent conflict resolution.

## API Methods

### logChange

Record a change for synchronization.

```php
BusinessOrchestration::sync()->logChange(
    string $entityType,
    int|string $entityId,
    array $changes,
    string $deviceId,
    array $metadata = []
): SyncChange
```

**Parameters:**
- `$entityType` - Type of entity (e.g., 'note', 'task')
- `$entityId` - Entity ID
- `$changes` - Dictionary of changed fields
- `$deviceId` - Device identifier
- `$metadata` - Additional metadata

**Example:**
```php
BusinessOrchestration::sync()->logChange(
    'note',
    $note->id,
    ['title' => 'New Title', 'content' => 'New content'],
    'device-iphone-123',
    ['timestamp' => now()]
);
```

### getChanges

Retrieve changes for a device or since a time.

```php
BusinessOrchestration::sync()->getChanges(
    string $deviceId,
    \DateTime|null $since = null,
    array $filters = []
): Collection
```

**Filter Options:**
- `entity_type` - Filter by entity type
- `entity_id` - Filter by specific entity
- `status` - Filter by sync status

**Example:**
```php
// Get all pending changes
$changes = BusinessOrchestration::sync()->getChanges(
    'device-123',
    null,
    ['status' => 'pending']
);

// Get changes since last sync
$lastSync = auth()->user()->last_sync_at;
$newChanges = BusinessOrchestration::sync()->getChanges(
    'device-123',
    $lastSync
);
```

### applyChanges

Apply remote changes to local state.

```php
BusinessOrchestration::sync()->applyChanges(
    array $changes,
    string $deviceId
): array
```

**Returns:** Array of applied changes with conflict information

**Example:**
```php
$remoteChanges = [
    [
        'entity_type' => 'note',
        'entity_id' => 1,
        'changes' => ['title' => 'Updated Title'],
        'timestamp' => '2024-01-15 10:00:00',
    ],
];

$result = BusinessOrchestration::sync()->applyChanges(
    $remoteChanges,
    'local-device'
);
```

### detectConflicts

Find conflicting changes.

```php
BusinessOrchestration::sync()->detectConflicts(
    string $entityType,
    int|string $entityId,
    \DateTime|null $since = null
): Collection
```

**Returns:** Collection of conflicts

**Example:**
```php
$conflicts = BusinessOrchestration::sync()->detectConflicts(
    'note',
    $note->id
);

if ($conflicts->isNotEmpty()) {
    // Handle conflicts
}
```

### resolveConflict

Resolve a conflicting change.

```php
BusinessOrchestration::sync()->resolveConflict(
    int|string $conflictId,
    string $strategy,
    array $resolution = []
): bool
```

**Strategy Options:**
- `last_write_wins` - Use most recent change
- `device_priority` - Use priority device
- `manual` - Manual resolution (provide data)
- `merge` - Intelligent merge

**Example:**
```php
BusinessOrchestration::sync()->resolveConflict(
    $conflict->id,
    'last_write_wins'
);

// Or with manual data
BusinessOrchestration::sync()->resolveConflict(
    $conflict->id,
    'manual',
    ['field' => 'title', 'value' => 'Manually chosen value']
);
```

### markSynced

Mark changes as successfully synced.

```php
BusinessOrchestration::sync()->markSynced(
    array $changeIds,
    string $deviceId = null
): int
```

**Returns:** Number of changes marked as synced

**Example:**
```php
$changeIds = [1, 2, 3];
BusinessOrchestration::sync()->markSynced($changeIds);
```

### getSyncStatus

Get synchronization status for a device.

```php
BusinessOrchestration::sync()->getSyncStatus(
    string $deviceId
): array
```

**Returns:** Status array with pending, conflict counts

**Example:**
```php
$status = BusinessOrchestration::sync()->getSyncStatus('device-123');

echo $status['pending'];     // Number of pending changes
echo $status['conflicts'];   // Number of conflicts
echo $status['last_sync'];   // Last sync timestamp
```

### getDevices

List all syncing devices.

```php
BusinessOrchestration::sync()->getDevices(
    int|string|null $userId = null
): Collection
```

### removeDevice

Unregister a device from syncing.

```php
BusinessOrchestration::sync()->removeDevice(string $deviceId): bool
```

## SyncChange Object

### Properties

```php
$change->id                     // int: Change ID
$change->entity_type            // string: Entity type
$change->entity_id              // int: Entity ID
$change->device_id              // string: Device ID
$change->changes                // array: Changed fields
$change->status                 // string: pending|synced|conflict|failed
$change->conflict_resolution    // string|null: Resolution strategy
$change->created_at             // DateTime: Change time
$change->synced_at              // DateTime|null: Sync time
```

## Conflict Resolution Strategies

### Last Write Wins

```php
// Use the most recent change
BusinessOrchestration::sync()->resolveConflict(
    $conflict->id,
    'last_write_wins'
);

// Automatically chooses the change with latest timestamp
```

### Device Priority

```php
// Define device priorities in config
config(['sync.device_priorities' => [
    'device-iphone' => 1,
    'device-android' => 2,
    'device-web' => 3,
]]);

BusinessOrchestration::sync()->resolveConflict(
    $conflict->id,
    'device_priority'
);
```

### Manual Resolution

```php
// User manually selects value
BusinessOrchestration::sync()->resolveConflict(
    $conflict->id,
    'manual',
    [
        'field' => 'title',
        'value' => 'User selected value',
    ]
);
```

### Intelligent Merge

```php
// Attempt to merge changes intelligently
BusinessOrchestration::sync()->resolveConflict(
    $conflict->id,
    'merge'
);

// For arrays/objects, tries to combine changes
```

## Configuration

Configure in `config/business-orchestration.php`:

```php
'sync' => [
    'driver' => 'database',
    'conflict_resolution' => 'last_write_wins',
    'device_priorities' => [
        'device-primary' => 1,
        'device-secondary' => 2,
    ],
    'history' => [
        'enabled' => true,
        'retention_days' => 90,
    ],
],
```

## Usage Patterns

### Two-Way Sync

```php
class SyncService
{
    public function syncDevice(string $deviceId, array $clientChanges)
    {
        // Step 1: Push client changes to server
        foreach ($clientChanges as $change) {
            BusinessOrchestration::sync()->logChange(
                $change['entity_type'],
                $change['entity_id'],
                $change['changes'],
                $deviceId
            );
        }

        // Step 2: Resolve any conflicts
        $conflicts = BusinessOrchestration::sync()->detectConflicts(
            'note', null, now()->subMinute()
        );

        foreach ($conflicts as $conflict) {
            BusinessOrchestration::sync()->resolveConflict(
                $conflict->id,
                'last_write_wins'
            );
        }

        // Step 3: Get all synced changes
        $lastSync = auth()->user()->last_sync_at;
        $changes = BusinessOrchestration::sync()->getChanges(
            $deviceId,
            $lastSync
        );

        // Step 4: Return changes to client
        return $changes;
    }
}
```

### Offline-First Sync

```php
class OfflineSync
{
    public function recordLocalChange(string $entityType, int $entityId, array $changes)
    {
        // Record change immediately
        BusinessOrchestration::sync()->logChange(
            $entityType,
            $entityId,
            $changes,
            device_id()
        );

        // Update local UI
        $entity = $this->updateLocal($entityType, $entityId, $changes);

        // Queue for sync
        SyncJob::dispatch($entityType, $entityId)->onQueue('sync');
    }

    public function syncWhenOnline()
    {
        // Get all pending changes
        $changes = BusinessOrchestration::sync()->getChanges(
            device_id(),
            null,
            ['status' => 'pending']
        );

        // Push to server
        foreach ($changes as $change) {
            $this->pushToServer($change);
        }

        // Mark as synced
        BusinessOrchestration::sync()->markSynced(
            $changes->pluck('id')->toArray()
        );
    }
}
```

## Events

```php
Event::listen('sync:change_logged', function ($change) {
    Log::info("Change logged: {$change->entity_type}:{$change->entity_id}");
});

Event::listen('sync:conflict_detected', function ($conflict) {
    Log::warning("Sync conflict detected");
});

Event::listen('sync:conflict_resolved', function ($conflict, $strategy) {
    Log::info("Conflict resolved using {$strategy}");
});

Event::listen('sync:device_synced', function ($device) {
    Log::info("Device {$device->id} synced");
});
```

## Performance Optimization

### Batch Operations

```php
// Sync multiple changes at once
$changes = [
    ['entity_type' => 'note', 'entity_id' => 1, 'changes' => [...]],
    ['entity_type' => 'note', 'entity_id' => 2, 'changes' => [...]],
    ['entity_type' => 'task', 'entity_id' => 1, 'changes' => [...]],
];

BusinessOrchestration::sync()->applyChanges($changes, 'device-123');
```

### Incremental Sync

```php
// Only get changes since last sync
$lastSync = now()->subHour();

$changes = BusinessOrchestration::sync()->getChanges(
    'device-123',
    $lastSync
);
```

## Next Steps

- [Sync Engine Documentation](/docs/sync-engine) - Detailed guide
- [Dependency Engine API](/docs/api-dependency-engine) - Dependencies
- [Best Practices](/docs/best-practices) - Production patterns

---

**Need help?** [Open an issue](https://github.com/DIMITA/laravel-business-orchestration-engine/issues)
