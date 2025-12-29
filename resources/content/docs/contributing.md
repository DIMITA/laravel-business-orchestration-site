# Contributing Guide

We appreciate your interest in contributing to Laravel Business Orchestration Engine! This guide will help you get started.

## Getting Started

### Prerequisites

- PHP 8.1 or higher
- Laravel 10.0 or 11.0
- Git
- Composer

### Setup Development Environment

```bash
# Clone the repository
git clone https://github.com/DIMITA/laravel-business-orchestration-engine.git
cd laravel-business-orchestration-engine

# Install dependencies
composer install

# Run tests
php vendor/bin/phpunit

# Run linting
./vendor/bin/pint
```

## Development Workflow

### Creating a Branch

```bash
# Create feature branch
git checkout -b feature/your-feature-name

# Create fix branch
git checkout -b fix/issue-number-description
```

### Code Style

We follow PSR-12 and Laravel conventions. Run Pint to fix formatting:

```bash
./vendor/bin/pint
```

### Writing Tests

All contributions must include tests. We aim for 100% coverage.

```bash
# Run tests
php vendor/bin/phpunit

# Run tests with coverage
php vendor/bin/phpunit --coverage-html=coverage
```

Test structure:

```php
namespace Tests\Feature\SagaEngine;

use Tests\TestCase;
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

class OrderProcessingSagaTest extends TestCase
{
    public function test_saga_executes_successfully()
    {
        $order = Order::factory()->create();

        $saga = BusinessOrchestration::saga()->startSaga(
            'OrderProcessing',
            $this->getSteps(),
            ['order_id' => $order->id]
        );

        $this->assertEquals('completed', $saga->status);
        $this->assertEquals('shipped', $order->fresh()->status);
    }

    public function test_saga_compensates_on_failure()
    {
        $order = Order::factory()->create(['inventory' => 0]);

        $saga = BusinessOrchestration::saga()->startSaga(
            'OrderProcessing',
            $this->getSteps(),
            ['order_id' => $order->id]
        );

        $this->assertEquals('failed', $saga->status);
        // Verify compensation ran
    }

    private function getSteps(): array
    {
        return [
            'validate' => ValidateOrderStep::class,
            'charge' => ChargePaymentStep::class,
            'ship' => ShipOrderStep::class,
        ];
    }
}
```

## Feature Development

### Adding an Engine Feature

1. **Create the interface** in `src/Contracts`
2. **Implement the engine** in `src/Engines`
3. **Add facade method** in `src/Facades/BusinessOrchestration.php`
4. **Write comprehensive tests** in `tests/Feature`
5. **Update documentation** in `resources/content/docs`

### Example: Adding a New Engine Method

```php
// 1. Add to interface
namespace Dimita\BusinessOrchestration\Contracts;

interface SagaEngineInterface
{
    public function newMethod(array $params): mixed;
}

// 2. Implement in engine
namespace Dimita\BusinessOrchestration\Engines;

class SagaEngine implements SagaEngineInterface
{
    public function newMethod(array $params): mixed
    {
        // Implementation
    }
}

// 3. Add facade method
public function newMethod(array $params): mixed
{
    return $this->saga()->newMethod($params);
}

// 4. Write tests
public function test_new_method_works()
{
    $result = BusinessOrchestration::newMethod([...]);
    $this->assertTrue($result);
}

// 5. Update docs
// Add to appropriate API reference file
```

## Bug Reports

Found a bug? Please report it on GitHub with:

1. **Title**: Clear, concise description
2. **Description**: What you expected vs. what happened
3. **Steps to Reproduce**:
   ```php
   // Minimal code to reproduce
   $saga = BusinessOrchestration::saga()->startSaga(...);
   // What happens here?
   ```
4. **Environment**: PHP version, Laravel version, OS
5. **Screenshots**: If applicable

## Feature Requests

Have an idea? Open an issue with:

1. **Title**: Feature summary
2. **Use Case**: Why this is needed
3. **Proposed Solution**: How it could work
4. **Alternatives**: Other approaches considered

## Pull Request Process

1. **Fork** the repository
2. **Create** a feature branch
3. **Make** your changes with tests
4. **Run** `./vendor/bin/pint` to fix formatting
5. **Ensure** all tests pass: `php vendor/bin/phpunit`
6. **Update** documentation
7. **Push** to your fork
8. **Create** a Pull Request

### PR Description Template

```markdown
## Description
Brief description of changes

## Type of Change
- [ ] Bug fix
- [ ] New feature
- [ ] Breaking change
- [ ] Documentation update

## Related Issues
Fixes #123

## Testing
How to test these changes:
1. Step 1
2. Step 2

## Checklist
- [ ] Tests pass
- [ ] Code follows PSR-12
- [ ] Documentation updated
- [ ] No breaking changes (or documented)
- [ ] Commit messages are clear
```

## Documentation

Good documentation is critical. When adding features:

1. **Update API Reference** - Add method signatures and examples
2. **Add Use Cases** - Show real-world usage
3. **Update Guides** - Update relevant tutorial docs
4. **Add Examples** - Include code examples
5. **Update Changelog** - Note the change

## Testing Guidelines

### Unit Tests

Test individual components:

```php
public function test_saga_step_executes()
{
    $step = new ValidateOrderStep();
    $result = $step->execute(['order_id' => 1]);

    $this->assertArrayHasKey('validated', $result);
}
```

### Integration Tests

Test component interactions:

```php
public function test_saga_with_event_sourcing()
{
    $saga = BusinessOrchestration::saga()->startSaga(...);
    
    $events = BusinessOrchestration::eventSourcing()
        ->getEvents(Order::class, $order->id);

    $this->assertGreaterThan(0, $events->count());
}
```

### Feature Tests

Test complete workflows:

```php
public function test_order_processing_workflow()
{
    $order = Order::factory()->create();
    
    $saga = BusinessOrchestration::saga()->startSaga(
        'OrderProcessing',
        $this->getSteps(),
        ['order_id' => $order->id]
    );

    $this->assertEquals('completed', $saga->status);
}
```

## Performance Considerations

When contributing:

1. **Profile** your code - check for bottlenecks
2. **Cache** expensive operations
3. **Use indexes** in database migrations
4. **Batch operations** where possible
5. **Document** performance implications

## Security Considerations

1. **Validate input** - Always validate user input
2. **Escape output** - Prevent injection attacks
3. **Check permissions** - Verify user authorization
4. **Log sensitive data** - Never log passwords or tokens
5. **Use prepared statements** - Always use parameter binding

## Commit Messages

Write clear commit messages:

```
feat: Add saga timeout feature

- Implement setTimeout method
- Add timeout configuration option
- Add tests for timeout behavior

Fixes #123
```

Format:
- `feat:` New feature
- `fix:` Bug fix
- `docs:` Documentation
- `style:` Formatting
- `refactor:` Code refactoring
- `perf:` Performance improvement
- `test:` Test addition/update

## Code Review Process

1. Automated tests must pass
2. Code coverage should not decrease
3. Two maintainers must approve
4. Documentation must be updated
5. Commits should be clean and logical

## Recognition

Contributors are recognized:

1. In `CONTRIBUTORS.md`
2. In release notes
3. On the website
4. In social media announcements

## Questions?

- **Discord**: Join our Discord community
- **GitHub Discussions**: Start a discussion
- **Issues**: Open an issue for questions
- **Email**: Contact DIMITA directly

## Code of Conduct

Please see [CODE_OF_CONDUCT.md](/docs/code-of-conduct)

## License

By contributing, you agree that your contributions will be licensed under the MIT License.

---

Thank you for contributing to making Laravel Business Orchestration Engine better!
