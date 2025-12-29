# Running Tests

Comprehensive guide for running and writing tests for Laravel Business Orchestration Engine.

## Test Suite Overview

The project includes 188+ passing tests covering:

- **Unit Tests** - Individual component testing
- **Integration Tests** - Component interaction testing
- **Feature Tests** - Complete workflow testing
- **Performance Tests** - Performance benchmarks

## Setup

### Prerequisites

```bash
composer require --dev phpunit/phpunit
composer require --dev mockery/mockery
composer require --dev laravel/telescope (optional, for debugging)
```

### Configuration

Create `phpunit.xml`:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit bootstrap="vendor/autoload.php"
         colors="true"
         verbose="true"
         failOnWarning="true">
    <testsuites>
        <testsuite name="Unit">
            <directory suffix="Test.php">tests/Unit</directory>
        </testsuite>
        <testsuite name="Feature">
            <directory suffix="Test.php">tests/Feature</directory>
        </testsuite>
        <testsuite name="Integration">
            <directory suffix="Test.php">tests/Integration</directory>
        </testsuite>
    </testsuites>

    <coverage processUncoveredFiles="true">
        <include>
            <directory suffix=".php">src</directory>
        </include>
        <exclude>
            <directory>src/Providers</directory>
            <directory>src/Facades</directory>
        </exclude>
    </coverage>
</phpunit>
```

## Running Tests

### Run All Tests

```bash
php vendor/bin/phpunit

# With coverage
php vendor/bin/phpunit --coverage-html=coverage

# With verbose output
php vendor/bin/phpunit -v
```

### Run Specific Test Suite

```bash
# Run only unit tests
php vendor/bin/phpunit tests/Unit

# Run only feature tests
php vendor/bin/phpunit tests/Feature

# Run specific test file
php vendor/bin/phpunit tests/Feature/SagaEngineTest.php

# Run specific test
php vendor/bin/phpunit tests/Feature/SagaEngineTest.php --filter test_saga_executes
```

### Run with Filters

```bash
# Run tests matching pattern
php vendor/bin/phpunit --filter "saga"

# Run tests excluding pattern
php vendor/bin/phpunit --exclude-group "slow"

# Run specific group
php vendor/bin/phpunit --group "saga"
```

### Coverage Reports

```bash
# Generate HTML coverage report
php vendor/bin/phpunit --coverage-html=coverage

# Generate Clover XML (for CI)
php vendor/bin/phpunit --coverage-clover=coverage.xml

# View coverage in terminal
php vendor/bin/phpunit --coverage-text
```

## Writing Tests

### Test Structure

```php
namespace Tests\Feature\SagaEngine;

use Tests\TestCase;
use App\Models\Order;
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

class OrderProcessingSagaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Setup before each test
    }

    public function test_saga_executes_successfully()
    {
        // Arrange
        $order = Order::factory()->create();

        // Act
        $saga = BusinessOrchestration::saga()->startSaga(
            'OrderProcessing',
            $this->getOrderSteps(),
            ['order_id' => $order->id]
        );

        // Assert
        $this->assertEquals('completed', $saga->status);
        $this->assertEquals('shipped', $order->fresh()->status);
    }

    public function test_saga_compensates_on_failure()
    {
        // Arrange
        $order = Order::factory()->create(['has_inventory' => false]);

        // Act
        $saga = BusinessOrchestration::saga()->startSaga(
            'OrderProcessing',
            $this->getOrderSteps(),
            ['order_id' => $order->id]
        );

        // Assert
        $this->assertEquals('failed', $saga->status);
        $this->assertEquals('payment_refunded', $order->payment->status);
    }

    protected function getOrderSteps(): array
    {
        return [
            'validate' => \App\Sagas\ValidateOrderStep::class,
            'charge' => \App\Sagas\ChargePaymentStep::class,
            'ship' => \App\Sagas\ShipOrderStep::class,
        ];
    }
}
```

### Testing Saga Steps

```php
namespace Tests\Unit\Sagas;

use Tests\TestCase;
use App\Models\Order;
use App\Sagas\ChargePaymentStep;

class ChargePaymentStepTest extends TestCase
{
    public function test_step_charges_payment()
    {
        $step = new ChargePaymentStep();
        $order = Order::factory()->create(['total' => 100]);

        $result = $step->execute(['order_id' => $order->id]);

        $this->assertArrayHasKey('payment_id', $result);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'status' => 'completed',
        ]);
    }

    public function test_step_compensates_refund()
    {
        $step = new ChargePaymentStep();
        $payment = Payment::factory()->create();

        $step->compensate(['payment_id' => $payment->id]);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'refunded',
        ]);
    }
}
```

### Testing Workflows

```php
namespace Tests\Feature\WorkflowEngine;

use Tests\TestCase;
use App\Models\Document;
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

class DocumentApprovalWorkflowTest extends TestCase
{
    public function test_workflow_transitions_successfully()
    {
        $document = Document::factory()->create();
        $workflow = BusinessOrchestration::workflow()
            ->getWorkflow('document', $document->id);

        $success = BusinessOrchestration::workflow()
            ->transition($workflow->id, 'submit');

        $this->assertTrue($success);
        $this->assertEquals('submitted', $workflow->fresh()->current_state);
    }

    public function test_guard_prevents_invalid_transition()
    {
        $document = Document::factory()->create(['content' => null]);
        $workflow = BusinessOrchestration::workflow()
            ->getWorkflow('document', $document->id);

        $success = BusinessOrchestration::workflow()
            ->transition($workflow->id, 'submit');

        $this->assertFalse($success);
        $this->assertEquals('draft', $workflow->fresh()->current_state);
    }

    public function test_available_transitions()
    {
        $document = Document::factory()->create();
        $workflow = BusinessOrchestration::workflow()
            ->getWorkflow('document', $document->id);

        $transitions = BusinessOrchestration::workflow()
            ->getAvailableTransitions($workflow->id);

        $this->assertContains('submit', $transitions);
        $this->assertNotContains('approve', $transitions);
    }
}
```

### Testing Event Sourcing

```php
namespace Tests\Feature\EventSourcing;

use Tests\TestCase;
use App\Models\Order;
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

class OrderEventSourcingTest extends TestCase
{
    public function test_events_are_stored()
    {
        $order = Order::factory()->create();

        BusinessOrchestration::eventSourcing()->storeEvent(
            'OrderCreated',
            Order::class,
            $order->id,
            ['customer_id' => $order->customer_id]
        );

        $events = BusinessOrchestration::eventSourcing()
            ->getEvents(Order::class, $order->id);

        $this->assertCount(1, $events);
        $this->assertEquals('OrderCreated', $events->first()->event_name);
    }

    public function test_events_can_be_replayed()
    {
        $order = Order::factory()->create(['status' => 'draft']);

        BusinessOrchestration::eventSourcing()->storeEvent(
            'OrderSubmitted',
            Order::class,
            $order->id,
            ['status' => 'submitted']
        );

        $order->update(['status' => 'processing']);

        $pastState = BusinessOrchestration::eventSourcing()
            ->replayEvents(Order::class, $order->id, now()->subMinute());

        $this->assertEquals('submitted', $pastState->status);
    }

    public function test_audit_trail_is_generated()
    {
        $order = Order::factory()->create();
        $trail = BusinessOrchestration::eventSourcing()
            ->getAuditTrail(Order::class, $order->id);

        $this->assertIsCollection($trail);
        $this->assertNotEmpty($trail);
    }
}
```

### Testing Rule Engine

```php
namespace Tests\Feature\RuleEngine;

use Tests\TestCase;
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

class RuleEvaluationTest extends TestCase
{
    public function test_rule_evaluates_simple_condition()
    {
        BusinessOrchestration::rule()->defineRule(
            'AdultCheck',
            [
                'conditions' => [
                    ['field' => 'age', 'operator' => '>=', 'value' => 18],
                ],
            ]
        );

        $result = BusinessOrchestration::rule()->evaluate(
            'AdultCheck',
            ['age' => 25]
        );

        $this->assertTrue($result);
    }

    public function test_rule_evaluates_and_conditions()
    {
        BusinessOrchestration::rule()->defineRule(
            'PremiumEligible',
            [
                'type' => 'AND',
                'conditions' => [
                    ['field' => 'account_age', 'operator' => '>=', 'value' => 30],
                    ['field' => 'spent', 'operator' => '>=', 'value' => 1000],
                ],
            ]
        );

        $result = BusinessOrchestration::rule()->evaluate(
            'PremiumEligible',
            ['account_age' => 60, 'spent' => 1500]
        );

        $this->assertTrue($result);
    }

    public function test_rule_evaluates_or_conditions()
    {
        BusinessOrchestration::rule()->defineRule(
            'AnyFeature',
            [
                'type' => 'OR',
                'conditions' => [
                    ['field' => 'has_feature_a', 'operator' => 'equals', 'value' => true],
                    ['field' => 'has_feature_b', 'operator' => 'equals', 'value' => true],
                ],
            ]
        );

        $result = BusinessOrchestration::rule()->evaluate(
            'AnyFeature',
            ['has_feature_a' => false, 'has_feature_b' => true]
        );

        $this->assertTrue($result);
    }
}
```

### Using Mocks

```php
public function test_with_mocked_payment_gateway()
{
    $mock = Mockery::mock(PaymentGateway::class);
    $mock->shouldReceive('charge')
        ->once()
        ->with(Mockery::type('array'))
        ->andReturn((object) ['successful' => true, 'id' => 123]);

    $this->app->instance(PaymentGateway::class, $mock);

    $step = new ChargePaymentStep();
    $result = $step->execute(['order_id' => 1]);

    $this->assertArrayHasKey('payment_id', $result);
}
```

### Database Assertions

```php
public function test_order_is_created()
{
    $this->post('/orders', [
        'customer_id' => 1,
        'total' => 100,
    ]);

    $this->assertDatabaseHas('orders', [
        'customer_id' => 1,
        'total' => 100,
    ]);
}

public function test_payment_is_recorded()
{
    $order = Order::factory()->create();
    
    ChargePaymentStep::execute(['order_id' => $order->id]);

    $this->assertDatabaseHas('payments', [
        'order_id' => $order->id,
        'status' => 'completed',
    ]);
}
```

## Continuous Integration

### GitHub Actions

```yaml
name: Tests

on: [push, pull_request]

jobs:
  test:
    runs-on: ubuntu-latest
    strategy:
      matrix:
        php: [8.1, 8.2, 8.3]
        laravel: [10, 11]
    
    steps:
      - uses: actions/checkout@v3
      
      - uses: shivammathur/setup-php@v2
        with:
          php-version: ${{ matrix.php }}
      
      - run: composer install
      
      - run: php vendor/bin/phpunit
      
      - run: ./vendor/bin/pint --test
```

## Debugging Tests

### Using Dd()

```php
public function test_saga_execution()
{
    $saga = BusinessOrchestration::saga()->startSaga(...);
    
    dd($saga);  // Dump and die
}
```

### Using Ray()

```php
public function test_saga_execution()
{
    $saga = BusinessOrchestration::saga()->startSaga(...);
    
    ray($saga)->pause();  // Use Ray app
}
```

### Verbose Output

```bash
php vendor/bin/phpunit -v --debug
```

## Performance Testing

```php
public function test_saga_performance()
{
    $start = microtime(true);
    
    for ($i = 0; $i < 100; $i++) {
        BusinessOrchestration::saga()->startSaga(...);
    }
    
    $duration = microtime(true) - $start;
    
    $this->assertLessThan(5, $duration);  // Should complete in < 5 seconds
}
```

## Best Practices

1. **Test one thing** - Each test should verify one behavior
2. **Use descriptive names** - `test_saga_compensates_on_payment_failure` is better than `test_saga`
3. **Follow AAA pattern** - Arrange, Act, Assert
4. **Use factories** - Don't hardcode data
5. **Clean up** - Database is cleaned between tests
6. **Group related tests** - Use test classes logically
7. **Mock external dependencies** - Don't call real APIs
8. **Test error cases** - Not just the happy path

## Next Steps

- [Contributing Guide](/docs/contributing) - Contribute to the project
- [Code of Conduct](/docs/code-of-conduct) - Community guidelines
- [Best Practices](/docs/best-practices) - Production recommendations

---

**Need help with testing?** [Open an issue](https://github.com/DIMITA/laravel-business-orchestration-engine/issues)
