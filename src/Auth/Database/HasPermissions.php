<?php

namespace LaveroAdmin\Admin\Auth\Database;

use Illuminate\Support\Collection;

trait HasPermissions
{
    /**
     * Request-scoped memoized permissions collection.
     *
     * @var Collection|null
     */
    protected ?Collection $cachedPermissions = null;

    /**
     * Get all permissions of user (memoized per model instance).
     *
     * @return Collection
     */
    public function allPermissions(): Collection
    {
        if ($this->cachedPermissions !== null) {
            return $this->cachedPermissions;
        }

        $rolePermissions = $this->relationLoaded('roles')
            ? $this->roles->loadMissing('permissions')->pluck('permissions')->flatten()
            : $this->roles()->with('permissions')->get()->pluck('permissions')->flatten();

        $directPermissions = $this->relationLoaded('permissions')
            ? $this->permissions
            : $this->permissions()->get();

        return $this->cachedPermissions = $rolePermissions->merge($directPermissions);
    }

    /**
     * Clear the request-scoped memoized permissions cache.
     *
     * @return void
     */
    public function flushPermissionCache(): void
    {
        $this->cachedPermissions = null;
    }

    /**
     * Check if user has permission.
     *
     * @param $ability
     * @param array $arguments
     *
     * @return bool
     */
    public function can($ability, $arguments = []): bool
    {
        if (empty($ability)) {
            return true;
        }

        if ($this->isAdministrator()) {
            return true;
        }

        return $this->allPermissions()->pluck('slug')->contains($ability);
    }

    /**
     * Check if user has no permission.
     *
     * @param $permission
     *
     * @return bool
     */
    public function cannot(string $permission): bool
    {
        return !$this->can($permission);
    }

    /**
     * Check if user is administrator.
     *
     * @return mixed
     */
    public function isAdministrator(): bool
    {
        return $this->isRole('administrator');
    }

    /**
     * Check if user is $role.
     *
     * @param string $role
     *
     * @return mixed
     */
    public function isRole(string $role): bool
    {
        return $this->roles->pluck('slug')->contains($role);
    }

    /**
     * Check if user in $roles.
     *
     * @param array $roles
     *
     * @return mixed
     */
    public function inRoles(array $roles = []): bool
    {
        return $this->roles->pluck('slug')->intersect($roles)->isNotEmpty();
    }

    /**
     * If visible for roles.
     *
     * @param $roles
     *
     * @return bool
     */
    public function visible(array $roles = []): bool
    {
        if (empty($roles)) {
            return true;
        }

        $roles = array_column($roles, 'slug');

        return $this->inRoles($roles) || $this->isAdministrator();
    }

    /**
     * Detach models from the relationship.
     *
     * @return void
     */
    protected static function bootHasPermissions()
    {
        static::deleting(function ($model) {
            $model->roles()->detach();

            $model->permissions()->detach();
        });
    }
}
