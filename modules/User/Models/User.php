<?php

namespace Modules\User\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Modules\Payment\Models\Payment;
use Modules\Product\Models\ProductReview;
use Modules\Sales\Models\Sale;
use Modules\User\Enums\UserRoles;
use Modules\User\Traits\UserRoleScopes;

/**
 * @property int $id
 * @property string $first_name
 * @property string $last_name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $phone_number
 * @property UserRoles|null $user_level
 * @property bool $user_status
 * @property string $password
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $full_name
 * @property-read string|null $role_label
 * @property-read string $status_label
 * @property-read bool $email_verified
 * @property-read string|null $image_url
 * @property-read string|null $avatar
 */
class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable, UserRoleScopes;

    protected $guarded = [];

    protected $hidden = [
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'remember_token',
    ];

    protected $appends = [
        'full_name',
        'role_label',
        'status_label',
        'image_url',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'user_level' => UserRoles::class,
            'user_status' => 'boolean',
        ];
    }

    public function getEmailVerifiedAttribute(): bool
    {
        return $this->email_verified_at !== null;
    }

    public function setEmailVerifiedAttribute($value): void
    {
        $this->attributes['email_verified_at'] = $value ? now() : null;
    }

    public function isSuperAdmin(): bool
    {
        return $this->user_level === UserRoles::SUPER_ADMIN;
    }

    /**
     * Legacy semantics: both super admins and admins are considered admins.
     */
    public function isAdmin(): bool
    {
        return in_array($this->user_level, [UserRoles::SUPER_ADMIN, UserRoles::ADMIN], true);
    }

    public function isCashier(): bool
    {
        return $this->user_level === UserRoles::CASHIER;
    }

    public function hasRole(string $role_name): bool
    {
        $normalized = strtolower(trim($role_name));

        foreach (UserRoles::cases() as $role) {
            if (strtolower($role->name) === $normalized || strtolower($role->label()) === $normalized) {
                return $this->user_level?->value === $role->value;
            }
        }

        return false;
    }

    public function hasAnyRole(array $role_names): bool
    {
        foreach ($role_names as $role_name) {
            if ($this->hasRole((string) $role_name)) {
                return true;
            }
        }

        return false;
    }

    public function getRoleLabelAttribute(): ?string
    {
        return $this->user_level?->label();
    }

    public function getUserLevelValueAttribute(): ?int
    {
        return $this->user_level?->value;
    }

    public function scopeFilterByRole(Builder $query, string|int|null $role): Builder
    {
        if ($role === null || $role === '' || $role === 'null') {
            return $query;
        }

        if (is_numeric($role)) {
            return $query->where('user_level', (int) $role);
        }

        $roleEnum = UserRoles::tryFromLabel((string) $role);
        if ($roleEnum) {
            return $query->where('user_level', $roleEnum->value);
        }

        return $query;
    }

    public function scopeOrderByRolePriority(Builder $query): Builder
    {
        return $query->orderByRaw(
            'CASE
                WHEN user_level = ? THEN 1
                WHEN user_level = ? THEN 2
                WHEN user_level = ? THEN 3
                WHEN user_level = ? THEN 4
                ELSE 5
            END ASC',
            [
                UserRoles::SUPER_ADMIN->value,
                UserRoles::ADMIN->value,
                UserRoles::CASHIER->value,
                UserRoles::USER->value,
            ]
        )->orderBy('first_name');
    }

    public function isActive(): bool
    {
        return (bool) $this->user_status;
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->user_status ? 'Active' : 'Inactive';
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function getInitialsAttribute(): string
    {
        return strtoupper(substr((string) $this->first_name, 0, 1).substr((string) $this->last_name, 0, 1));
    }

    public function getPhoneNumbersAttribute(): string
    {
        return $this->phone_number;
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->profile_photo_path ? asset('storage/'.$this->profile_photo_path) : null;
    }

    public function getAvatarAttribute(): ?string
    {
        return $this->image_url;
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        return $query->where(function ($query) use ($term) {
            $query->where('first_name', 'LIKE', "%{$term}%")
                ->orWhere('last_name', 'LIKE', "%{$term}%")
                ->orWhere('email', 'LIKE', "%{$term}%");
        });
    }

    public function sales()
    {
        return $this->hasMany(Sale::class, 'user_id');
    }

    public function product_reviews()
    {
        return $this->hasMany(ProductReview::class, 'user_id');
    }

    public function payments()
    {
        return $this->hasManyThrough(Payment::class, Sale::class, 'user_id', 'order_id');
    }
}
