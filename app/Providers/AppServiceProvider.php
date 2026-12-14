<?php

namespace App\Providers;

use App\Models\RecordDocument;
use App\Models\RegistryRecord;
use App\Models\User;
use App\Policies\RecordDocumentPolicy;
use App\Policies\RegistryRecordPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(RegistryRecord::class, RegistryRecordPolicy::class);
        Gate::policy(RecordDocument::class, RecordDocumentPolicy::class);

        Gate::before(function (User $user, string $ability): ?bool {
            if (! $user->is_active || $user->isLocked()) {
                return false;
            }

            if (str_contains($ability, '.')) {
                return $user->hasPermission($ability);
            }

            return null;
        });
    }
}
