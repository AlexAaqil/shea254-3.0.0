<?php

namespace Modules\User\Enums;

/**
 * The legacy `users.user_status` column is a boolean (1 = active, 0 = inactive).
 * Keep the enum for label lookup while exposing only the boolean-backed options.
 */
enum UserStatuses: int
{
    case INACTIVE = 0;
    case ACTIVE = 1;
    case SUSPENDED = 2;

    public function label(): string
    {
        return match ($this) {
            self::INACTIVE => 'Inactive',
            self::ACTIVE => 'Active',
            self::SUSPENDED => 'Inactive',
        };
    }

    public static function labels(): array
    {
        return self::options();
    }

    public static function options(): array
    {
        return [
            self::INACTIVE->value => self::INACTIVE->label(),
            self::ACTIVE->value => self::ACTIVE->label(),
        ];
    }
}
