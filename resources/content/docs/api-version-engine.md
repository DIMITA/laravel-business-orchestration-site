# Version Engine API Reference

Complete API documentation for the Version Engine.

## Overview

The Version Engine creates immutable snapshots of model states for version control and time-travel capabilities.

## API Methods

### createVersion

Create a new version snapshot.

```php
BusinessOrchestration::version()->createVersion(
    Model $model,
    string $label = '',
    array $metadata = [],
    array $changes = null
): Version
```

**Parameters:**
- `$model` - The model to version
- `$label` - Descriptive label for the version
- `$metadata` - Additional metadata (user_id, reason, etc.)
- `$changes` - Optional: specific changes to track

**Returns:** Version object

**Example:**
```php
$version = BusinessOrchestration::version()->createVersion(
    $document,
    'Published to production',
    ['user_id' => auth()->id(), 'environment' => 'production']
);
```

### getVersion

Retrieve a specific version.

```php
BusinessOrchestration::version()->getVersion(
    string $modelClass,
    int|string $modelId,
    int|string $versionId
): Version|null
```

### listVersions

Get all versions for a model.

```php
BusinessOrchestration::version()->listVersions(
    Model $model,
    int $limit = 50,
    int $offset = 0
): Collection
```

**Example:**
```php
$versions = BusinessOrchestration::version()->listVersions($document);

foreach ($versions as $version) {
    echo $version->label;       // Version label
    echo $version->version_number;  // Sequential number
    echo $version->created_at;  // When created
}
```

### restoreVersion

Restore a model to a previous version.

```php
BusinessOrchestration::version()->restoreVersion(
    Model $model,
    int|string $versionId,
    bool $createNewVersion = true
): Model
```

**Parameters:**
- `$model` - Model to restore
- `$versionId` - Version ID to restore to
- `$createNewVersion` - Create version of the restore action

**Returns:** Updated model

**Example:**
```php
// Restore to previous version
$restored = BusinessOrchestration::version()->restoreVersion(
    $document,
    $versionId
);

// Document is now updated with previous state
echo $restored->content;  // Old content
```

### compareVersions

Compare two versions.

```php
BusinessOrchestration::version()->compareVersions(
    string $modelClass,
    int|string $versionId1,
    int|string $versionId2
): array
```

**Returns:** Array with added, modified, and removed fields

**Example:**
```php
$diff = BusinessOrchestration::version()->compareVersions(
    Document::class,
    $version1->id,
    $version2->id
);

// $diff = [
//     'modified' => ['title' => ['old' => 'Draft', 'new' => 'Final']],
//     'added' => ['published_at' => '2024-01-15'],
//     'removed' => ['draft_notes' => 'Some notes'],
// ]
```

### getDiff

Get detailed changes between two versions.

```php
BusinessOrchestration::version()->getDiff(
    Model $model,
    int|string $fromVersion,
    int|string $toVersion
): Collection
```

**Returns:** Collection of field changes

### getVersionNumber

Get version number for a version.

```php
BusinessOrchestration::version()->getVersionNumber(
    string $modelClass,
    int|string $modelId,
    int|string $versionId
): int
```

### getCurrentVersionNumber

Get the latest version number.

```php
BusinessOrchestration::version()->getCurrentVersionNumber(
    string $modelClass,
    int|string $modelId
): int
```

### hasChanges

Check if model has any versions.

```php
BusinessOrchestration::version()->hasVersions(
    string $modelClass,
    int|string $modelId
): bool
```

## Version Object

### Properties

```php
$version->id                    // int: Version ID
$version->versionable_type      // string: Model class
$version->versionable_id        // int: Model ID
$version->version_number        // int: Sequential version number
$version->label                 // string: Version label
$version->data                  // array: Full model data
$version->metadata              // array: Metadata
$version->created_at            // DateTime: Creation time
```

## Usage Patterns

### Document Versioning

```php
class Document extends Model
{
    use HasVersions;

    public function publish()
    {
        // Create version before publishing
        $version = BusinessOrchestration::version()->createVersion(
            $this,
            'Published version',
            ['user_id' => auth()->id()]
        );

        $this->update(['status' => 'published']);

        return $version;
    }

    public function unpublish()
    {
        // Restore to previous version
        $lastVersion = BusinessOrchestration::version()->listVersions($this, 1)
            ->first();

        if ($lastVersion) {
            BusinessOrchestration::version()->restoreVersion(
                $this,
                $lastVersion->id
            );
        }
    }
}
```

### Change Tracking

```php
class OrderService
{
    public function updateOrder(Order $order, array $data)
    {
        // Create version before changes
        $beforeVersion = BusinessOrchestration::version()->createVersion(
            $order,
            'Before order update'
        );

        // Update
        $order->update($data);

        // Create version after changes
        $afterVersion = BusinessOrchestration::version()->createVersion(
            $order,
            'After order update'
        );

        // Compare
        $changes = BusinessOrchestration::version()->compareVersions(
            Order::class,
            $beforeVersion->id,
            $afterVersion->id
        );

        return $changes;
    }
}
```

### Version History Display

```php
class DocumentController
{
    public function history(Document $document)
    {
        $versions = BusinessOrchestration::version()->listVersions($document);

        return view('document.history', [
            'document' => $document,
            'versions' => $versions->map(function ($version) {
                return [
                    'id' => $version->id,
                    'number' => $version->version_number,
                    'label' => $version->label,
                    'created_at' => $version->created_at,
                    'created_by' => User::find($version->metadata['user_id'] ?? null),
                ];
            }),
        ]);
    }
}
```

## Configuration

Configure in `config/business-orchestration.php`:

```php
'version' => [
    'driver' => 'database',
    'store' => 'versions',
    'auto_version' => true,        // Auto-version on model save
    'retention' => [
        'enabled' => true,
        'keep_days' => 2555,  // ~7 years
        'keep_minimum' => 5,  // Always keep at least 5 versions
    ],
],
```

## Events

```php
Event::listen('version:creating', function ($model, $label) {
    Log::info("Version creating for {$model->id}");
});

Event::listen('version:created', function ($version) {
    Log::info("Version {$version->id} created");
});

Event::listen('version:restoring', function ($version) {
    Log::info("Restoring to version {$version->id}");
});

Event::listen('version:restored', function ($model, $version) {
    Log::info("Model restored to version {$version->id}");
});
```

## Advanced Features

### Auto Versioning

```php
// Enable auto-versioning in config
config(['business-orchestration.version.auto_version' => true]);

// Models automatically versioned on save
$order->update(['status' => 'completed']);
// Version automatically created
```

### Custom Version Data

```php
$version = BusinessOrchestration::version()->createVersion(
    $document,
    'Major revision',
    [
        'user_id' => auth()->id(),
        'reason' => 'Content update',
        'department' => auth()->user()->department,
    ],
    [
        // Only track specific fields
        'title' => $document->title,
        'content' => $document->content,
    ]
);
```

### Version Pruning

```php
// Clean up old versions
php artisan version:prune

// Or programmatically
BusinessOrchestration::version()->prune();
```

## Performance Considerations

### Limiting History

```php
// Get only recent versions
$recent = BusinessOrchestration::version()->listVersions($model, 10);
```

### Batch Operations

```php
// Version before batch operation
$version = BusinessOrchestration::version()->createVersion($model);

// Batch update
$model->update(['status' => 'processing']);

// Version after
BusinessOrchestration::version()->createVersion($model);
```

## Next Steps

- [Version Engine Documentation](/docs/version-engine) - Detailed guide
- [Rule Engine API](/docs/api-rule-engine) - Rules and policies
- [API Reference](/docs/api-sync-engine) - Sync Engine API

---

**Need help?** [Open an issue](https://github.com/DIMITA/laravel-business-orchestration-engine/issues)
