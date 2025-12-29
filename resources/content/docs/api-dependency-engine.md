# Dependency Engine API Reference

Complete API documentation for the Dependency Engine.

## Overview

The Dependency Engine manages business constraints and validates dependencies between entities and features.

## API Methods

### addDependency

Define a dependency relationship.

```php
BusinessOrchestration::dependency()->addDependency(
    string $sourceType,
    int|string $sourceId,
    string $relationship,
    string $targetType,
    int|string $targetId,
    array $metadata = []
): Dependency
```

**Relationship Types:**
- `requires` - Source requires target to function
- `blocks` - Source prevents target
- `conflicts_with` - Source and target cannot coexist
- `depends_on` - Source depends on target
- `provides` - Source provides capability for target

**Example:**
```php
BusinessOrchestration::dependency()->addDependency(
    'feature',
    $advancedReportsId,
    'requires',
    'subscription_plan',
    $enterprisePlanId
);

BusinessOrchestration::dependency()->addDependency(
    'module',
    $moduleA,
    'conflicts_with',
    'module',
    $moduleB
);
```

### removeDependency

Remove a dependency relationship.

```php
BusinessOrchestration::dependency()->removeDependency(
    string $sourceType,
    int|string $sourceId,
    string $relationship,
    string $targetType,
    int|string $targetId
): bool
```

### getDependencies

Get dependencies for an entity.

```php
BusinessOrchestration::dependency()->getDependencies(
    string $entityType,
    int|string $entityId,
    string $direction = 'both'
): Collection
```

**Direction Options:**
- `outgoing` - Dependencies this entity requires
- `incoming` - Dependencies requiring this entity
- `both` - All relationships

**Example:**
```php
// What does this feature require?
$requirements = BusinessOrchestration::dependency()->getDependencies(
    'feature',
    $featureId,
    'outgoing'
);

// What features require this subscription?
$dependents = BusinessOrchestration::dependency()->getDependencies(
    'subscription_plan',
    $planId,
    'incoming'
);
```

### validateDependencies

Check if an entity's dependencies are satisfied.

```php
BusinessOrchestration::dependency()->validateDependencies(
    string $entityType,
    int|string $entityId,
    array $context = []
): bool
```

**Returns:** true if all dependencies are met

**Example:**
```php
if (BusinessOrchestration::dependency()->validateDependencies('feature', $featureId)) {
    // Feature can be enabled
    $feature->update(['enabled' => true]);
} else {
    // Show required dependencies
    $violations = BusinessOrchestration::dependency()
        ->getDependencyViolations('feature', $featureId);
}
```

### getDependencyViolations

Get unmet dependencies.

```php
BusinessOrchestration::dependency()->getDependencyViolations(
    string $entityType,
    int|string $entityId,
    array $context = []
): Collection
```

**Returns:** Collection of unmet dependencies

**Example:**
```php
$violations = BusinessOrchestration::dependency()
    ->getDependencyViolations('feature', $featureId);

foreach ($violations as $violation) {
    echo "Requires: {$violation->target_type}:{$violation->target_id}";
}
```

### checkConflicts

Check for conflicting dependencies.

```php
BusinessOrchestration::dependency()->checkConflicts(
    string $entityType,
    int|string $entityId,
    array $context = []
): Collection
```

**Returns:** Collection of conflicting entities

**Example:**
```php
$conflicts = BusinessOrchestration::dependency()->checkConflicts(
    'module',
    $moduleId
);

if ($conflicts->isNotEmpty()) {
    // Cannot enable this module due to conflicts
}
```

### canEnable

Check if entity can be enabled.

```php
BusinessOrchestration::dependency()->canEnable(
    string $entityType,
    int|string $entityId,
    array $context = []
): bool
```

**Checks for:**
- All requirements met
- No blocking conflicts
- No circular dependencies

### getBlockers

Get entities blocking this entity.

```php
BusinessOrchestration::dependency()->getBlockers(
    string $entityType,
    int|string $entityId
): Collection
```

### getDependencyGraph

Get full dependency graph for an entity.

```php
BusinessOrchestration::dependency()->getDependencyGraph(
    string $entityType,
    int|string $entityId,
    int $depth = 2
): array
```

**Returns:** Hierarchical dependency structure

**Example:**
```php
$graph = BusinessOrchestration::dependency()->getDependencyGraph(
    'feature',
    $featureId,
    3
);

// Tree structure:
// Feature A
//   ├─ requires Plan B
//   │   ├─ requires Team account
//   │   └─ provides API access
//   └─ conflicts with Feature C
```

## Dependency Object

### Properties

```php
$dependency->id                 // int: Dependency ID
$dependency->source_type        // string: Source entity type
$dependency->source_id          // int: Source entity ID
$dependency->relationship       // string: Type of relationship
$dependency->target_type        // string: Target entity type
$dependency->target_id          // int: Target entity ID
$dependency->metadata           // array: Custom metadata
$dependency->created_at         // DateTime: Creation time
```

## Usage Patterns

### Feature Licensing

```php
class FeatureManager
{
    public function enableFeature(Feature $feature, User $user)
    {
        // Check dependencies
        if (!BusinessOrchestration::dependency()->canEnable('feature', $feature->id)) {
            $violations = BusinessOrchestration::dependency()
                ->getDependencyViolations('feature', $feature->id);

            throw new \Exception('Feature requirements not met: ' . 
                $violations->pluck('target_type')->join(', '));
        }

        $feature->update(['enabled' => true]);
        $user->enableFeature($feature);
    }

    public function disableFeature(Feature $feature, User $user)
    {
        // Check what depends on this feature
        $dependents = BusinessOrchestration::dependency()->getDependencies(
            'feature',
            $feature->id,
            'incoming'
        );

        if ($dependents->isNotEmpty()) {
            throw new \Exception('Cannot disable: ' . count($dependents) . ' features depend on this');
        }

        $feature->update(['enabled' => false]);
    }
}
```

### Module Management

```php
class ModuleController
{
    public function install(Module $module)
    {
        // Check requirements
        $requirements = BusinessOrchestration::dependency()->getDependencies(
            'module',
            $module->id,
            'outgoing'
        );

        foreach ($requirements as $requirement) {
            $required = Module::find($requirement->target_id);

            if (!$required->is_installed) {
                throw new \Exception("Requires {$required->name} to be installed first");
            }
        }

        // Check conflicts
        $conflicts = BusinessOrchestration::dependency()->checkConflicts(
            'module',
            $module->id
        );

        if ($conflicts->isNotEmpty()) {
            throw new \Exception("Conflicts with: " . 
                $conflicts->pluck('name')->join(', '));
        }

        // Install
        $module->install();
    }
}
```

### Subscription Constraints

```php
class SubscriptionFeatures
{
    public function initializePlanDependencies(Plan $plan)
    {
        // Define what features are included in plan
        foreach ($plan->features as $feature) {
            BusinessOrchestration::dependency()->addDependency(
                'subscription_plan',
                $plan->id,
                'provides',
                'feature',
                $feature->id
            );
        }

        // Define feature requirements
        foreach ($plan->features as $feature) {
            if ($feature->requires_support) {
                BusinessOrchestration::dependency()->addDependency(
                    'feature',
                    $feature->id,
                    'requires',
                    'subscription_plan',
                    $plan->id
                );
            }
        }
    }

    public function canUsePremiumFeature(User $user, Feature $feature): bool
    {
        // Check if user's subscription provides this feature
        $subscription = $user->subscription;

        if (!$subscription) {
            return false;
        }

        return BusinessOrchestration::dependency()->validateDependencies(
            'feature',
            $feature->id,
            ['subscription_plan_id' => $subscription->plan_id]
        );
    }
}
```

## Configuration

Configure in `config/business-orchestration.php`:

```php
'dependency' => [
    'driver' => 'database',
    'store' => 'dependencies',
    'circular_detection' => true,
    'cache_dependencies' => true,
    'cache_store' => 'redis',
    'max_graph_depth' => 10,
],
```

## Events

```php
Event::listen('dependency:added', function ($dependency) {
    Log::info("Dependency added: {$dependency->source_type} {$dependency->relationship} {$dependency->target_type}");
});

Event::listen('dependency:removed', function ($dependency) {
    Log::info("Dependency removed");
});

Event::listen('dependency:violated', function ($entityType, $entityId) {
    Log::warning("Dependency violation for {$entityType}:{$entityId}");
});
```

## Validation Examples

### Complex Validation

```php
class AdvancedValidation
{
    public function canEnableAdvancedAnalytics(User $user): bool
    {
        // Requirements:
        // 1. Enterprise plan
        // 2. API access enabled
        // 3. Data export feature
        // 4. Team of 5+ users

        $checks = [
            $this->hasPlan($user, 'enterprise'),
            $this->hasFeature($user, 'api_access'),
            $this->hasFeature($user, 'data_export'),
            $this->teamSize($user) >= 5,
        ];

        return !in_array(false, $checks);
    }
}
```

### Dependency Graph Visualization

```php
class DependencyVisualizer
{
    public function getDependencyTree(string $entityType, int $entityId): array
    {
        $graph = BusinessOrchestration::dependency()
            ->getDependencyGraph($entityType, $entityId);

        return $this->formatForUI($graph);
    }

    private function formatForUI(array $graph, int $level = 0): array
    {
        return [
            'type' => $graph['source_type'],
            'id' => $graph['source_id'],
            'level' => $level,
            'relationships' => array_map(
                fn($dep) => $this->formatForUI($dep, $level + 1),
                $graph['dependencies'] ?? []
            ),
        ];
    }
}
```

## Error Handling

```php
try {
    if (!BusinessOrchestration::dependency()->canEnable('feature', $featureId)) {
        $violations = BusinessOrchestration::dependency()
            ->getDependencyViolations('feature', $featureId);

        return response()->json([
            'error' => 'Dependencies not met',
            'requirements' => $violations,
        ], 422);
    }
} catch (\Exception $e) {
    Log::error('Dependency check failed: ' . $e->getMessage());
}
```

## Next Steps

- [Dependency Engine Documentation](/docs/dependency-engine) - Detailed guide
- [Best Practices](/docs/best-practices) - Production patterns
- [Contributing](/docs/contributing) - Get involved

---

**Need help?** [Open an issue](https://github.com/DIMITA/laravel-business-orchestration-engine/issues)
