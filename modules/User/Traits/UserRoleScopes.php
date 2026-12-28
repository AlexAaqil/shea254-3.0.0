<?php

namespace Modules\User\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Modules\User\Enums\UserRoles;

trait UserRoleScopes
{
    /**
     * Scope to return users visible based on the role of the authenticated user.
     */
    public function scopeVisibleToRole(Builder $query, UserRoles|int|string|null $role): Builder
    {
        if (! $role instanceof UserRoles) {
            $role = is_numeric($role) ? UserRoles::tryFrom((int) $role) : UserRoles::tryFromLabel((string) $role);
        }

        return match ($role) {
            UserRoles::SUPER_ADMIN => $query, // See everyone
            UserRoles::ADMIN => $query->whereIn('user_level', [
                UserRoles::ADMIN->value,
                UserRoles::USER->value,
            ]),
            UserRoles::CASHIER, UserRoles::USER => $query->where('id', Auth::id()), // See self only
            default => $query->whereRaw('1 = 0'),
        };
    }
}
