<?php

namespace App\Services;

use App\Models\Permission;
use App\Models\User;

class RolePermissionPresetService
{
    public function profiles(): array
    {
        return config('access.profiles', []);
    }

    public function permissionIdsForRole(?string $role): array
    {
        $patterns = $this->profiles()[$role ?? '']['match'] ?? [];
        return Permission::query()->get(['id', 'name'])
            ->filter(fn (Permission $permission) => $this->matchesAnyPattern($permission->name, $patterns))
            ->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
    }

    public function syncUserToRolePreset(User $user): void
    {
        $user->permissions()->sync($this->permissionIdsForRole($user->role));
    }

    private function matchesAnyPattern(string $name, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if ($pattern === '*' || $name === $pattern ||
                (str_ends_with($pattern, '*') && str_starts_with($name, substr($pattern, 0, -1)))) {
                return true;
            }
        }
        return false;
    }
}
