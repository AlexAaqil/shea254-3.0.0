<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use Modules\User\Enums\UserRoles;
use Modules\User\Models\User as BaseUser;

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
class User extends BaseUser
{
    // This just extends the module's User model from user module
}
