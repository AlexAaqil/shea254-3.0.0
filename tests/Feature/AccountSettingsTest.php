<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('profile edit exposes role-aware account deletion flag and verification state', function () {
    $customer = User::factory()->create();

    $this->actingAs($customer)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Profile')
            ->where('mustVerifyEmail', true)
            ->where('canDeleteAccount', true)
            ->where('status', null)
            ->has('passwordRules'));

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Profile')
            ->where('canDeleteAccount', false));

    $superAdmin = adminUser();

    $this->actingAs($superAdmin)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Profile')
            ->where('canDeleteAccount', false));
});

test('appearance settings page renders', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('appearance.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('settings/Appearance'));
});

test('profile update validates phone number and unique email', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => $other->email,
            'phone_number' => '0712345678',
        ])
        ->assertSessionHasErrors(['email', 'phone_number']);

    expect($user->fresh()->email)->not->toBe($other->email);
});

test('profile deletion requires the current password', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'), [])
        ->assertSessionHasErrors(['password']);

    expect(User::find($user->id))->not->toBeNull();
});
