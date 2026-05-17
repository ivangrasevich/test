<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use App\Models\Permission;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\ServiceProvider;

class PermissionServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (isDatabaseAvailable('permissions')) {
            $this->registerPermissions();
        }
    }

    private function registerPermissions(): void
    {
        $permissions = Cache::remember(
            'app_permissions',
            now()->addDay(),
            static fn () => Permission::query()->pluck('title')->all(),
        );

        foreach ($permissions as $title) {
            Gate::define($title, static function (User $user) use ($title): bool {
                return $user->roles()
                    ->withWhereHas(
                        'permissions',
                        static fn ($q) => $q->where('title', $title)
                    )
                    ->exists();
            });
        }
    }
}
