<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Tracking\Ga4Client;
use App\Tracking\TrackingService;
use Illuminate\Http\Request;

class StoreController extends Controller
{
    public function __construct(private TrackingService $tracking) {}

    public function home(Request $request)
    {
        $pageView = $this->tracking->track('PageView', [], [], $request);

        return view('store.home', [
            'products' => Product::all(),
            'events' => [$pageView],
        ]);
    }

    public function product(Request $request, Product $product)
    {
        $viewContent = $this->tracking->track('ViewContent', [
            'currency' => config('tracking.meta.currency'),
            'value' => (float) $product->price,
            'content_ids' => [$product->sku],
            'content_type' => 'product',
            'content_name' => $product->name,
        ], [], $request, [$this->ga4Item($product)]);

        return view('store.product', [
            'product' => $product,
            'events' => [$viewContent],
        ]);
    }

    public function addToCart(Request $request, Product $product)
    {
        $cart = $request->session()->get('cart', []);
        $cart[$product->id] = ($cart[$product->id] ?? 0) + 1;
        $request->session()->put('cart', $cart);

        $event = $this->tracking->track('AddToCart', [
            'currency' => config('tracking.meta.currency'),
            'value' => (float) $product->price,
            'content_ids' => [$product->sku],
            'content_type' => 'product',
            'num_items' => 1,
        ], [], $request, [$this->ga4Item($product)]);

        return redirect()->route('checkout')->with('tracking_events', [$event]);
    }

    public function checkout(Request $request)
    {
        [$items, $total] = $this->cartItems($request);

        $events = $request->session()->pull('tracking_events', []);
        $events[] = $this->tracking->track('InitiateCheckout', [
            'currency' => config('tracking.meta.currency'),
            'value' => $total,
            'content_ids' => array_column($items, 'sku'),
            'content_type' => 'product',
            'num_items' => array_sum(array_column($items, 'quantity')),
        ], [], $request, array_map(fn ($item) => [
            'item_id' => $item['sku'],
            'item_name' => $item['name'],
            'price' => $item['price'],
            'quantity' => $item['quantity'],
        ], $items));

        return view('store.checkout', [
            'items' => $items,
            'total' => $total,
            'events' => $events,
        ]);
    }

    public function purchase(Request $request, Ga4Client $ga4)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'phone' => ['required', 'string', 'min:6'],
        ]);

        [$items, $total] = $this->cartItems($request);
        abort_if($items === [], 422, 'Cart is empty.');

        $order = Order::create([
            'customer_email' => $validated['email'],
            'customer_phone' => $validated['phone'],
            'items' => $items,
            'total' => $total,
        ]);

        $ga4Items = array_map(fn ($item) => [
            'item_id' => $item['sku'],
            'item_name' => $item['name'],
            'price' => $item['price'],
            'quantity' => $item['quantity'],
        ], $items);

        $purchase = $this->tracking->track('Purchase', [
            'currency' => config('tracking.meta.currency'),
            'value' => $total,
            'content_ids' => array_column($items, 'sku'),
            'content_type' => 'product',
            'num_items' => array_sum(array_column($items, 'quantity')),
            'order_id' => $order->id,
        ], [
            'email' => $validated['email'],
            'phone' => $validated['phone'],
        ], $request, $ga4Items);

        $ga4->purchase([
            'order_id' => $order->id,
            'currency' => config('tracking.meta.currency'),
            'value' => $total,
            'items' => $ga4Items,
        ], $request->cookie('_ga', 'demo-client-id'));

        $request->session()->forget('cart');

        return view('store.thank-you', [
            'order' => $order,
            'events' => [$purchase],
        ]);
    }

    private function cartItems(Request $request): array
    {
        $cart = $request->session()->get('cart', []);
        $items = [];
        $total = 0.0;

        foreach (Product::whereIn('id', array_keys($cart))->get() as $product) {
            $quantity = $cart[$product->id];
            $items[] = [
                'sku' => $product->sku,
                'name' => $product->name,
                'price' => (float) $product->price,
                'quantity' => $quantity,
            ];
            $total += $product->price * $quantity;
        }

        return [$items, $total];
    }

    private function ga4Item(Product $product): array
    {
        return [
            'item_id' => $product->sku,
            'item_name' => $product->name,
            'item_category' => $product->category,
            'price' => (float) $product->price,
            'quantity' => 1,
        ];
    }
}
