<?php

namespace App\Services;

/**
 * Unified role resolution.
 *
 * The codebase transitioned from a simple `role` column on users to
 * Spatie\\Permission roles. Both currently coexist:
 *   - User::$role column (set during registration to 'pemasok')
 *   - Spatie HasRoles roles (assigned during registration via assignRole())
 *
 * This service provides a single source of truth so controllers, middleware,
 * and views never have to check both systems independently.
 */
class RoleService
{
    public function resolveRole($user): ?string
    {
        if (!$user) {
            return null;
        }

        // Prefer Spatie roles when available (they are the migration target).
        if (method_exists($user, 'getRoleNames')) {
            try {
                $roleName = $user->getRoleNames()->first();
                if ($roleName) {
                    return (string) $roleName;
                }
            } catch (\Throwable $e) {
                // Spatie tables may not be migrated yet.
            }
        }

        // Fall back to the legacy role column without triggering User::getRoleAttribute().
        $rawRole = method_exists($user, 'getAttributes')
            ? ($user->getAttributes()['role'] ?? null)
            : ($user->role ?? null);

        if (!empty($rawRole)) {
            return $rawRole instanceof \BackedEnum ? $rawRole->value : (string) $rawRole;
        }

        return null;
    }

    /**
     * Check whether the user has any of the given roles.
     */
    public function hasAnyRole($user, array $roles): bool
    {
        $role = $this->resolveRole($user);

        return $role !== null && in_array($role, $roles, true);
    }

    /**
     * All roles recognised by the supply-chain application.
     */
    public static function all(): array
    {
        return [
            'pemasok',
            'sustainability_officer',
            'management',
            'eksportir_importir',
        ];
    }
}
