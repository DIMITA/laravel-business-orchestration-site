# Rule Engine

The Rule Engine provides dynamic business rule evaluation using Abstract Syntax Trees (AST), enabling complex conditional logic without code changes.

## Overview

The Rule Engine allows you to define and evaluate business rules dynamically, supporting:

- Complex conditional logic
- Dynamic rule creation
- Rule reusability
- AST-based evaluation
- Caching for performance

## Basic Usage

### Defining Rules

```php
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

// Define a simple rule
$rule = BusinessOrchestration::rule()->defineRule(
    'DiscountEligibility',
    [
        'type' => 'AND',
        'conditions' => [
            ['field' => 'total', 'operator' => '>', 'value' => 100],
            ['field' => 'customer.vip', 'operator' => '=', 'value' => true],
        ],
    ]
);
```

### Evaluating Rules

```php
// Evaluate against context
$result = BusinessOrchestration::rule()->evaluate('DiscountEligibility', [
    'total' => 150,
    'customer' => ['vip' => true],
]);

if ($result) {
    // Apply discount
}
```

## Rule Syntax

### Operators

```php
// Comparison operators
['field' => 'age', 'operator' => '>', 'value' => 18]
['field' => 'status', 'operator' => '=', 'value' => 'active']
['field' => 'price', 'operator' => '<=', 'value' => 1000]

// Logical operators
[
    'type' => 'AND',
    'conditions' => [/* conditions */]
]

[
    'type' => 'OR',
    'conditions' => [/* conditions */]
]

// Membership operators
['field' => 'country', 'operator' => 'IN', 'value' => ['US', 'CA', 'UK']]

// Pattern matching
['field' => 'email', 'operator' => 'LIKE', 'value' => '%@example.com']
```

### Complex Rules

```php
BusinessOrchestration::rule()->defineRule('ComplexEligibility', [
    'type' => 'AND',
    'conditions' => [
        ['field' => 'age', 'operator' => '>=', 'value' => 18],
        [
            'type' => 'OR',
            'conditions' => [
                ['field' => 'country', 'operator' => 'IN', 'value' => ['US', 'CA']],
                ['field' => 'verified', 'operator' => '=', 'value' => true],
            ],
        ],
        ['field' => 'balance', 'operator' => '>', 'value' => 0],
    ],
]);
```

## Real-World Examples

### Pricing Rules

```php
class PricingRulesService
{
    public function applyPricingRules(Order $order)
    {
        // Volume discount
        BusinessOrchestration::rule()->defineRule('VolumeDiscount', [
            'type' => 'AND',
            'conditions' => [
                ['field' => 'quantity', 'operator' => '>=', 'value' => 10],
                ['field' => 'total', 'operator' => '>', 'value' => 500],
            ],
        ]);

        // VIP discount
        BusinessOrchestration::rule()->defineRule('VIPDiscount', [
            'type' => 'AND',
            'conditions' => [
                ['field' => 'customer.vip', 'operator' => '=', 'value' => true],
                ['field' => 'total', 'operator' => '>', 'value' => 100],
            ],
        ]);

        // Apply rules
        if (BusinessOrchestration::rule()->evaluate('VolumeDiscount', $order->toArray())) {
            $order->applyDiscount(15); // 15% discount
        }

        if (BusinessOrchestration::rule()->evaluate('VIPDiscount', $order->toArray())) {
            $order->applyDiscount(10); // 10% discount
        }
    }
}
```

### Access Control Rules

```php
BusinessOrchestration::rule()->defineRule('CanAccessFeature', [
    'type' => 'OR',
    'conditions' => [
        ['field' => 'user.role', 'operator' => '=', 'value' => 'admin'],
        [
            'type' => 'AND',
            'conditions' => [
                ['field' => 'subscription.plan', 'operator' => 'IN', 'value' => ['pro', 'enterprise']],
                ['field' => 'subscription.active', 'operator' => '=', 'value' => true],
            ],
        ],
    ],
]);

// Check access
if (BusinessOrchestration::rule()->evaluate('CanAccessFeature', [
    'user' => auth()->user(),
    'subscription' => auth()->user()->subscription,
])) {
    // Grant access
}
```

## Best Practices

### 1. Cache Compiled Rules

```php
config(['business-orchestration.rule.cache_compiled_rules' => true]);
```

### 2. Use Descriptive Rule Names

```php
// Good
defineRule('FreeShippingEligibility', ...);

// Bad
defineRule('Rule1', ...);
```

### 3. Test Rules Thoroughly

```php
public function test_discount_rule()
{
    $result = BusinessOrchestration::rule()->evaluate('DiscountRule', [
        'total' => 150,
        'customer' => ['vip' => true],
    ]);

    $this->assertTrue($result);
}
```

## Next Steps

- [Dependency Engine](/docs/dependency-engine) - Manage constraints
- [Best Practices](/docs/best-practices) - Optimization tips
- [API Reference](/docs/api-rule-engine) - Complete API

---

**Need help?** [Open an issue](https://github.com/DIMITA/laravel-business-orchestration-engine/issues)
