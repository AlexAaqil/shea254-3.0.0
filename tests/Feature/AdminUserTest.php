<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\User\Enums\UserRoles;

function userPayload(array $overrides = []): array
{
    return array_merge([
        'first_name' => 'New',
        'last_name' => 'Person',
        'email' => 'new.person@example.com',
        'phone_number' => '254712345678',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'user_level' => UserRoles::USER->value,
        'user_status' => true,
    ], $overrides);
}

test('super admins see all users with role counts, search and role filters', function () {
    $superAdmin = adminUser(['first_name' => 'Super', 'last_name' => 'Admin']);
    $adminRole = User::factory()->admin()->create(['first_name' => 'Ada', 'last_name' => 'Admin']);
    $cashier = User::factory()->cashier()->create(['first_name' => 'Cassy', 'last_name' => 'Cash']);
    $customer = User::factory()->create(['first_name' => 'Cathy', 'last_name' => 'Customer', 'email' => 'cathy@example.com']);

    $this->actingAs($superAdmin)
        ->get(route('users.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/users/Index')
            ->where('users.meta.total', 4)
            ->where('role_counts.'.UserRoles::SUPER_ADMIN->value.'.count', 1)
            ->where('role_counts.'.UserRoles::ADMIN->value.'.count', 1)
            ->where('role_counts.'.UserRoles::CASHIER->value.'.count', 1)
            ->where('role_counts.'.UserRoles::USER->value.'.count', 1));

    $this->actingAs($superAdmin)
        ->get(route('users.index', ['search' => 'cathy@example.com']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('users.meta.total', 1)
            ->where('users.data.0.id', $customer->id));

    $this->actingAs($superAdmin)
        ->get(route('users.index', ['role' => UserRoles::CASHIER->value]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('users.meta.total', 1)
            ->where('users.data.0.id', $cashier->id));

    $this->actingAs($superAdmin)
        ->get(route('users.index', ['search' => 'Ada']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('users.meta.total', 1)
            ->where('users.data.0.id', $adminRole->id));
});

test('admins cannot see super admins or cashiers in the users list', function () {
    $superAdmin = adminUser();
    $admin = User::factory()->admin()->create();
    User::factory()->cashier()->create();
    $customer = User::factory()->create();

    $this->actingAs($admin)
        ->get(route('users.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('users.meta.total', 2)
            ->where('users.data.0.id', $admin->id)
            ->where('users.data.1.id', $customer->id));
});

test('super admins can create users with any role and verification status', function () {
    $superAdmin = adminUser();

    $this->actingAs($superAdmin)
        ->get(route('users.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/users/Create')
            ->where('can_verify_email', true)
            ->where('role_options.'.UserRoles::SUPER_ADMIN->value, 'Super Admin'));

    $this->actingAs($superAdmin)
        ->post(route('users.store'), userPayload([
            'user_level' => UserRoles::SUPER_ADMIN->value,
            'email_verified' => true,
            'user_status' => true,
        ]))
        ->assertRedirect(route('users.index'));

    $user = User::where('email', 'new.person@example.com')->firstOrFail();
    expect($user->user_level)->toBe(UserRoles::SUPER_ADMIN);
    expect($user->user_status)->toBeTrue();
    expect($user->email_verified_at)->not->toBeNull();
    expect(Hash::check('Password123!', $user->password))->toBeTrue();
});

test('admin role cannot assign super admin or email verification', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('users.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/users/Create')
            ->where('can_verify_email', false)
            ->missing('role_options.'.UserRoles::SUPER_ADMIN->value));

    $this->actingAs($admin)
        ->post(route('users.store'), userPayload([
            'user_level' => UserRoles::SUPER_ADMIN->value,
        ]))
        ->assertForbidden();

    expect(User::where('email', 'new.person@example.com')->exists())->toBeFalse();

    $this->actingAs($admin)
        ->post(route('users.store'), userPayload([
            'email' => 'verified.customer@example.com',
            'email_verified' => true,
            'user_status' => false,
        ]))
        ->assertRedirect(route('users.index'));

    $user = User::where('email', 'verified.customer@example.com')->firstOrFail();
    expect($user->email_verified_at)->toBeNull();
    expect($user->user_status)->toBeFalse();
});

test('user creation validates input', function () {
    $superAdmin = adminUser();

    $this->actingAs($superAdmin)
        ->from(route('users.create'))
        ->post(route('users.store'), [])
        ->assertSessionHasErrors([
            'first_name',
            'last_name',
            'email',
            'phone_number',
            'password',
            'user_level',
        ]);

    $this->actingAs($superAdmin)
        ->from(route('users.create'))
        ->post(route('users.store'), userPayload([
            'phone_number' => '0712345678',
            'password' => 'short',
            'password_confirmation' => 'different',
            'user_level' => 99,
        ]))
        ->assertSessionHasErrors(['phone_number', 'password', 'user_level']);

    $existing = User::factory()->create();

    $this->actingAs($superAdmin)
        ->from(route('users.create'))
        ->post(route('users.store'), userPayload([
            'email' => $existing->email,
        ]))
        ->assertSessionHasErrors(['email']);
});

test('super admins can edit, update and verify any user', function () {
    $superAdmin = adminUser();
    $otherSuperAdmin = adminUser(['email' => 'other.super@example.com']);
    $target = User::factory()->create();

    $this->actingAs($superAdmin)
        ->get(route('users.edit', $otherSuperAdmin))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/users/Edit')
            ->where('user.id', $otherSuperAdmin->id)
            ->where('can_verify_email', true));

    $this->actingAs($superAdmin)
        ->put(route('users.update', $target), userPayload([
            'first_name' => 'Changed',
            'last_name' => 'Name',
            'email' => 'changed@example.com',
            'phone_number' => '254799999999',
            'password' => '',
            'password_confirmation' => '',
            'user_level' => UserRoles::CASHIER->value,
            'user_status' => true,
            'email_verified' => true,
        ]))
        ->assertRedirect(route('users.index'));

    $target->refresh();
    expect($target->first_name)->toBe('Changed');
    expect($target->email)->toBe('changed@example.com');
    expect($target->phone_number)->toBe('254799999999');
    expect($target->user_level)->toBe(UserRoles::CASHIER);
    expect($target->email_verified_at)->not->toBeNull();

    $this->actingAs($superAdmin)
        ->put(route('users.update', $target), userPayload([
            'first_name' => 'Changed',
            'last_name' => 'Name',
            'email' => 'changed@example.com',
            'phone_number' => '254799999999',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
            'user_level' => UserRoles::CASHIER->value,
            'user_status' => false,
            'email_verified' => false,
        ]))
        ->assertRedirect(route('users.index'));

    $target->refresh();
    expect(Hash::check('NewPassword123!', $target->password))->toBeTrue();
    expect($target->user_status)->toBeFalse();
    expect($target->email_verified_at)->toBeNull();

    // Updating your own account with the same email should pass validation.
    $this->actingAs($superAdmin)
        ->put(route('users.update', $superAdmin), userPayload([
            'first_name' => $superAdmin->first_name,
            'last_name' => $superAdmin->last_name,
            'email' => $superAdmin->email,
            'phone_number' => $superAdmin->phone_number,
            'password' => '',
            'password_confirmation' => '',
            'user_level' => UserRoles::SUPER_ADMIN->value,
        ]))
        ->assertSessionHasNoErrors();
});

test('admins cannot edit, update, delete or toggle super admins', function () {
    $admin = User::factory()->admin()->create();
    $superAdmin = adminUser();

    $payload = userPayload([
        'email' => $superAdmin->email,
        'password' => '',
        'password_confirmation' => '',
    ]);

    $this->actingAs($admin)
        ->put(route('users.update', $superAdmin), $payload)
        ->assertForbidden();

    $this->actingAs($admin)
        ->put(route('users.update', $superAdmin), [
            ...$payload,
            'user_level' => UserRoles::SUPER_ADMIN->value,
            'user_status' => false,
        ])
        ->assertForbidden();

    $this->actingAs($admin)
        ->delete(route('users.destroy', $superAdmin))
        ->assertForbidden();

    $this->actingAs($admin)
        ->patch(route('users.toggle-status', $superAdmin))
        ->assertForbidden();

    expect(User::find($superAdmin->id))->not->toBeNull();
    expect($superAdmin->fresh()->user_status)->toBeTrue();
});

test('users can toggle status and delete accounts with safeguards', function () {
    $superAdmin = adminUser();
    $target = User::factory()->create();

    $this->actingAs($superAdmin)
        ->patch(route('users.toggle-status', $target))
        ->assertRedirect();

    expect($target->fresh()->user_status)->toBeFalse();

    $this->actingAs($superAdmin)
        ->patch(route('users.toggle-status', $target))
        ->assertRedirect();

    expect($target->fresh()->user_status)->toBeTrue();

    $this->actingAs($superAdmin)
        ->from(route('users.index'))
        ->delete(route('users.destroy', $superAdmin))
        ->assertRedirect(route('users.index'));

    expect(User::find($superAdmin->id))->not->toBeNull();

    $this->actingAs($superAdmin)
        ->delete(route('users.destroy', $target))
        ->assertRedirect(route('users.index'));

    expect(User::find($target->id))->toBeNull();
});

test('only admins can access user management', function () {
    $customer = User::factory()->create();
    $cashier = User::factory()->cashier()->create();

    $this->get(route('users.index'))->assertRedirect(route('login'));

    foreach ([$customer, $cashier] as $user) {
        $this->actingAs($user)
            ->get(route('users.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('users.store'), userPayload())
            ->assertForbidden();
    }
});
