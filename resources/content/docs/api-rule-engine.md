# Rule Engine API Reference

Complete API documentation for the Rule Engine.

## Overview

The Rule Engine evaluates business rules dynamically using Abstract Syntax Trees (AST) for flexible rule definition.

## API Methods

### defineRule

Define a new rule.

```php
BusinessOrchestration::rule()->defineRule(
    string $ruleName,
    array $definition,
    array $metadata = []
): Rule
```

**Rule Definition Structure:**
```php
[
    'type' => 'AND|OR|NOT',
    'conditions' => [
        ['field' => 'age', 'operator' => '>=', 'value' => 18],
        ['field' => 'status', 'operator' => 'equals', 'value' => 'active'],
    ],
]
```

**Supported Operators:**
- Comparison: `equals`, `not_equals`, `>`, `>=`, `<`, `<=`
- String: `contains`, `starts_with`, `ends_with`, `in`, `not_in`
- Array: `contains` (for arrays), `any_match`, `all_match`
- Pattern: `matches` (regex)

**Example:**
```php
BusinessOrchestration::rule()->defineRule(
    'PremiumEligibility',
    [
        'type' => 'AND',
        'conditions' => [
            ['field' => 'account_age_months', 'operator' => '>=', 'value' => 3],
            ['field' => 'total_spent', 'operator' => '>=', 'value' => 1000],
            ['field' => 'payment_status', 'operator' => 'equals', 'value' => 'active'],
        ],
    ],
    ['category' => 'subscription', 'priority' => 'high']
);
```

### getRule

Retrieve a rule definition.

```php
BusinessOrchestration::rule()->getRule(string $ruleName): Rule|null
```

### deleteRule

Delete a rule.

```php
BusinessOrchestration::rule()->deleteRule(string $ruleName): bool
```

### evaluate

Evaluate a rule against a context.

```php
BusinessOrchestration::rule()->evaluate(
    string $ruleName,
    array $context = []
): bool
```

**Parameters:**
- `$ruleName` - Rule name to evaluate
- `$context` - Data to evaluate against

**Returns:** true if rule passes, false otherwise

**Example:**
```php
$eligible = BusinessOrchestration::rule()->evaluate(
    'PremiumEligibility',
    [
        'account_age_months' => 6,
        'total_spent' => 1500,
        'payment_status' => 'active',
    ]
);

if ($eligible) {
    // Grant premium access
}
```

### evaluateMany

Evaluate multiple rules.

```php
BusinessOrchestration::rule()->evaluateMany(
    array $rules,
    array $context = []
): array
```

**Returns:** Array with rule name => result

**Example:**
```php
$results = BusinessOrchestration::rule()->evaluateMany(
    ['PremiumEligibility', 'DiscountQualified', 'EarlyAccessGrant'],
    $userContext
);

// $results = [
//     'PremiumEligibility' => true,
//     'DiscountQualified' => false,
//     'EarlyAccessGrant' => true,
// ]
```

### listRules

List all defined rules.

```php
BusinessOrchestration::rule()->listRules(
    array $filters = [],
    int $limit = 50
): Collection
```

**Filter Options:**
- `category` - Filter by metadata category
- `priority` - Filter by priority
- `search` - Search in rule names

## Rule Object

### Properties

```php
$rule->id                       // int: Rule ID
$rule->name                     // string: Rule name
$rule->definition               // array: Rule AST
$rule->metadata                 // array: Custom metadata
$rule->cached                   // bool: Whether compiled
$rule->created_at               // DateTime: Creation time
$rule->updated_at               // DateTime: Update time
```

## Complex Rules

### Nested Conditions

```php
BusinessOrchestration::rule()->defineRule(
    'ComplexAccess',
    [
        'type' => 'AND',
        'conditions' => [
            [
                'type' => 'OR',
                'conditions' => [
                    ['field' => 'role', 'operator' => 'equals', 'value' => 'admin'],
                    ['field' => 'role', 'operator' => 'equals', 'value' => 'moderator'],
                ],
            ],
            ['field' => 'account_status', 'operator' => 'equals', 'value' => 'active'],
        ],
    ]
);
```

### Array Conditions

```php
BusinessOrchestration::rule()->defineRule(
    'HasAllFeatures',
    [
        'type' => 'AND',
        'conditions' => [
            ['field' => 'features', 'operator' => 'all_match', 'value' => ['api', 'webhooks']],
            ['field' => 'plan_features', 'operator' => 'contains', 'value' => 'advanced_analytics'],
        ],
    ]
);
```

### Pattern Matching

```php
BusinessOrchestration::rule()->defineRule(
    'ValidEmail',
    [
        'conditions' => [
            ['field' => 'email', 'operator' => 'matches', 'value' => '/^[^\s@]+@[^\s@]+\.[^\s@]+$/'],
        ],
    ]
);
```

## Usage Patterns

### Access Control

```php
class FeatureGate
{
    public function canAccess(User $user, string $feature): bool
    {
        return BusinessOrchestration::rule()->evaluate(
            "feature_{$feature}",
            [
                'user_tier' => $user->subscription->plan->tier,
                'features' => $user->subscription->features,
                'active' => $user->subscription->is_active,
            ]
        );
    }
}

// Usage
if ($featureGate->canAccess($user, 'advanced_reports')) {
    // Show advanced reports
}
```

### Discount Calculation

```php
class DiscountEngine
{
    public function calculateDiscount(Order $order, Customer $customer): float
    {
        $eligible = BusinessOrchestration::rule()->evaluate(
            'DiscountEligible',
            [
                'order_total' => $order->total,
                'customer_loyalty_points' => $customer->loyalty_points,
                'is_first_time' => $customer->orders_count === 0,
                'account_age_days' => $customer->created_at->diffInDays(now()),
            ]
        );

        if (!$eligible) {
            return 0;
        }

        // Calculate discount percentage
        $results = BusinessOrchestration::rule()->evaluateMany(
            ['Volume10Percent', 'Volume15Percent', 'Volume20Percent'],
            ['order_total' => $order->total]
        );

        if ($results['Volume20Percent']) {
            return 0.20;
        }
        if ($results['Volume15Percent']) {
            return 0.15;
        }
        if ($results['Volume10Percent']) {
            return 0.10;
        }

        return 0;
    }
}
```

### Workflow Routing

```php
class WorkflowRouter
{
    public function routeApprovals(Document $document): array
    {
        $approvers = [];

        // Executive review for high-value docs
        if (BusinessOrchestration::rule()->evaluate(
            'RequiresExecutiveReview',
            ['document_value' => $document->value]
        )) {
            $approvers[] = 'executives';
        }

        // Legal review for certain categories
        if (BusinessOrchestration::rule()->evaluate(
            'RequiresLegalReview',
            ['category' => $document->category, 'content_type' => $document->content_type]
        )) {
            $approvers[] = 'legal';
        }

        // HR review for personnel docs
        if (BusinessOrchestration::rule()->evaluate(
            'RequiresHRReview',
            ['is_personnel' => $document->is_personnel_related]
        )) {
            $approvers[] = 'hr';
        }

        return $approvers;
    }
}
```

## Configuration

Configure in `config/business-orchestration.php`:

```php
'rule' => [
    'driver' => 'database',
    'cache_compiled_rules' => true,
    'cache_store' => 'redis',
    'strict_mode' => true,  // Throw on undefined fields
    'default_operator' => 'equals',
    'operators' => [
        'equals', 'not_equals', '>', '>=', '<', '<=',
        'contains', 'starts_with', 'ends_with',
        'in', 'not_in', 'matches', 'any_match', 'all_match',
    ],
],
```

## Events

```php
Event::listen('rule:evaluating', function ($ruleName, $context) {
    Log::debug("Evaluating rule: {$ruleName}");
});

Event::listen('rule:evaluated', function ($ruleName, $result) {
    Log::debug("Rule {$ruleName} evaluated to: " . ($result ? 'true' : 'false'));
});

Event::listen('rule:error', function ($ruleName, $error) {
    Log::error("Rule error: {$ruleName}: {$error}");
});
```

## Performance Optimization

### Caching

```php
// Rules are cached by default
config(['business-orchestration.rule.cache_compiled_rules' => true]);

// Clear cache when rule changes
BusinessOrchestration::rule()->defineRule($name, $definition);
cache()->tags('rules')->flush();
```

### Batch Evaluation

```php
// More efficient for multiple evaluations
$results = BusinessOrchestration::rule()->evaluateMany(
    ['Rule1', 'Rule2', 'Rule3'],
    $context
);
```

## Error Handling

```php
try {
    $result = BusinessOrchestration::rule()->evaluate('MyRule', $context);
} catch (RuleException $e) {
    Log::error("Rule evaluation failed: " . $e->getMessage());
} catch (\Exception $e) {
    Log::error("Unexpected error: " . $e->getMessage());
}
```

## Next Steps

- [Rule Engine Documentation](/docs/rule-engine) - Detailed guide
- [Sync Engine API](/docs/api-sync-engine) - Data synchronization
- [API Reference](/docs/api-dependency-engine) - Dependency Engine

---

**Need help?** [Open an issue](https://github.com/DIMITA/laravel-business-orchestration-engine/issues)
