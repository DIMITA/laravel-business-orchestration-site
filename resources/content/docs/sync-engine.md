# Sync Engine

The Sync Engine enables multi-device data synchronization with conflict resolution, perfect for offline-first applications and real-time collaboration.

## Overview

The Sync Engine provides:

- Multi-device synchronization
- Conflict detection and resolution
- Vector clocks for causality tracking
- Incremental sync support
- Offline operation support

## Basic Usage

### Logging Changes

```php
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

// Log a change on device
BusinessOrchestration::sync()->logChange(
    'notes',
    $note->id,
    ['content' => $note->content, 'title' => $note->title],
    'device_A'
);
```

### Syncing Data

```php
// Get changes since last sync
$changes = BusinessOrchestration::sync()->getChanges('device_A', $lastSyncTimestamp);

// Apply changes from server
BusinessOrchestration::sync()->applyChanges($serverChanges, 'device_B');
```

### Conflict Resolution

```php
// Detect conflicts
$conflicts = BusinessOrchestration::sync()->detectConflicts('notes', $noteId);

if ($conflicts) {
    // Resolve using strategy
    BusinessOrchestration::sync()->resolveConflict(
        $conflicts[0]->id,
        'last_write_wins' // or 'merge', 'manual'
    );
}
```

## Conflict Resolution Strategies

### Last Write Wins

```php
config(['business-orchestration.sync.conflict_resolution' => 'last_write_wins']);
```

### Manual Resolution

```php
$conflicts = BusinessOrchestration::sync()->detectConflicts('notes', $noteId);

foreach ($conflicts as $conflict) {
    // Present to user for resolution
    $resolved = $this->getUserChoice($conflict);

    BusinessOrchestration::sync()->resolveConflict(
        $conflict->id,
        'manual',
        $resolved->data
    );
}
```

### Custom Merge

```php
BusinessOrchestration::sync()->resolveConflict(
    $conflict->id,
    'merge',
    $this->mergeData($conflict->local_data, $conflict->remote_data)
);
```

## Real-World Examples

### Note-Taking App

```php
class NoteSyncService
{
    public function syncNote(Note $note, string $deviceId)
    {
        // Log change
        BusinessOrchestration::sync()->logChange(
            'notes',
            $note->id,
            $note->toArray(),
            $deviceId
        );
    }

    public function pullChanges(string $deviceId, int $since)
    {
        $changes = BusinessOrchestration::sync()->getChanges($deviceId, $since);

        foreach ($changes as $change) {
            $this->applyChange($change);
        }
    }

    public function handleConflicts()
    {
        $conflicts = BusinessOrchestration::sync()->getAllConflicts('notes');

        foreach ($conflicts as $conflict) {
            // Auto-merge text conflicts
            $merged = $this->mergeTextContent(
                $conflict->local_data['content'],
                $conflict->remote_data['content']
            );

            BusinessOrchestration::sync()->resolveConflict(
                $conflict->id,
                'merge',
                ['content' => $merged]
            );
        }
    }
}
```

## Best Practices

### 1. Use Vector Clocks

```php
config(['business-orchestration.sync.vector_clock' => true]);
```

### 2. Batch Sync Operations

```php
config(['business-orchestration.sync.batch_sync' => true]);
config(['business-orchestration.sync.batch_size' => 100]);
```

### 3. Handle Offline Scenarios

```php
if (!$this->isOnline()) {
    // Queue for later sync
    $this->queueChange($change);
} else {
    BusinessOrchestration::sync()->logChange(...);
}
```

## Next Steps

- [Event Sourcing](/docs/event-sourcing-engine) - Track sync events
- [Best Practices](/docs/best-practices) - Optimization tips
- [API Reference](/docs/api-sync-engine) - Complete API

---

**Need help?** [Open an issue](https://github.com/DIMITA/laravel-business-orchestration-engine/issues)
