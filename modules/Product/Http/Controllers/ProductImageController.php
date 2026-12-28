<?php

namespace Modules\Product\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Modules\Product\Models\ProductImage;
use Throwable;

class ProductImageController extends Controller
{
    public function delete(Request $request, ProductImage $image)
    {
        DB::beginTransaction();

        try {
            $image_path = $image->image;

            $image->delete();

            $full_path = str_starts_with($image_path, 'products/') ? $image_path : "products/{$image_path}";

            if (Storage::disk('public')->exists($full_path)) {
                Storage::disk('public')->delete($full_path);
            }

            DB::commit();

            Inertia::flash('toast', ['type' => 'success', 'message' => 'product image deleted successfully']);
        } catch (Throwable $e) {
            DB::rollback();

            report($e);

            Inertia::flash('toast', ['type' => 'error', 'message' => 'Failed to delete product image']);
        }

        return redirect()->back();
    }
}
