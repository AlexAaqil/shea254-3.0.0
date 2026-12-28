<?php

namespace Modules\Delivery\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Delivery\Http\Requests\AreaRequest;
use Modules\Delivery\Models\DeliveryArea;
use Modules\Delivery\Models\DeliveryLocation;

class DeliveryAreaController extends Controller
{
    public function index(Request $request)
    {
        $locations = DeliveryLocation::query()
            ->with(['delivery_areas' => function ($query) use ($request) {
                $query->when($request->filled('search'), function ($q) use ($request) {
                    $q->where('area_name', 'like', '%'.$request->input('search').'%');
                })->orderBy('area_name');
            }])
            ->orderBy('location_name')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('app/deliveries/areas/Index', [
            'locations' => $locations,
            'filters' => $request->only('search'),
            'count_areas' => DeliveryArea::count(),
        ]);
    }

    public function create()
    {
        $locations = DeliveryLocation::orderBy('location_name')->get();

        return Inertia::render('app/deliveries/areas/Create', [
            'locations' => $locations,
        ]);
    }

    public function store(AreaRequest $request)
    {
        DeliveryArea::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'area added successfully']);

        return redirect()->route('delivery-areas.index');
    }

    public function edit(DeliveryArea $delivery_area)
    {
        $locations = DeliveryLocation::orderBy('location_name')->get();

        return Inertia::render('app/deliveries/areas/Edit', [
            'delivery_area' => $delivery_area,
            'locations' => $locations,
        ]);
    }

    public function update(AreaRequest $request, DeliveryArea $delivery_area)
    {
        $delivery_area->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'area updated successfully']);

        return redirect()->route('delivery-areas.index');
    }

    public function destroy(Request $request, DeliveryArea $delivery_area)
    {
        $delivery_area->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Area deleted successfully']);

        return redirect()->back();
    }

    public function areasFetch($location)
    {
        $areas = DeliveryArea::where('delivery_location_id', $location)
            ->orderBy('area_name')
            ->get(['id', 'area_name']);

        return response()->json($areas);
    }

    public function areasShippingCost(DeliveryArea $area)
    {
        return response()->json(['price' => (float) $area->price]);
    }
}
