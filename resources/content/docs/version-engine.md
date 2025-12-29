# Version Engine

The Version Engine provides immutable snapshots of model states, enabling version history tracking, comparison, and rollback capabilities.

## Overview

The Version Engine creates point-in-time snapshots of your models, allowing you to:

- Track complete version history
- Compare versions to see what changed
- Restore previous versions
- Create audit trails
- Implement undo/redo functionality

## Basic Usage

### Creating Versions

```php
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

// Create a version of a model
$version = BusinessOrchestration::version()->createVersion(
    $order,
    'Order confirmed by customer',
    ['user_id' => auth()->id()]
);
```

### Listing Versions

```php
// Get all versions for a model
$versions = BusinessOrchestration::version()->listVersions($order);

foreach ($versions as $version) {
    echo $version->version_number; // 1, 2, 3, etc.
    echo $version->comment; // 'Order confirmed'
    echo $version->created_at;
}
```

### Restoring Versions

```php
// Restore to a specific version
BusinessOrchestration::version()->restoreVersion($order, $versionId);

// Or by version number
BusinessOrchestration::version()->restoreVersionNumber($order, 3);
```

### Comparing Versions

```php
// Compare two versions
$diff = BusinessOrchestration::version()->compareVersions(
    $order,
    $version1->id,
    $version2->id
);

foreach ($diff as $field => $change) {
    echo "{$field}: {$change['old']} → {$change['new']}";
}
```

## Advanced Features

### Automatic Versioning

```php
// Enable automatic versioning on update
config(['business-orchestration.version.auto_versioning' => true]);
config(['business-orchestration.version.version_on_update' => true]);

// Model trait
use Dimita\BusinessOrchestration\Traits\HasVersions;

class Order extends Model
{
    use HasVersions;
}

// Versions are automatically created on save
$order->update(['status' => 'shipped']);
// Version automatically created
```

### Version Compression

```php
// Enable compression to save space
config(['business-orchestration.version.compression' => true]);

// Versions are compressed when stored
$version = BusinessOrchestration::version()->createVersion($order, 'Large data');
```

### Excluding Attributes

```php
// Exclude sensitive attributes from versions
config(['business-orchestration.version.excluded_attributes' => [
    'password',
    'remember_token',
    'api_token',
]]);
```

### Version Metadata

```php
// Store additional metadata
$version = BusinessOrchestration::version()->createVersion(
    $order,
    'Status updated',
    [
        'user_id' => auth()->id(),
        'ip_address' => request()->ip(),
        'reason' => 'Customer request',
    ]
);

// Access metadata
echo $version->metadata['user_id'];
echo $version->metadata['reason'];
```

## Real-World Examples

### Document Version Control

```php
class DocumentVersionService
{
    public function saveDocument(Document $document, string $comment)
    {
        // Create version before saving
        BusinessOrchestration::version()->createVersion(
            $document,
            $comment,
            ['user_id' => auth()->id()]
        );

        $document->save();
    }

    public function getDocumentHistory(Document $document)
    {
        return BusinessOrchestration::version()
            ->listVersions($document)
            ->map(function ($version) {
                return [
                    'version' => $version->version_number,
                    'comment' => $version->comment,
                    'author' => User::find($version->metadata['user_id']),
                    'date' => $version->created_at,
                ];
            });
    }

    public function compareDocuments(Document $document, int $v1, int $v2)
    {
        $version1 = BusinessOrchestration::version()
            ->getVersionByNumber($document, $v1);
        $version2 = BusinessOrchestration::version()
            ->getVersionByNumber($document, $v2);

        return BusinessOrchestration::version()
            ->compareVersions($document, $version1->id, $version2->id);
    }
}
```

### Configuration Snapshots

```php
class ConfigurationService
{
    public function updateConfiguration(array $settings)
    {
        $config = Configuration::first();

        // Create snapshot before changes
        $version = BusinessOrchestration::version()->createVersion(
            $config,
            'Configuration update'
        );

        $config->update($settings);

        return $version;
    }

    public function rollbackConfiguration(int $versionId)
    {
        $config = Configuration::first();

        BusinessOrchestration::version()->restoreVersion($config, $versionId);

        return $config;
    }
}
```

## Best Practices

### 1. Use Descriptive Comments

```php
// Good
BusinessOrchestration::version()->createVersion(
    $order,
    'Customer requested address change from NY to CA'
);

// Bad
BusinessOrchestration::version()->createVersion($order, 'Update');
```

### 2. Version Before Critical Changes

```php
public function updateOrder(Order $order, array $data)
{
    // Create version before update
    BusinessOrchestration::version()->createVersion(
        $order,
        'Before bulk update'
    );

    $order->update($data);
}
```

### 3. Implement Version Limits

```php
// Limit number of versions
config(['business-orchestration.version.max_versions' => 100]);

// Cleanup old versions
BusinessOrchestration::version()->cleanupOldVersions($order, 50);
```

## Next Steps

- [Event Sourcing](/docs/event-sourcing-engine) - Track all changes
- [Best Practices](/docs/best-practices) - Optimization tips
- [API Reference](/docs/api-version-engine) - Complete API

---

**Need help?** [Open an issue](https://github.com/DIMITA/laravel-business-orchestration-engine/issues)
