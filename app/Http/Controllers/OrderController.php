<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use Midtrans\Snap;
use Midtrans\Config;
use App\Notifications\OrderStatusUpdated;
use App\Http\Traits\ResponseApi;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    use ResponseApi;

    public function checkout(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return $this->success(['message' => 'Unauthorized'], 401);
        }

        $cartItems = Cart::with('product')->where('user_id', $user->id)->get();

        if ($cartItems->isEmpty()) {
            return $this->success(['message' => 'Cart is empty'], 400);
        }

        $total = 0;
        foreach ($cartItems as $item) {
            $total += $item->product->price * $item->quantity;
        }

        $validated = $request->validate([
            'payment_method' => 'required|string',
            'address' => 'required_if:order_type,delivery|string',
            'order_type' => 'required|in:delivery,pickup',
        ]);

        Config::$serverKey = env('MIDTRANS_SERVER_KEY', 'SB-Mid-server-ccARlZqoUIwNOPum96aVepYX');
        Config::$isProduction = env('MIDTRANS_IS_PRODUCTION', false);
        Config::$isSanitized = true;
        Config::$is3ds = true;

        $midtransOrderId = 'ORDER-' . time() . '-' . $user->id;
        Log::info('Checkout initiated', [
            'user_id' => $user->id,
            'midtrans_order_id' => $midtransOrderId,
            'total' => $total,
            'order_type' => $validated['order_type'],
            'address' => $validated['address'] ?? '-',
        ]);

        // Simpan data checkout ke tabel checkout_sessions
        DB::table('checkout_sessions')->insert([
            'midtrans_order_id' => $midtransOrderId,
            'order_type' => $validated['order_type'],
            'address' => $validated['order_type'] === 'delivery' ? $validated['address'] : '-',
        ]);

        $params = [
            'transaction_details' => [
                'order_id' => $midtransOrderId,
                'gross_amount' => $total,
            ],
            'customer_details' => [
                'first_name' => $user->name,
                'email' => $user->email,
            ],
        ];

        $snapToken = Snap::createTransaction($params);

        return $this->success([
            'message' => 'Silakan lakukan pembayaran',
            'total' => $total,
            'snap_token' => $snapToken->token,
            'midtrans_order_id' => $midtransOrderId,
            'order_type' => $validated['order_type'],
            'address' => $validated['order_type'] === 'delivery' ? $validated['address'] : '-',
        ]);
    }

    public function confirmPayment(Request $request)
    {
        $validated = $request->validate([
            'midtrans_order_id' => 'required|string',
            'status' => 'required|string|in:settlement,capture',
            'order_type' => 'required|in:delivery,pickup',
            'address' => 'required_if:order_type,delivery|string',
        ]);

        Log::info('Confirm Payment Data', $validated);

        $midtransOrderId = $validated['midtrans_order_id'];
        $orderIdParts = explode('-', $midtransOrderId);
        $userId = end($orderIdParts);

        $user = $request->user();
        if (!$user || $user->id != $userId) {
            Log::error('Unauthorized confirm payment', ['user_id' => $userId, 'request_user_id' => $user ? $user->id : null]);
            return $this->success(['message' => 'Unauthorized'], 403);
        }

        $cartItems = Cart::with('product')->where('user_id', $user->id)->get();

        if ($cartItems->isEmpty()) {
            Log::warning('Cart is empty during confirm payment', ['user_id' => $user->id]);
            return $this->success(['message' => 'Cart is empty'], 400);
        }

        $total = 0;
        foreach ($cartItems as $item) {
            $total += $item->product->price * $item->quantity;
        }

        $order = Order::create([
            'user_id' => $user->id,
            'total_price' => $total,
            'status' => Order::STATUS_PAID,
            'payment_method' => $request->payment_method ?? 'midtrans',
            'order_type' => $validated['order_type'],
            'address' => $validated['order_type'] === 'delivery' ? $validated['address'] : '-',
            'midtrans_order_id' => $midtransOrderId,
        ]);

        foreach ($cartItems as $item) {
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $item->product_id,
                'quantity' => $item->quantity,
                'price' => $item->product->price,
                'sugar' => $item->sugar,
                'temperature' => $item->temperature,
            ]);
        }

        foreach ($cartItems as $item) {
            $product = $item->product;
            if ($product) {
                $product->stock = max(0, $product->stock - $item->quantity);
                $product->save();
            }
        }

        Cart::where('user_id', $user->id)->delete();

        Log::info('Order confirmed after payment', [
            'order_id' => $order->id,
            'user_id' => $user->id,
            'midtrans_order_id' => $midtransOrderId,
            'order_type' => $order->order_type,
            'address' => $order->address,
        ]);

        return $this->success(['message' => 'Order confirmed', 'order_id' => $order->id]);
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $orders = Order::with('items.product')
            ->where('user_id', $user->id)
            ->where('status', '!=', Order::STATUS_PENDING)
            ->get();

        $orders = $orders->map(function ($order) {
            return [
                'id' => $order->id,
                'total_price' => $order->total_price,
                'status' => $order->status,
                'order_type' => $order->order_type,
                'payment_method' => $order->payment_method,
                'created_at' => $order->created_at,
                'address' => $order->address ?? '-', // Tambahkan field address
                'items' => $order->items->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'product_id' => $item->product_id,
                        'product_name' => $item->product ? $item->product->name : null,
                        'product_image' => $item->product ? $item->product->image : null,
                        'price' => $item->price,
                        'quantity' => $item->quantity,
                        'sugar' => $item->sugar,
                        'temperature' => $item->temperature,
                    ];
                }),
            ];
        });

        return $this->success($orders);
    }

    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'required|string|in:' . implode(',', [
                Order::STATUS_PAID,
                Order::STATUS_INPROGRESS,
                Order::STATUS_SENDING,
                Order::STATUS_COMPLETED,
                Order::STATUS_CANCELLED,
            ])
        ]);

        $order = Order::findOrFail($id);

        if ($order->user_id !== $request->user()->id) {
            return $this->success(['message' => 'Unauthorized'], 403);
        }

        $order->status = $validated['status'];
        $order->save();

        if ($validated['status'] === 'completed') {
            $this->updateMonthlySales($order->total_price);
        }

        $order->user->notify(new OrderStatusUpdated($order));

        return $this->success(['message' => 'Order status updated', 'order' => $order]);
    }

    public function show(Request $request, $id)
    {
        $user = $request->user();
        $order = Order::with('items.product')->where('user_id', $user->id)->find($id);

        if (!$order) {
            return $this->success(['message' => 'Order not found'], 404);
        }

        return $this->success($this->formatOrder($order));
    }

    // Helper untuk format order
    private function formatOrder($order)
    {
        return [
            'id' => $order->id,
            'customer_name' => $order->user ? $order->user->name : null,
            'total_price' => (float) $order->total_price,
            'status' => $order->status,
            'order_type' => $order->order_type,
            'created_at' => $order->created_at->format('Y-m-d H:i'),
            'payment_method' => $order->payment_method,
            'location' => $order->address ?? '-', // Sesuaikan dengan field yang ada
            'items' => $order->items->map(function ($item) {
                return [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'product_name' => $item->product ? $item->product->name : null,
                    'product_image' => $item->product ? $item->product->image : null,
                    'price' => (float) $item->price,
                    'quantity' => (int) $item->quantity,
                    'sugar' => $item->sugar,
                    'temperature' => $item->temperature,
                ];
            }),
        ];
    }

    // Update total sales bulanan
    private function updateMonthlySales($amount)
    {
        $currentMonth = date('Y-m');
        $sales = \App\Models\MonthlySales::firstOrCreate(
            ['month_year' => $currentMonth],
            ['total_sales' => 0.00]
        );
        $sales->total_sales += $amount;
        $sales->save();
    }
}
