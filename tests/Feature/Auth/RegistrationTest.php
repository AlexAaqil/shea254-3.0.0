<?php

use App\Models\User;
use Modules\User\Enums\UserRoles;

test('registration screen can be rendered', function () {
    $this->get(route('signup'))->assertOk();
});

test('new users can register', function () {
    $response = $this->post(route('signup.store'), [
        'first_name' => 'Test',
        'last_name' => 'User',
        'email' => 'test@example.com',
        'phone_number' => '254712345678',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'test@example.com')->firstOrFail();
    expect($user->first_name)->toBe('Test');
    expect($user->last_name)->toBe('User');
    expect($user->phone_number)->toBe('254712345678');
    expect($user->user_level)->toBe(UserRoles::USER);
    expect($user->user_status)->toBeTrue();
});

test('registration validates phone number format', function () {
    $response = $this->from(route('signup'))->post(route('signup.store'), [
        'first_name' => 'Test',
        'last_name' => 'User',
        'email' => 'test@example.com',
        'phone_number' => '0712345678',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $response->assertSessionHasErrors('phone_number');
    $this->assertGuest();
});

test('registration validates unique email', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $response = $this->from(route('signup'))->post(route('signup.store'), [
        'first_name' => 'Test',
        'last_name' => 'User',
        'email' => 'taken@example.com',
        'phone_number' => '254712345678',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $response->assertSessionHasErrors('email');
});
