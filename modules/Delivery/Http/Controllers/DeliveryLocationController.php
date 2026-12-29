<?php

namespace Modules\Delivery\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Delivery\Http\Requests\LocationRequest;
use Modules\Delivery\Models\DeliveryLocation;

class DeliveryLocationController extends Controller
{
    public function index(Request $request)
    {
        $locations = DeliveryLocation::query()
            ->withCount('delivery_areas')
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('location_name', 'like', '%'.$request->input('search').'%');
            })
            ->orderBy('location_name')
            ->paginate(50)
            ->withQueryString();

        return Inertia::render('app/deliveries/locations/Index', [
            'locations' => $locations,
            'filters' => $request->only('search'),
            'count_locations' => DeliveryLocation::count(),
        ]);
    }

    public function create()
    {
        return Inertia::render('app/deliveries/locations/Create');
    }

    public function store(LocationRequest $request)
    {
        DeliveryLocation::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'location added successfully']);

        return redirect()->route('delivery-locations.index');
    }

    public function edit(DeliveryLocation $delivery_location)
    {
        return Inertia::render('app/deliveries/locations/Edit', [
            'delivery_location' => $delivery_location,
        ]);
    }

    public function update(LocationRequest $request, DeliveryLocation $delivery_location)
    {
        $delivery_location->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'location updated successfully']);

        return redirect()->route('delivery-locations.index');
    }

    public function destroy(Request $request, DeliveryLocation $delivery_location)
    {
        $delivery_location->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'location deleted successfully']);

        return redirect()->back();
    }
}
