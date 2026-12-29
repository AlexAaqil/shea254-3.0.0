<?php

namespace Modules\User\Enums;

enum UserRoles: int
{
    case SUPER_ADMIN = 0;
    case ADMIN = 1;
    case USER = 2;
    case CASHIER = 3;

    public function label(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'Super Admin',
            self::ADMIN => 'Admin',
            self::CASHIER => 'Cashier',
            self::USER => 'Customer',
        };
    }

    public static function labels(): array
    {
        $labels = [];

        foreach (self::cases() as $role) {
            $labels[$role->value] = $role->label();
        }

        return $labels;
    }

    public static function adminLabels(): array
    {
        return [
            self::USER->value => self::USER->label(),
            self::ADMIN->value => self::ADMIN->label(),
            self::CASHIER->value => self::CASHIER->label(),
        ];
    }

    public static function superAdminLabels(): array
    {
        return [
            self::SUPER_ADMIN->value => self::SUPER_ADMIN->label(),
            self::ADMIN->value => self::ADMIN->label(),
            self::CASHIER->value => self::CASHIER->label(),
            self::USER->value => self::USER->label(),
        ];
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $r) => [$r->value => $r->label()])
            ->all();
    }

    public static function adminOptions(): array
    {
        return collect(self::cases())
            ->reject(fn (self $r) => $r === self::SUPER_ADMIN)
            ->mapWithKeys(fn (self $r) => [$r->value => $r->label()])
            ->all();
    }

    public static function optionsFor(self $role): array
    {
        return match ($role) {
            self::SUPER_ADMIN => self::options(),
            self::ADMIN => self::adminOptions(),
            default => [],
        };
    }

    public static function tryFromLabel(string $label): ?self
    {
        foreach (self::cases() as $role) {
            if (strtolower($role->label()) === strtolower(trim($label))) {
                return $role;
            }
        }

        return null;
    }
}
