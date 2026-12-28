<?php

namespace Modules\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Modules\Delivery\Models\DeliveryArea;
use Modules\Delivery\Models\DeliveryLocation;
use Modules\Payment\Http\Controllers\DarajaSTKPushController;
use Modules\Payment\Http\Controllers\KCBMpesaExpressController;
use Modules\Payment\Http\Controllers\PayPalController;
use Modules\Payment\Http\Controllers\PaystackController;
use Modules\Payment\Services\MetaConversionsApiService;
use Modules\Product\Models\Product;
use Modules\Sales\Http\Requests\CheckoutRequest;
use Modules\Sales\Models\OrderDelivery;
use Modules\Sales\Models\OrderItem;
use Modules\Sales\Models\Sale;
use Modules\Sales\Services\CartService;
use Throwable;

class SaleController extends Controller
{
    protected MetaConversionsApiService $capi;

    public function __construct(MetaConversionsApiService $capi)
    {
        $this->capi = $capi;
    }

    public function checkout(CartService $cart)
    {
        if ($cart->count() === 0) {
            flash_toast('Your cart is empty. Please add items to your cart before proceeding to checkout.', 'error');

            return redirect()->route('shop-page');
        }

        $cart_count = $cart->count();
        $cart_subtotal = $cart->getSubtotal();

        $user = Auth::check() ? Auth::user() : null;

        $locations = DeliveryLocation::orderBy('location_name')->get();
        $areas = DeliveryArea::orderBy('area_name')->get();

        $cart_items = $cart->getItems();
        $product_ids = [];

        foreach ($cart_items as $item) {
            $product_ids[] = (string) $item->product->id;
        }

        $eventId = 'initiate_checkout_'.md5(json_encode($product_ids).time());

        $userData = [];
        $userData['client_ip_address'] = request()->ip();
        $userData['client_user_agent'] = request()->header('User-Agent');

        if (request()->has('fbclid')) {
            $userData['fbclid'] = request()->input('fbclid');
        }

        if (isset($_COOKIE['_fbp'])) {
            $userData['fbp'] = $_COOKIE['_fbp'];
        }

        if (Auth::check()) {
            if ($user->email) {
                $userData['em'] = hash('sha256', strtolower($user->email));
            }
            if ($user->phone_number) {
                $userData['ph'] = hash('sha256', $this->capi->normalizePhoneNumber($user->phone_number));
            }
            if ($user->first_name) {
                $userData['fn'] = hash('sha256', strtolower($user->first_name));
            }
            if ($user->last_name) {
                $userData['ln'] = hash('sha256', strtolower($user->last_name));
            }
        }

        try {
            $this->capi->trackInitiateCheckout($cart_items, $cart_subtotal, $userData, $eventId);
            Log::info('CAPI intiate checkout sent for checkout page.');
        } catch (Exception $e) {
            Log::error('CAPI initiate checkout failed: '.$e->getMessage());
        }

        session()->put('meta_initiate_checkout', [
            'value' => $cart_subtotal,
            'currency' => 'KES',
            'content_ids' => $product_ids,
            'num_items' => $cart_count,
            'event_id' => $eventId,
        ]);

        $stored = session('checkout_form_data', []);

        return Inertia::render('storefront/checkout/Index', [
            'cart_count' => $cart_count,
            'cart_subtotal' => $cart_subtotal,
            'locations' => $locations,
            'areas' => $areas,
            'defaults' => [
                'full_name' => $stored['full_name'] ?? $user?->full_name ?? '',
                'email' => $stored['email'] ?? $user?->email ?? '',
                'phone_number' => $stored['phone_number'] ?? $user?->phone_number ?? '',
                'delivery_method' => $stored['delivery_method'] ?? 'shop',
                'location' => $stored['location'] ?? session('checkout_selected_location') ?? '',
                'area' => $stored['area'] ?? session('checkout_selected_area') ?? '',
                'address' => $stored['address'] ?? '',
                'additional_information' => $stored['additional_information'] ?? '',
                'payment_method' => $stored['payment_method'] ?? 'mpesa',
            ],
            'meta' => [
                'initiate_checkout' => session('meta_initiate_checkout'),
            ],
        ]);
    }

    public function store(CheckoutRequest $request, CartService $cart)
    {
        $validated_data = $request->validated();

        session()->put('checkout_form_data', $validated_data);

        if ($validated_data['delivery_method'] === 'delivery') {
            session()->put('checkout_selected_location', $validated_data['location']);
            session()->put('checkout_selected_area', $validated_data['area']);
        }

        $cart_items = $cart->getItems();

        $delivery_method = $validated_data['delivery_method'];
        $shipping_cost = 0.0;

        if ($delivery_method === 'delivery') {
            $location = DeliveryLocation::findOrFail($validated_data['location']);
            $area = DeliveryArea::findOrFail($validated_data['area']);

            $address = $validated_data['address'];
            $location_name = $location->location_name;
            $area_name = $area->area_name;
            $shipping_cost = (float) $area->price;
        } else {
            $address = 'Shop';
            $location_name = 'Shop';
            $area_name = 'Shop';
        }

        $total_amount = $cart->getTotal($shipping_cost);
        $order_number = 'ord_'.Str::upper(Str::random(6)).'_'.now()->format('dmy');
        $user_id = Auth::check() ? Auth::user()->id : null;

        $payment_method = $validated_data['payment_method'];

        return match ($payment_method) {
            'mpesa' => $this->processMpesaPayment($validated_data, $cart_items, $total_amount, $order_number, $user_id, $shipping_cost, $address, $location_name, $area_name),
            'paystack' => $this->processPayStackPayment($validated_data, $cart_items, $total_amount, $order_number, $user_id, $shipping_cost, $address, $location_name, $area_name),
            'paypal' => $this->processPayPalPayment($validated_data, $cart_items, $total_amount, $order_number, $user_id, $shipping_cost, $address, $location_name, $area_name),
            'kcb_mpesa' => $this->processKcbMpesaPayment($validated_data, $cart_items, $total_amount, $order_number, $user_id, $shipping_cost, $address, $location_name, $area_name),
            default => $this->processMpesaPayment($validated_data, $cart_items, $total_amount, $order_number, $user_id, $shipping_cost, $address, $location_name, $area_name),
        };
    }

    private function validateStock($cart_items): ?string
    {
        foreach ($cart_items as $item) {
            $product = Product::find($item->product->id);

            if (! $product || $product->stock_count < $item->quantity) {
                $available = $product ? $product->stock_count : 0;

                return "Sorry, '{$item->product->title}' only has {$available} left in stock. Please update your cart.";
            }
        }

        return null;
    }

    private function processMpesaPayment($validated_data, $cart_items, $total_amount, $order_number, $user_id, $shipping_cost, $address, $location_name, $area_name)
    {
        if ($error = $this->validateStock($cart_items)) {
            flash_toast($error, 'error');

            return redirect()->route('cart-page');
        }

        $order = $this->createOrder(
            $validated_data,
            $cart_items,
            $total_amount,
            $order_number,
            $user_id,
            $shipping_cost,
            $address,
            $location_name,
            $area_name,
            'mpesa'
        );

        $daraja = app(DarajaSTKPushController::class);
        $response = $daraja->initiatePayment(
            $validated_data['phone_number'],
            $total_amount,
            $order_number
        );

        if (isset($response->response->ResponseCode) && $response->response->ResponseCode === '0') {
            $order->payment()->create([
                'payment_gateway' => 'mpesa',
                'merchant_request_id' => $response->response->MerchantRequestID ?? '',
                'checkout_request_id' => $response->response->CheckoutRequestID ?? '',
                'transaction_reference' => $order_number,
                'response_code' => $response->response->ResponseCode ?? '',
                'response_description' => $response->response->ResponseDescription ?? '',
                'customer_message' => $response->response->CustomerMessage ?? '',
                'status' => 'pending',
                'order_id' => $order->id,
            ]);

            $order->update(['status' => 'payment_pending']);

            Session::put(['order_number' => $order->order_number, 'order_id' => $order->id]);

            Session::forget(['cart', 'cart_count']);

            flash_toast("{$response->response->CustomerMessage}. Please complete the payment on your phone for {$order->order_number}.", 'success');

            return redirect()->route('checkout.waiting');
        }

        $order->update(['status' => 'payment_pending']);

        flash_toast("{$response->response->CustomerMessage}. Payment initiation failed. Please try again.", 'error');

        Session::put(['order_number' => $order->order_number, 'order_id' => $order->id]);

        return redirect()->route('checkout.waiting');
    }

    private function processKcbMpesaPayment($validated_data, $cart_items, $total_amount, $order_number, $user_id, $shipping_cost, $address, $location_name, $area_name)
    {
        try {
            $kcb_mpesa_express = app(KCBMpesaExpressController::class);
            $response = $kcb_mpesa_express->initiatePayment($validated_data['phone_number'], $total_amount, $order_number);
        } catch (Throwable $e) {
            report($e);
            flash_toast('Payment initialization failed. Please try again', 'error');

            return redirect()->route('checkout-page');
        }

        if (isset($response->response->ResponseCode) && $response->response->ResponseCode === '0') {
            $order = $this->createOrder(
                $validated_data,
                $cart_items,
                $total_amount,
                $order_number,
                $user_id,
                $shipping_cost,
                $address,
                $location_name,
                $area_name,
                'kcb_mpesa',
            );

            $this->createPaymentRecord($order, $response, 'kcb_mpesa', $order_number);

            Session::put(['order_number' => $order->order_number, 'order_id' => $order->id]);
            Session::forget(['cart', 'cart_count']);

            flash_toast("Please complete the payment on your phone for {$order->order_number}.", 'success');

            return redirect()->route('checkout.success');
        }

        flash_toast("{$response->response->CustomerMessage}. Payment initiation failed. Please try again.", 'error');

        return redirect()->route('checkout-page');
    }

    private function processPayStackPayment($validated_data, $cart_items, $total_amount, $order_number, $user_id, $shipping_cost, $address, $location_name, $area_name)
    {
        if ($error = $this->validateStock($cart_items)) {
            flash_toast($error, 'error');

            return redirect()->route('cart-page');
        }

        $order = $this->createOrder(
            $validated_data,
            $cart_items,
            $total_amount,
            $order_number,
            $user_id,
            $shipping_cost,
            $address,
            $location_name,
            $area_name,
            'paystack'
        );

        session()->put('pending_paystack_order_id', $order->id);

        $paystackController = app(PaystackController::class);

        return $paystackController->initializeTransaction($order, $validated_data['email'], $total_amount);
    }

    private function processPayPalPayment($validated_data, $cart_items, $total_amount, $order_number, $user_id, $shipping_cost, $address, $location_name, $area_name)
    {
        if ($error = $this->validateStock($cart_items)) {
            flash_toast($error, 'error');

            return redirect()->route('cart-page');
        }

        $order = $this->createOrder(
            $validated_data,
            $cart_items,
            $total_amount,
            $order_number,
            $user_id,
            $shipping_cost,
            $address,
            $location_name,
            $area_name,
            'paypal'
        );

        $paypalController = app(PayPalController::class);

        return $paypalController->initializePayment($order, $total_amount);
    }

    public function waiting()
    {
        $order_number = session('order_number');
        $order = Sale::with(['payment', 'order_delivery', 'order_items'])
            ->where('order_number', $order_number)
            ->first();

        if (! $order) {
            flash_toast('No pending order found.', 'error');

            return redirect()->route('shop-page');
        }

        return Inertia::render('storefront/checkout/Waiting', [
            'order_number' => $order_number,
            'order' => $order,
        ]);
    }

    public function status($orderNumber)
    {
        $order = Sale::with('payment')
            ->where('order_number', $orderNumber)
            ->first();

        if (! $order) {
            return response()->json(['status' => 'not_found'], 404);
        }

        return response()->json([
            'order_status' => $order->status,
            'payment_status' => optional($order->payment)->status,
            'message' => optional($order->payment)->customer_message,
        ]);
    }

    private function createOrder($validated_data, $cart_items, $total_amount, $order_number, $user_id, $shipping_cost, $address, $location_name, $area_name, $payment_method)
    {
        $order = Sale::create([
            'order_number' => $order_number,
            'order_type' => 1,
            'discount_code' => null,
            'discount' => 0,
            'total_amount' => $total_amount,
            'payment_method' => $payment_method,
            'status' => 'payment_pending',
            'user_id' => $user_id,
        ]);

        OrderDelivery::create([
            'order_id' => $order->id,
            'full_name' => $validated_data['full_name'],
            'email' => $validated_data['email'],
            'phone_number' => $validated_data['phone_number'],
            'address' => $address,
            'additional_information' => $validated_data['additional_information'] ?? null,
            'location' => $location_name,
            'area' => $area_name,
            'shipping_cost' => $shipping_cost,
        ]);

        foreach ($cart_items as $item) {
            OrderItem::create([
                'product_id' => $item->product->id,
                'title' => $item->product->title,
                'quantity' => $item->quantity,
                'buying_price' => $item->product->buying_price,
                'selling_price' => $item->unit_price,
                'order_id' => $order->id,
            ]);
        }

        return $order;
    }

    private function createPaymentRecord($order, $response, $gateway, $order_number)
    {
        $order->payment()->create([
            'payment_gateway' => $gateway,
            'merchant_request_id' => $response->response->MerchantRequestID ?? '',
            'checkout_request_id' => $response->response->CheckoutRequestID ?? '',
            'transaction_reference' => $order_number,
            'response_code' => $response->response->ResponseCode ?? '',
            'response_description' => $response->response->ResponseDescription ?? '',
            'customer_message' => $response->response->CustomerMessage ?? '',
            'status' => $response->response->ResponseCode === '0' ? 'pending' : 'failed',
            'order_id' => $order->id,
        ]);
    }

    public function success()
    {
        $order_number = session('order_number');
        $order = Sale::with(['payment', 'order_delivery', 'order_items'])
            ->where('order_number', $order_number)
            ->first();

        if (! $order) {
            flash_toast('You currently have no successful order', 'error');

            return redirect()->route('shop-page');
        }

        if (optional($order->payment)->status === 'paid') {
            Session::forget(['cart', 'cart_count']);
        }

        $product_ids = $order->order_items->pluck('product_id')->map(function ($id) {
            return (string) $id;
        })->toArray();

        $eventId = 'purchase_'.$order->id.'_'.time();

        $userData = [];

        if ($order->order_delivery) {
            $delivery = $order->order_delivery;

            if ($delivery->email) {
                $userData['em'] = hash('sha256', strtolower($delivery->email));
            }

            if ($delivery->phone_number) {
                $userData['ph'] = hash('sha256', $this->capi->normalizePhoneNumber($delivery->phone_number));
            }

            if ($delivery->full_name) {
                $nameParts = explode(' ', $delivery->full_name, 2);
                $firstName = $nameParts[0];
                $lastName = $nameParts[1] ?? '';

                if ($firstName) {
                    $userData['fn'] = hash('sha256', strtolower($firstName));
                }
                if ($lastName) {
                    $userData['ln'] = hash('sha256', strtolower($lastName));
                }
            }

            if ($delivery->location && $delivery->location !== 'Shop') {
                $userData['ct'] = hash('sha256', strtolower($delivery->location));
            }
            if ($delivery->area && $delivery->area !== 'Shop') {
                $userData['zp'] = hash('sha256', strtolower($delivery->area));
            }
        }

        $userData['client_ip_address'] = request()->ip();
        $userData['client_user_agent'] = request()->header('User-Agent');

        if (request()->has('fbclid')) {
            $userData['fbclid'] = request()->input('fbclid');
        }

        if (isset($_COOKIE['_fbp'])) {
            $userData['fbp'] = $_COOKIE['_fbp'];
        }

        try {
            $this->capi->trackPurchase($order, $product_ids, $userData, $eventId);
            Log::info('CAPI purchase sent for order '.$order->order_number);
        } catch (Exception $e) {
            Log::error('CAPI purchase failed: '.$e->getMessage());
        }

        session()->put('meta_purchase', [
            'value' => $order->total_amount,
            'currency' => 'KES',
            'content_ids' => $product_ids,
            'content_type' => 'product',
            'num_items' => $order->order_items->count(),
            'event_id' => $eventId,
        ]);

        session()->forget('order_number');

        return Inertia::render('storefront/checkout/Success', [
            'order_number' => $order_number,
            'order' => $order,
            'payment_method' => $order->payment_method,
        ]);
    }

    public function requestSTKPush(Request $request, $order)
    {
        $orderModel = Sale::where('order_number', $order)
            ->orWhere('id', $order)
            ->firstOrFail();

        $isStaff = $request->user() && ($request->user()->isAdmin() || $request->user()->isCashier());

        if (! $isStaff && session('order_number') !== $orderModel->order_number) {
            abort(403, 'You cannot retry payment for this order.');
        }

        $payment = $orderModel->payment;

        if ($payment && ! in_array($payment->status, ['pending', 'failed'], true)) {
            flash_toast('Cannot initiate payment at this time.', 'error');

            return redirect()->back();
        }

        $amount = (float) $orderModel->total_amount;
        $phone_number = $orderModel->order_delivery->phone_number;

        $daraja = app(DarajaSTKPushController::class);
        $response = $daraja->initiatePayment($phone_number, $amount, $orderModel->order_number);

        if (isset($response->response->ResponseCode) && $response->response->ResponseCode === '0') {
            if ($payment) {
                $payment->update([
                    'merchant_request_id' => $response->response->MerchantRequestID ?? $payment->merchant_request_id,
                    'checkout_request_id' => $response->response->CheckoutRequestID ?? $payment->checkout_request_id,
                    'response_code' => $response->response->ResponseCode ?? '',
                    'response_description' => $response->response->ResponseDescription ?? '',
                    'customer_message' => $response->response->CustomerMessage ?? '',
                    'status' => 'pending',
                ]);
            } else {
                $orderModel->payment()->create([
                    'payment_gateway' => 'mpesa',
                    'merchant_request_id' => $response->response->MerchantRequestID ?? '',
                    'checkout_request_id' => $response->response->CheckoutRequestID ?? '',
                    'transaction_reference' => $orderModel->order_number,
                    'response_code' => $response->response->ResponseCode ?? '',
                    'response_description' => $response->response->ResponseDescription ?? '',
                    'customer_message' => $response->response->CustomerMessage ?? '',
                    'status' => 'pending',
                    'order_id' => $orderModel->id,
                ]);
            }

            $orderModel->update(['status' => 'payment_pending']);

            Session::put(['order_number' => $orderModel->order_number, 'order_id' => $orderModel->id]);

            flash_toast($response->response->CustomerMessage, 'success');

            if ($isStaff && ! $request->routeIs('checkout.retry-stk')) {
                return redirect()->back();
            }

            return redirect()->route('checkout.waiting');
        }

        flash_toast($response->response->CustomerMessage, 'error');

        return redirect()->back();
    }
}
