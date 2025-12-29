# Dependency Engine

The Dependency Engine manages business constraints and validates dependencies between entities, ensuring business rules are enforced.

## Overview

The Dependency Engine provides:

- Dependency relationship management
- Constraint validation
- Circular dependency detection
- Dependency graph visualization
- Auto-resolution capabilities

## Basic Usage

### Adding Dependencies

```php
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

// Define a dependency
BusinessOrchestration::dependency()->addDependency(
    'feature',
    $premiumFeatureId,
    'requires',
    'subscription',
    $proSubscriptionId
);

// Define a conflict
BusinessOrchestration::dependency()->addDependency(
    'module',
    $moduleAId,
    'conflicts_with',
    'module',
    $moduleBId
);
```

### Validating Dependencies

```php
// Check if dependencies are met
$valid = BusinessOrchestration::dependency()->validateDependencies(
    'feature',
    $featureId
);

if (!$valid) {
    $violations = BusinessOrchestration::dependency()
        ->getDependencyViolations('feature', $featureId);

    // Handle violations
}
```

### Dependency Types

```php
// Requires
addDependency('feature', $id, 'requires', 'subscription', $subId);

// Conflicts with
addDependency('module', $id, 'conflicts_with', 'module', $otherId);

// Depends on
addDependency('task', $id, 'depends_on', 'task', $prerequisiteId);

// Blocks
addDependency('feature', $id, 'blocks', 'feature', $blockedId);
```

## Real-World Examples

### Feature Dependencies

```php
class FeatureManagementService
{
    public function enableFeature(User $user, Feature $feature)
    {
        // Check dependencies
        if (!BusinessOrchestration::dependency()->validateDependencies('feature', $feature->id)) {
            $violations = BusinessOrchestration::dependency()
                ->getDependencyViolations('feature', $feature->id);

            throw new \Exception('Cannot enable feature. Missing: ' . implode(', ', $violations));
        }

        // Enable feature
        $user->features()->attach($feature->id);
    }

    public function setupFeatureDependencies()
    {
        // Advanced features require premium subscription
        BusinessOrchestration::dependency()->addDependency(
            'feature',
            $advancedReportsId,
            'requires',
            'subscription',
            $premiumSubscriptionId
        );

        // Some features conflict
        BusinessOrchestration::dependency()->addDependency(
            'feature',
            $legacyEditorId,
            'conflicts_with',
            'feature',
            $newEditorId
        );
    }
}
```

### Task Dependencies

```php
class TaskDependencyService
{
    public function completeTask(Task $task)
    {
        // Check if blocking tasks are complete
        if (!BusinessOrchestration::dependency()->validateDependencies('task', $task->id)) {
            throw new \Exception('Cannot complete task. Dependent tasks not finished.');
        }

        $task->update(['status' => 'completed']);
    }

    public function addTaskDependency(Task $task, Task $prerequisite)
    {
        // Task depends on prerequisite
        BusinessOrchestration::dependency()->addDependency(
            'task',
            $task->id,
            'depends_on',
            'task',
            $prerequisite->id
        );

        // Check for circular dependencies
        if (BusinessOrchestration::dependency()->hasCircularDependency('task', $task->id)) {
            throw new \Exception('Circular dependency detected');
        }
    }
}
```

## Best Practices

### 1. Detect Circular Dependencies

```php
config(['business-orchestration.dependency.cycle_detection' => true]);

if (BusinessOrchestration::dependency()->hasCircularDependency('task', $taskId)) {
    // Handle circular dependency
}
```

### 2. Cache Dependency Graphs

```php
config(['business-orchestration.dependency.dependency_cache' => true]);
```

### 3. Validate on Changes

```php
config(['business-orchestration.dependency.validation_on_change' => true]);
```

## Next Steps

- [Rule Engine](/docs/rule-engine) - Dynamic business rules
- [Best Practices](/docs/best-practices) - Optimization tips
- [API Reference](/docs/api-dependency-engine) - Complete API

---

**Need help?** [Open an issue](https://github.com/DIMITA/laravel-business-orchestration-engine/issues)
