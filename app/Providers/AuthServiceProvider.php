<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use App\Models\BudgetAllocation;
use App\Models\SupplementaryAllocation;
use App\Models\AllocationDistribution;
use App\Models\User;
use App\Policies\BudgetAllocationPolicy;
use App\Policies\SupplementaryAllocationPolicy;
use App\Policies\AllocationDistributionPolicy;
use App\Policies\UserPolicy;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        BudgetAllocation::class => BudgetAllocationPolicy::class,
        SupplementaryAllocation::class => SupplementaryAllocationPolicy::class,
        AllocationDistribution::class => AllocationDistributionPolicy::class,
        User::class => UserPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        // Super Administrators implicitly have all system permissions and capabilities
        Gate::before(function ($user, string $ability, array $arguments = []) {
            if (!method_exists($user, 'isSuperAdmin') || !$user->isSuperAdmin()) {
                return null;
            }

            // Preserve UserPolicy safeguards (prevent self-deletion / self-deactivation / deleting Super Admin)
            if (in_array($ability, ['delete', 'toggleStatus'], true) && isset($arguments[0]) && $arguments[0] instanceof User) {
                return null;
            }

            return true;
        });
    }
}
