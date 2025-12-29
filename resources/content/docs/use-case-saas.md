# SaaS Subscription Management Use Case

Complete example of using the Laravel Business Orchestration Engine for SaaS subscription management, billing, and feature provisioning.

## Overview

This use case demonstrates how to build a sophisticated subscription management system using the orchestration engines to handle multi-step provisioning, billing cycles, and feature management.

## Architecture

```
Subscription Creation
    ↓
Dependency Engine (Check billing requirements)
    ↓
Workflow (Subscription states)
    ↓
Saga (Provisioning steps)
    ↓
Rule Engine (Feature eligibility)
    ↓
Event Sourcing (Billing audit trail)
```

## Implementation

### 1. Subscription Model

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Dimita\BusinessOrchestration\Traits\HasVersions;
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

class Subscription extends Model
{
    use HasVersions;

    protected $fillable = [
        'user_id', 'plan_id', 'status', 'billing_cycle',
        'trial_ends_at', 'current_period_start', 'current_period_end',
        'features', 'custom_limits',
    ];

    protected $casts = [
        'features' => 'array',
        'custom_limits' => 'array',
        'trial_ends_at' => 'datetime',
        'current_period_start' => 'datetime',
        'current_period_end' => 'datetime',
    ];

    protected static function booted()
    {
        static::creating(function ($subscription) {
            // Create workflow for subscription lifecycle
            BusinessOrchestration::workflow()->createWorkflow([
                'name' => 'SubscriptionLifecycle',
                'entity_type' => 'subscription',
                'entity_id' => $subscription->id,
                'initial_state' => 'trial',
                'states' => [
                    'trial' => ['label' => 'Trial Period'],
                    'active' => ['label' => 'Active'],
                    'past_due' => ['label' => 'Past Due'],
                    'paused' => ['label' => 'Paused'],
                    'cancelled' => ['label' => 'Cancelled'],
                    'expired' => ['label' => 'Expired'],
                ],
                'transitions' => [
                    'activate' => [
                        'from' => 'trial',
                        'to' => 'active',
                    ],
                    'pause' => [
                        'from' => ['active', 'trial'],
                        'to' => 'paused',
                    ],
                    'resume' => [
                        'from' => 'paused',
                        'to' => 'active',
                    ],
                    'mark_past_due' => [
                        'from' => 'active',
                        'to' => 'past_due',
                    ],
                    'recover' => [
                        'from' => 'past_due',
                        'to' => 'active',
                    ],
                    'cancel' => [
                        'from' => ['active', 'paused', 'past_due'],
                        'to' => 'cancelled',
                    ],
                    'expire' => [
                        'from' => ['trial', 'cancelled'],
                        'to' => 'expired',
                    ],
                ],
            ]);

            // Log creation event
            BusinessOrchestration::eventSourcing()->storeEvent(
                'SubscriptionCreated',
                Subscription::class,
                $subscription->id,
                ['plan_id' => $subscription->plan_id, 'user_id' => $subscription->user_id]
            );
        });
    }
}
```

### 2. Provisioning Saga Steps

Create comprehensive saga steps for subscription provisioning:

```php
namespace App\Sagas\SubscriptionProvisioning;

use Dimita\BusinessOrchestration\Contracts\SagaStepInterface;

class ChargeInitialPaymentStep implements SagaStepInterface
{
    public function execute(array $data): array
    {
        $plan = SubscriptionPlan::findOrFail($data['plan_id']);

        if ($plan->trial_days > 0 && !isset($data['skip_trial'])) {
            return array_merge($data, ['trial_enabled' => true]);
        }

        // Charge first payment
        $payment = PaymentGateway::charge([
            'amount' => $plan->price,
            'customer_id' => $data['user_id'],
            'description' => "Subscription to {$plan->name}",
        ]);

        if (!$payment->successful) {
            throw new \Exception('Payment failed: ' . $payment->error);
        }

        return array_merge($data, ['payment_id' => $payment->id]);
    }

    public function compensate(array $data): void
    {
        if (isset($data['payment_id'])) {
            PaymentGateway::refund($data['payment_id']);
        }
    }
}

class CreateTenantStep implements SagaStepInterface
{
    public function execute(array $data): array
    {
        $user = User::findOrFail($data['user_id']);

        $tenant = Tenant::create([
            'user_id' => $user->id,
            'name' => $user->name . "'s Workspace",
            'domain' => $this->generateTenantDomain($user),
        ]);

        return array_merge($data, ['tenant_id' => $tenant->id]);
    }

    public function compensate(array $data): void
    {
        if (isset($data['tenant_id'])) {
            Tenant::find($data['tenant_id'])?->delete();
        }
    }

    private function generateTenantDomain(User $user): string
    {
        $slug = str($user->name)->slug();
        $unique = $slug;
        $counter = 1;

        while (Tenant::where('domain', $unique)->exists()) {
            $unique = "{$slug}-{$counter}";
            $counter++;
        }

        return $unique;
    }
}

class SetupDatabaseStep implements SagaStepInterface
{
    public function execute(array $data): array
    {
        $tenant = Tenant::findOrFail($data['tenant_id']);

        DB::statement("CREATE DATABASE `{$tenant->database_name}`");

        Artisan::call('migrate', [
            '--database' => 'tenant',
            '--path' => 'database/migrations/tenant',
        ]);

        $tenant->update(['database_created' => true]);

        return array_merge($data, ['database_created' => true]);
    }

    public function compensate(array $data): void
    {
        if (isset($data['tenant_id'])) {
            $tenant = Tenant::find($data['tenant_id']);

            if ($tenant && $tenant->database_created) {
                DB::statement("DROP DATABASE IF EXISTS `{$tenant->database_name}`");
                $tenant->update(['database_created' => false]);
            }
        }
    }
}

class EnableFeaturesStep implements SagaStepInterface
{
    public function execute(array $data): array
    {
        $subscription = Subscription::findOrFail($data['subscription_id']);
        $plan = SubscriptionPlan::findOrFail($data['plan_id']);

        $features = $plan->features()->pluck('id')->toArray();
        $subscription->update(['features' => $features]);

        return array_merge($data, ['features_enabled' => true]);
    }

    public function compensate(array $data): void
    {
        $subscription = Subscription::find($data['subscription_id']);

        if ($subscription) {
            $subscription->update(['features' => []]);
        }
    }
}

class ActivateSubscriptionStep implements SagaStepInterface
{
    public function execute(array $data): array
    {
        $subscription = Subscription::findOrFail($data['subscription_id']);
        $plan = SubscriptionPlan::findOrFail($data['plan_id']);

        $subscription->update([
            'status' => $plan->trial_days > 0 ? 'trial' : 'active',
            'trial_ends_at' => $plan->trial_days > 0
                ? now()->addDays($plan->trial_days)
                : null,
            'current_period_start' => now(),
            'current_period_end' => now()->addMonths($plan->billing_cycle === 'monthly' ? 1 : 12),
        ]);

        return array_merge($data, ['activated' => true]);
    }

    public function compensate(array $data): void
    {
        $subscription = Subscription::find($data['subscription_id']);

        if ($subscription) {
            $subscription->update(['status' => 'cancelled', 'trial_ends_at' => null]);
        }
    }
}
```

### 3. Feature Rules Engine

```php
namespace App\Services;

use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

class FeatureAuthorizationService
{
    public function canAccessFeature(User $user, string $feature): bool
    {
        $subscription = $user->subscription;

        if (!$subscription || $subscription->status !== 'active') {
            return false;
        }

        return BusinessOrchestration::rule()->evaluate(
            "feature_access_{$feature}",
            [
                'subscription' => [
                    'plan' => $subscription->plan->name,
                    'features' => $subscription->features,
                    'status' => $subscription->status,
                ],
                'user' => [
                    'id' => $user->id,
                    'created_at' => $user->created_at,
                ],
            ]
        );
    }
}
```

### 4. Subscription Service

```php
namespace App\Services;

use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use Dimita\BusinessOrchestration\Facades\BusinessOrchestration;

class SubscriptionService
{
    public function createSubscription(User $user, SubscriptionPlan $plan, array $options = [])
    {
        $subscription = Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'status' => 'pending',
            'billing_cycle' => $plan->billing_cycle,
            'features' => [],
        ]);

        $version = BusinessOrchestration::version()->createVersion(
            $subscription,
            'Initial subscription creation'
        );

        $saga = BusinessOrchestration::saga()->startSaga(
            'SubscriptionProvisioning',
            [
                'charge_initial' => \App\Sagas\SubscriptionProvisioning\ChargeInitialPaymentStep::class,
                'create_tenant' => \App\Sagas\SubscriptionProvisioning\CreateTenantStep::class,
                'setup_database' => \App\Sagas\SubscriptionProvisioning\SetupDatabaseStep::class,
                'enable_features' => \App\Sagas\SubscriptionProvisioning\EnableFeaturesStep::class,
                'activate' => \App\Sagas\SubscriptionProvisioning\ActivateSubscriptionStep::class,
            ],
            [
                'user_id' => $user->id,
                'subscription_id' => $subscription->id,
                'plan_id' => $plan->id,
                'version_id' => $version->id,
            ]
        );

        if ($saga->status === 'completed') {
            $workflow = BusinessOrchestration::workflow()->getWorkflow('subscription', $subscription->id);
            BusinessOrchestration::workflow()->transition($workflow->id, 'activate');

            BusinessOrchestration::eventSourcing()->storeEvent(
                'SubscriptionActivated',
                Subscription::class,
                $subscription->id,
                ['saga_id' => $saga->id, 'plan_id' => $plan->id]
            );

            return ['success' => true, 'subscription' => $subscription->fresh()];
        }

        $subscription->update(['status' => 'cancelled']);

        BusinessOrchestration::eventSourcing()->storeEvent(
            'SubscriptionFailed',
            Subscription::class,
            $subscription->id,
            ['error' => $saga->error_message]
        );

        return ['success' => false, 'error' => $saga->error_message];
    }

    public function upgradePlan(Subscription $subscription, SubscriptionPlan $newPlan)
    {
        $version = BusinessOrchestration::version()->createVersion(
            $subscription,
            "Plan upgrade from {$subscription->plan->name} to {$newPlan->name}"
        );

        $subscription->update([
            'plan_id' => $newPlan->id,
            'features' => $newPlan->features()->pluck('id')->toArray(),
        ]);

        BusinessOrchestration::eventSourcing()->storeEvent(
            'PlanUpgraded',
            Subscription::class,
            $subscription->id,
            ['old_plan' => $subscription->plan->id, 'new_plan' => $newPlan->id]
        );

        return ['success' => true, 'subscription' => $subscription->fresh()];
    }

    public function cancelSubscription(Subscription $subscription, string $reason = 'user_request')
    {
        BusinessOrchestration::version()->createVersion(
            $subscription,
            "Subscription cancelled: {$reason}"
        );

        $workflow = BusinessOrchestration::workflow()->getWorkflow('subscription', $subscription->id);
        BusinessOrchestration::workflow()->transition($workflow->id, 'cancel');

        $subscription->update(['status' => 'cancelled']);

        BusinessOrchestration::eventSourcing()->storeEvent(
            'SubscriptionCancelled',
            Subscription::class,
            $subscription->id,
            ['reason' => $reason]
        );

        return ['success' => true];
    }
}
```

## Benefits

1. **Multi-step provisioning** - Automated tenant and feature setup
2. **Automatic compensation** - Rollback on any failure
3. **Trial management** - Built-in trial period handling
4. **Feature control** - Rule-based feature access
5. **Complete audit trail** - All billing and subscription changes tracked
6. **Version history** - Snapshots at each upgrade/change
7. **Workflow states** - Clear subscription lifecycle

## Next Steps

- [Document Approval Use Case](/docs/use-case-document-approval) - Document workflows
- [Multi-Device Sync Use Case](/docs/use-case-multi-device-sync) - Data synchronization
- [API Reference](/docs/api-saga-engine) - Detailed API documentation

---

**Need help?** [Open an issue](https://github.com/DIMITA/laravel-business-orchestration-engine/issues)
