<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\ContactMessage\Models\Comment;

test('admins and cashiers can view, search, open and delete contact messages', function () {
    $first = Comment::create([
        'full_name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'phone_number' => '254712345678',
        'message' => 'Hello there',
    ]);
    $second = Comment::create([
        'full_name' => 'John Smith',
        'email' => 'john@example.com',
        'phone_number' => '254711111111',
        'message' => 'Question about delivery',
    ]);

    $admin = adminUser();
    $cashier = User::factory()->cashier()->create();

    foreach ([$admin, $cashier] as $user) {
        $this->actingAs($user)
            ->get(route('contact-messages.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('app/contact-messages/Index')
                ->where('count_messages', 2)
                ->has('messages.data', 2));
    }

    $this->actingAs($admin)
        ->get(route('contact-messages.index', ['search' => 'jane@example.com']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('count_messages', 2)
            ->where('messages.total', 1)
            ->where('messages.data.0.id', $first->id));

    $this->actingAs($admin)
        ->get(route('contact-messages.index', ['search' => 'John']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('messages.total', 1)
            ->where('messages.data.0.id', $second->id));

    $this->actingAs($admin)
        ->get(route('contact-messages.edit', $second))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/contact-messages/Edit')
            ->where('message.id', $second->id));

    $this->actingAs($cashier)
        ->delete(route('contact-messages.destroy', $first))
        ->assertRedirect(route('contact-messages.index'));

    expect(Comment::find($first->id))->toBeNull();
    expect(Comment::find($second->id))->not->toBeNull();
});

test('customers and guests cannot access contact message management', function () {
    Comment::create([
        'full_name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'phone_number' => '254712345678',
        'message' => 'Hello there',
    ]);

    $customer = User::factory()->create();

    $this->get(route('contact-messages.index'))
        ->assertRedirect(route('login'));

    $this->actingAs($customer)
        ->get(route('contact-messages.index'))
        ->assertForbidden();

    $this->actingAs($customer)
        ->delete(route('contact-messages.destroy', Comment::first()))
        ->assertForbidden();

    expect(Comment::count())->toBe(1);
});
