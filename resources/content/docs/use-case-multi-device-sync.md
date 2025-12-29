# Multi-Device Sync Use Case

Complete example of building a real-time data synchronization system for mobile and web applications with conflict resolution.

## Overview

This use case demonstrates how to use the Sync Engine to keep data synchronized across multiple devices, handle offline scenarios, and resolve conflicts intelligently.

## Architecture

```
Mobile Device A
    ↓ (Changes)
Sync Engine (Conflict Detection)
    ↓
Server
    ↓
Sync Engine (Broadcast)
    ↓
Mobile Device B & Web Client
```

## Implementation

### 1. Syncable Model

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Dimita\BusinessOrchestration\Traits\HasVersions;
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

class Note extends Model
{
    use HasVersions;

    protected $fillable = ['user_id', 'title', 'content', 'color', 'is_pinned'];

    protected $casts = [
        'is_pinned' => 'boolean',
    ];

    protected static function booted()
    {
        static::created(function ($note) {
            BusinessOrchestration::eventSourcing()->storeEvent(
                'NoteCreated',
                Note::class,
                $note->id,
                ['user_id' => $note->user_id]
            );
        });

        static::updated(function ($note) {
            if ($note->isDirty()) {
                BusinessOrchestration::eventSourcing()->storeEvent(
                    'NoteUpdated',
                    Note::class,
                    $note->id,
                    ['changes' => $note->getChanges()]
                );
            }
        });

        static::deleted(function ($note) {
            BusinessOrchestration::eventSourcing()->storeEvent(
                'NoteDeleted',
                Note::class,
                $note->id,
                []
            );
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function syncHistory()
    {
        return $this->hasMany(SyncChange::class, 'entity_id')
            ->where('entity_type', Note::class);
    }
}

namespace App\Models;

class SyncChange extends Model
{
    protected $fillable = [
        'entity_type', 'entity_id', 'device_id', 'action',
        'field', 'old_value', 'new_value', 'timestamp',
        'sync_status', 'conflict_resolution',
    ];

    protected $casts = [
        'timestamp' => 'datetime',
    ];
}
```

### 2. Sync Service

```php
namespace App\Services;

use App\Models\Note;
use App\Models\SyncChange;
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

class NoteSyncService
{
    public function logChange(Note $note, array $changes, string $deviceId): void
    {
        foreach ($changes as $field => $newValue) {
            SyncChange::create([
                'entity_type' => Note::class,
                'entity_id' => $note->id,
                'device_id' => $deviceId,
                'action' => 'update',
                'field' => $field,
                'old_value' => $note->getOriginal($field),
                'new_value' => $newValue,
                'timestamp' => now(),
                'sync_status' => 'pending',
            ]);

            // Log to business orchestration
            BusinessOrchestration::sync()->logChange(
                'note',
                $note->id,
                [$field => $newValue],
                $deviceId
            );
        }
    }

    public function pushChanges(string $deviceId, ?\DateTime $lastSyncTime = null)
    {
        $query = SyncChange::where('device_id', $deviceId)
            ->where('sync_status', 'pending');

        if ($lastSyncTime) {
            $query->where('timestamp', '>=', $lastSyncTime);
        }

        $changes = $query->get();

        foreach ($changes as $change) {
            // Apply to server
            $note = Note::find($change->entity_id);

            if ($note) {
                // Detect conflicts before applying
                $conflicts = BusinessOrchestration::sync()->detectConflicts(
                    'note',
                    $note->id
                );

                if ($conflicts) {
                    // Handle conflict
                    foreach ($conflicts as $conflict) {
                        $this->resolveConflict($conflict);
                    }
                } else {
                    // Apply change
                    $note->update([$change->field => $change->new_value]);
                    $change->update(['sync_status' => 'synced']);
                }
            }
        }

        return $changes;
    }

    public function pullChanges(string $deviceId, ?\DateTime $lastSyncTime = null)
    {
        $query = SyncChange::where('sync_status', 'synced');

        if ($lastSyncTime) {
            $query->where('timestamp', '>=', $lastSyncTime);
        }

        // Exclude changes from the same device
        $query->where('device_id', '!=', $deviceId);

        $changes = $query->get();

        return $changes->map(function ($change) {
            return [
                'entity_type' => $change->entity_type,
                'entity_id' => $change->entity_id,
                'field' => $change->field,
                'new_value' => $change->new_value,
                'timestamp' => $change->timestamp,
                'device_id' => $change->device_id,
            ];
        });
    }

    public function applyChanges(array $changes, string $deviceId): void
    {
        foreach ($changes as $change) {
            $note = Note::find($change['entity_id']);

            if ($note) {
                // Check local changes
                $localConflict = SyncChange::where('entity_type', Note::class)
                    ->where('entity_id', $note->id)
                    ->where('device_id', $deviceId)
                    ->where('field', $change['field'])
                    ->where('timestamp', '>', $change['timestamp'])
                    ->exists();

                if ($localConflict) {
                    // Local changes win (device-specific strategy)
                    BusinessOrchestration::sync()->logChange(
                        'note',
                        $note->id,
                        [$change['field'] => $note->{$change['field']}],
                        $deviceId
                    );
                } else {
                    // Apply remote change
                    $note->update([$change['field'] => $change['new_value']]);
                }
            }
        }
    }

    public function resolveConflict(array $conflict): void
    {
        $strategy = config('sync.conflict_resolution', 'last_write_wins');

        switch ($strategy) {
            case 'last_write_wins':
                // Use the most recent change
                $this->lastWriteWinsResolution($conflict);
                break;

            case 'device_priority':
                // Use prioritized device
                $this->devicePriorityResolution($conflict);
                break;

            case 'manual_review':
                // Mark for manual review
                SyncChange::find($conflict['change_id'])
                    ->update(['sync_status' => 'conflict']);
                break;

            default:
                // Merge changes intelligently
                $this->smartMergeResolution($conflict);
        }
    }

    private function lastWriteWinsResolution(array $conflict): void
    {
        $latest = SyncChange::where('entity_type', Note::class)
            ->where('entity_id', $conflict['entity_id'])
            ->where('field', $conflict['field'])
            ->orderBy('timestamp', 'desc')
            ->first();

        if ($latest) {
            $note = Note::find($conflict['entity_id']);
            $note->update([$latest->field => $latest->new_value]);

            SyncChange::where('entity_type', Note::class)
                ->where('entity_id', $conflict['entity_id'])
                ->where('field', $conflict['field'])
                ->where('id', '!=', $latest->id)
                ->update(['sync_status' => 'conflict_resolved', 'conflict_resolution' => 'last_write_wins']);
        }
    }

    private function devicePriorityResolution(array $conflict): void
    {
        $priorities = config('sync.device_priorities', []);

        $changes = SyncChange::where('entity_type', Note::class)
            ->where('entity_id', $conflict['entity_id'])
            ->where('field', $conflict['field'])
            ->get()
            ->sortBy(fn($change) => $priorities[$change->device_id] ?? 999);

        if ($changes->count() > 0) {
            $winning = $changes->first();
            $note = Note::find($conflict['entity_id']);
            $note->update([$winning->field => $winning->new_value]);

            $changes->skip(1)->each(function ($change) {
                $change->update(['sync_status' => 'conflict_resolved', 'conflict_resolution' => 'device_priority']);
            });
        }
    }

    private function smartMergeResolution(array $conflict): void
    {
        // For complex types like arrays, attempt intelligent merge
        $changes = SyncChange::where('entity_type', Note::class)
            ->where('entity_id', $conflict['entity_id'])
            ->where('field', $conflict['field'])
            ->get();

        $note = Note::find($conflict['entity_id']);

        if (is_array($note->{$conflict['field']})) {
            $merged = [];

            foreach ($changes as $change) {
                if (is_array($change->new_value)) {
                    $merged = array_merge($merged, $change->new_value);
                }
            }

            $note->update([$conflict['field'] => $merged]);

            $changes->each(function ($change) {
                $change->update(['sync_status' => 'conflict_resolved', 'conflict_resolution' => 'smart_merge']);
            });
        }
    }

    public function getSyncStatus(string $deviceId, ?\DateTime $lastSyncTime = null)
    {
        $pending = SyncChange::where('device_id', $deviceId)
            ->where('sync_status', 'pending');

        $conflicts = SyncChange::where('device_id', $deviceId)
            ->where('sync_status', 'conflict');

        if ($lastSyncTime) {
            $pending->where('timestamp', '>=', $lastSyncTime);
            $conflicts->where('timestamp', '>=', $lastSyncTime);
        }

        return [
            'pending_changes' => $pending->count(),
            'conflicts' => $conflicts->count(),
            'last_sync' => SyncChange::where('device_id', $deviceId)
                ->where('sync_status', 'synced')
                ->orderBy('timestamp', 'desc')
                ->first()?->timestamp,
        ];
    }
}
```

### 3. Sync Controller

```php
namespace App\Http\Controllers\Api;

use App\Models\Note;
use App\Services\NoteSyncService;
use Illuminate\Http\Request;

class NoteSyncController
{
    public function __construct(
        protected NoteSyncService $syncService
    ) {}

    public function push(Request $request)
    {
        $validated = $request->validate([
            'device_id' => 'required|string',
            'changes' => 'required|array',
            'last_sync_time' => 'nullable|date',
        ]);

        // Apply client changes
        foreach ($validated['changes'] as $change) {
            $note = Note::find($change['note_id']);

            if ($note && auth()->user()->can('update', $note)) {
                $this->syncService->logChange(
                    $note,
                    $change['updates'],
                    $validated['device_id']
                );
            }
        }

        // Push to server
        $changes = $this->syncService->pushChanges(
            $validated['device_id'],
            isset($validated['last_sync_time'])
                ? \Carbon\Carbon::parse($validated['last_sync_time'])
                : null
        );

        return response()->json([
            'success' => true,
            'synced' => $changes->count(),
            'status' => $this->syncService->getSyncStatus($validated['device_id']),
        ]);
    }

    public function pull(Request $request)
    {
        $validated = $request->validate([
            'device_id' => 'required|string',
            'last_sync_time' => 'nullable|date',
        ]);

        $changes = $this->syncService->pullChanges(
            $validated['device_id'],
            isset($validated['last_sync_time'])
                ? \Carbon\Carbon::parse($validated['last_sync_time'])
                : null
        );

        return response()->json([
            'success' => true,
            'changes' => $changes,
            'timestamp' => now(),
        ]);
    }

    public function sync(Request $request)
    {
        $validated = $request->validate([
            'device_id' => 'required|string',
            'changes' => 'required|array',
            'last_sync_time' => 'nullable|date',
        ]);

        // Bidirectional sync
        $lastSync = isset($validated['last_sync_time'])
            ? \Carbon\Carbon::parse($validated['last_sync_time'])
            : null;

        // Push changes to server
        foreach ($validated['changes'] as $change) {
            $note = Note::find($change['note_id']);

            if ($note && auth()->user()->can('update', $note)) {
                $this->syncService->logChange(
                    $note,
                    $change['updates'],
                    $validated['device_id']
                );
            }
        }

        $this->syncService->pushChanges($validated['device_id'], $lastSync);

        // Pull changes from server
        $serverChanges = $this->syncService->pullChanges($validated['device_id'], $lastSync);
        $this->syncService->applyChanges($serverChanges->toArray(), $validated['device_id']);

        return response()->json([
            'success' => true,
            'pushed' => count($validated['changes']),
            'pulled' => $serverChanges->count(),
            'status' => $this->syncService->getSyncStatus($validated['device_id']),
        ]);
    }

    public function status(Request $request)
    {
        $validated = $request->validate([
            'device_id' => 'required|string',
        ]);

        return response()->json(
            $this->syncService->getSyncStatus($validated['device_id'])
        );
    }
}
```

### 4. API Routes

```php
// routes/api.php
Route::middleware('auth:api')->group(function () {
    Route::post('/sync/push', [NoteSyncController::class, 'push']);
    Route::post('/sync/pull', [NoteSyncController::class, 'pull']);
    Route::post('/sync', [NoteSyncController::class, 'sync']);
    Route::get('/sync/status', [NoteSyncController::class, 'status']);
});
```

## Client-Side Example (JavaScript/TypeScript)

```typescript
class SyncManager {
    private deviceId: string;
    private lastSyncTime: Date | null = null;
    private pendingChanges: Change[] = [];

    constructor(deviceId: string) {
        this.deviceId = deviceId;
    }

    recordChange(noteId: number, updates: Record<string, any>): void {
        this.pendingChanges.push({
            note_id: noteId,
            updates,
        });
    }

    async sync(): Promise<void> {
        const response = await fetch('/api/sync', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                device_id: this.deviceId,
                changes: this.pendingChanges,
                last_sync_time: this.lastSyncTime?.toISOString(),
            }),
        });

        const data = await response.json();

        if (data.success) {
            this.lastSyncTime = new Date();
            this.pendingChanges = [];

            // Apply pulled changes to local state
            console.log(`Synced ${data.pushed} changes up, ${data.pulled} down`);
        }
    }

    async getStatus(): Promise<SyncStatus> {
        const response = await fetch('/api/sync/status', {
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ device_id: this.deviceId }),
        });

        return response.json();
    }
}
```

## Benefits

1. **Real-time sync** - Bidirectional data synchronization
2. **Offline support** - Works when offline, syncs when online
3. **Conflict resolution** - Multiple strategies for handling conflicts
4. **Complete history** - All sync events logged
5. **Device awareness** - Track changes per device
6. **Flexible strategies** - Last-write-wins, device priority, or smart merge

## Next Steps

- [Sync Engine API](/docs/api-sync-engine) - Detailed API documentation
- [Error Handling](/docs/error-handling) - Handling sync errors
- [Best Practices](/docs/best-practices) - Production sync patterns

---

**Need help?** [Open an issue](https://github.com/DIMITA/laravel-business-orchestration-engine/issues)
