<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use Modules\Sales\Services\CartService;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $cart = app(CartService::class);

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                    'full_name' => $user->full_name,
                    'name' => $user->full_name,
                    'email' => $user->email,
                    'phone_number' => $user->phone_number,
                    'phone' => $user->phone_number,
                    'user_level' => $user->user_level?->value,
                    'role_label' => $user->role_label,
                    'status_label' => $user->status_label,
                    'is_active' => $user->isActive(),
                    'is_admin' => $user->isAdmin(),
                    'is_super_admin' => $user->isSuperAdmin(),
                    'is_cashier' => $user->isCashier(),
                    'email_verified' => $user->email_verified,
                    'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                    'avatar' => $user->image_url,
                    'image_url' => $user->image_url,
                    'created_at' => $user->created_at?->toIso8601String(),
                    'updated_at' => $user->updated_at?->toIso8601String(),
                ] : null,
            ],
            'cart_count' => $cart->count(),
            'cart_quantities' => $cart->getQuantities(),
            'app' => [
                'name' => config('app.name'),
                'slogan' => config('app.slogan'),
                'email' => config('app.email'),
                'phone_number' => config('app.phone_number'),
                'address' => config('app.address'),
                'location' => config('app.location'),
                'whatsapp' => config('app.whatsapp'),
                'instagram' => config('app.instagram'),
                'facebook' => config('app.facebook'),
                'tiktok' => config('app.tiktok'),
            ],
            'meta' => [
                'enabled' => (bool) config('meta-pixel.enabled'),
                'pixel_id' => config('meta-pixel.pixel_id'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
