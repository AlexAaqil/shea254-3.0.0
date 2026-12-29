<?php

namespace Modules\Product\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Product\Http\Requests\ProductMeasurementRequest;
use Modules\Product\Models\ProductMeasurement;

class ProductMeasurementController extends Controller
{
    public function index(Request $request)
    {
        $measurements = ProductMeasurement::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('measurement_name', 'like', '%'.$request->input('search').'%');
            })
            ->orderBy('measurement_name')
            ->paginate(50)
            ->withQueryString();

        return Inertia::render('app/product-measurements/Index', [
            'measurements' => $measurements,
            'filters' => $request->only('search'),
            'count_measurements' => ProductMeasurement::count(),
        ]);
    }

    public function create()
    {
        return Inertia::render('app/product-measurements/Create');
    }

    public function store(ProductMeasurementRequest $request)
    {
        ProductMeasurement::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'measurement added successfully']);

        return redirect()->route('product-measurements.index');
    }

    public function edit(ProductMeasurement $product_measurement)
    {
        return Inertia::render('app/product-measurements/Edit', [
            'product_measurement' => $product_measurement,
        ]);
    }

    public function update(ProductMeasurementRequest $request, ProductMeasurement $product_measurement)
    {
        $product_measurement->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'measurement updated successfully']);

        return redirect()->route('product-measurements.index');
    }

    public function destroy(Request $request, ProductMeasurement $product_measurement)
    {
        $product_measurement->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'measurement deleted successfully']);

        return redirect()->back();
    }
}
