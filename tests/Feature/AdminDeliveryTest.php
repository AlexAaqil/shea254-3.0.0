<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Delivery\Models\DeliveryArea;
use Modules\Delivery\Models\DeliveryLocation;

test('admins can manage delivery locations', function () {
    $admin = adminUser();

    $this->actingAs($admin)
        ->get(route('delivery-locations.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/deliveries/locations/Index')
            ->where('count_locations', 0));

    $this->actingAs($admin)
        ->get(route('delivery-locations.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('app/deliveries/locations/Create'));

    $this->actingAs($admin)
        ->post(route('delivery-locations.store'), ['location_name' => 'Nairobi'])
        ->assertRedirect(route('delivery-locations.index'));

    $location = DeliveryLocation::where('location_name', 'Nairobi')->firstOrFail();

    $this->actingAs($admin)
        ->from(route('delivery-locations.create'))
        ->post(route('delivery-locations.store'), ['location_name' => 'Nairobi'])
        ->assertSessionHasErrors(['location_name']);

    $this->actingAs($admin)
        ->from(route('delivery-locations.create'))
        ->post(route('delivery-locations.store'), [])
        ->assertSessionHasErrors(['location_name']);

    $this->actingAs($admin)
        ->get(route('delivery-locations.edit', $location))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/deliveries/locations/Edit')
            ->where('delivery_location.id', $location->id));

    $this->actingAs($admin)
        ->put(route('delivery-locations.update', $location), ['location_name' => 'Nairobi City'])
        ->assertRedirect(route('delivery-locations.index'));

    expect($location->fresh()->location_name)->toBe('Nairobi City');

    // Updating a location with its own name should not trip the unique rule.
    $this->actingAs($admin)
        ->put(route('delivery-locations.update', $location), ['location_name' => 'Nairobi City'])
        ->assertSessionHasNoErrors();

    makeLocation('Mombasa');

    $this->actingAs($admin)
        ->get(route('delivery-locations.index', ['search' => 'Mombasa']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('count_locations', 2)
            ->where('locations.total', 1)
            ->where('locations.data.0.location_name', 'Mombasa'));

    $this->actingAs($admin)
        ->delete(route('delivery-locations.destroy', $location))
        ->assertRedirect();

    expect(DeliveryLocation::find($location->id))->toBeNull();
});

test('admins can manage delivery areas', function () {
    $admin = adminUser();
    $nairobi = makeLocation('Nairobi');
    $mombasa = makeLocation('Mombasa');

    $this->actingAs($admin)
        ->get(route('delivery-areas.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/deliveries/areas/Create')
            ->has('locations', 2));

    $this->actingAs($admin)
        ->post(route('delivery-areas.store'), [
            'delivery_location_id' => $nairobi->id,
            'area_name' => 'Westlands',
            'price' => 250,
        ])
        ->assertRedirect(route('delivery-areas.index'));

    $area = DeliveryArea::where('area_name', 'Westlands')->firstOrFail();
    expect((float) $area->price)->toBe(250.0);
    expect($area->delivery_location_id)->toBe($nairobi->id);

    $this->actingAs($admin)
        ->from(route('delivery-areas.create'))
        ->post(route('delivery-areas.store'), [
            'delivery_location_id' => $nairobi->id,
            'area_name' => 'Westlands',
            'price' => 250,
        ])
        ->assertSessionHasErrors(['area_name']);

    $this->actingAs($admin)
        ->from(route('delivery-areas.create'))
        ->post(route('delivery-areas.store'), [
            'delivery_location_id' => 9999,
            'area_name' => '',
            'price' => 'free',
        ])
        ->assertSessionHasErrors(['area_name', 'price', 'delivery_location_id']);

    makeArea($mombasa, 'Nyali', 400);

    $this->actingAs($admin)
        ->get(route('delivery-areas.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/deliveries/areas/Index')
            ->where('count_areas', 2)
            ->has('locations.data', 2));

    $this->actingAs($admin)
        ->get(route('delivery-areas.index', ['search' => 'Westlands']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('count_areas', 2)
            ->where('locations.data.0.location_name', 'Mombasa')
            ->has('locations.data.0.delivery_areas', 0)
            ->where('locations.data.1.location_name', 'Nairobi')
            ->has('locations.data.1.delivery_areas', 1)
            ->where('locations.data.1.delivery_areas.0.area_name', 'Westlands'));

    $this->actingAs($admin)
        ->get(route('delivery-areas.edit', $area))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/deliveries/areas/Edit')
            ->where('delivery_area.id', $area->id)
            ->has('locations', 2));

    $this->actingAs($admin)
        ->put(route('delivery-areas.update', $area), [
            'delivery_location_id' => $mombasa->id,
            'area_name' => 'Nyali',
            'price' => 300,
        ])
        ->assertSessionHasErrors(['area_name']);

    $this->actingAs($admin)
        ->put(route('delivery-areas.update', $area), [
            'delivery_location_id' => $mombasa->id,
            'area_name' => 'Bamburi',
            'price' => 300,
        ])
        ->assertRedirect(route('delivery-areas.index'));

    $area->refresh();
    expect($area->area_name)->toBe('Bamburi');
    expect($area->delivery_location_id)->toBe($mombasa->id);
    expect((float) $area->price)->toBe(300.0);

    $this->actingAs($admin)
        ->delete(route('delivery-areas.destroy', $area))
        ->assertRedirect();

    expect(DeliveryArea::find($area->id))->toBeNull();
});

test('checkout helper endpoints return areas and shipping costs', function () {
    $location = makeLocation('Nakuru');
    $area = makeArea($location, 'Milimani', 350.5);
    makeArea($location, 'CBD', 150);

    $this->getJson(route('areas.fetch', ['location' => $location->id]))
        ->assertOk()
        ->assertExactJson([
            ['id' => $area->id + 1, 'area_name' => 'CBD'],
            ['id' => $area->id, 'area_name' => 'Milimani'],
        ]);

    $this->getJson(route('areas.shipping-cost', ['area' => $area->id]))
        ->assertOk()
        ->assertExactJson(['price' => 350.5]);

    $this->getJson(route('areas.fetch', ['location' => 9999]))
        ->assertOk()
        ->assertExactJson([]);
});

test('non-admin roles cannot manage delivery locations or areas', function () {
    $customer = User::factory()->create();
    $cashier = User::factory()->cashier()->create();
    $adminRole = User::factory()->admin()->create();
    $location = makeLocation();
    $area = makeArea($location);

    foreach ([$customer, $cashier] as $user) {
        $this->actingAs($user)
            ->get(route('delivery-locations.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('delivery-areas.store'), [
                'delivery_location_id' => $location->id,
                'area_name' => 'Denied',
                'price' => 10,
            ])
            ->assertForbidden();
    }

    // Admins (non-super-admin) are allowed.
    $this->actingAs($adminRole)
        ->get(route('delivery-locations.index'))
        ->assertOk();

    $this->actingAs($adminRole)
        ->get(route('delivery-areas.edit', $area))
        ->assertOk();
});
