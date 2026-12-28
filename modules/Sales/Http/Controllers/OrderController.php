<?php

namespace Modules\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Sales\Models\Sale;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $search = (string) $request->input('search', '');

        $orders = Sale::query()
            ->with(['order_delivery', 'payment'])
            ->whereHas('order_delivery')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('order_number', 'like', '%'.$search.'%')
                        ->orWhereHas('order_delivery', function ($q) use ($search) {
                            $q->where('full_name', 'like', '%'.$search.'%')
                                ->orWhere('phone_number', 'like', '%'.$search.'%')
                                ->orWhere('email', 'like', '%'.$search.'%');
                        });
                });
            })
            ->latest()
            ->paginate(50)
            ->withQueryString();

        $orders_without_delivery = Sale::with(['order_delivery', 'order_items'])
            ->whereDoesntHave('order_delivery')
            ->orderBy('id', 'desc')
            ->get();

        $count_orders = Sale::count();
        $count_unpaid_orders = Sale::whereDoesntHave('payment', fn ($q) => $q->where('status', 'paid'))->count();
        $count_undelivered_orders = Sale::whereHas('order_delivery', fn ($q) => $q->where('delivery_status', '<>', 'processed'))->count();
        $count_invalid_orders = Sale::whereDoesntHave('order_delivery')->count();

        return Inertia::render('app/orders/Index', [
            'orders' => $orders,
            'orders_without_delivery' => $orders_without_delivery,
            'filters' => ['search' => $search],
            'count_orders' => $count_orders,
            'count_unpaid_orders' => $count_unpaid_orders,
            'count_undelivered_orders' => $count_undelivered_orders,
            'count_invalid_orders' => $count_invalid_orders,
        ]);
    }

    public function edit(Sale $order)
    {
        $order->load('order_delivery', 'order_items.product', 'payment');

        return Inertia::render('app/orders/Edit', [
            'order' => $order,
        ]);
    }

    public function update(Request $request, Sale $order)
    {
        $validated = $request->validate([
            'additional_information' => 'nullable|string|max:255',
            'delivery_status' => 'required|in:pending,processed',
        ]);

        if ($order->order_delivery) {
            $order->order_delivery->update($validated);
        }

        flash_toast('order updated successfully', 'success');

        return redirect()->route('orders.index');
    }

    public function destroy(Sale $order)
    {
        $order->delete();

        flash_toast('order deleted successfully', 'success');

        return redirect()->route('orders.index');
    }

    public function usersOrders(Request $request)
    {
        $user = $request->user();

        $orders = Sale::with(['payment', 'order_delivery', 'order_items'])
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhereHas('order_delivery', function ($q2) use ($user) {
                        $q2->where('email', $user->email);
                    });
            })
            ->latest()
            ->get();

        $count_paid = $orders->filter(fn ($order) => optional($order->payment)->status === 'paid')->count();

        return Inertia::render('account/Orders', [
            'orders' => $orders,
            'count_paid' => $count_paid,
            'count_unpaid' => $orders->count() - $count_paid,
            'count_orders' => $orders->count(),
        ]);
    }
}
