<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Midtrans\Snap;
use Midtrans\Config;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Cart;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use App\Http\Traits\ResponseApi;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    use ResponseApi;

    public function __construct()
    {
        Config::$serverKey = env('MIDTRANS_SERVER_KEY');
        Config::$isProduction = env('MIDTRANS_IS_PRODUCTION', false);
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    public function createPayment(Request $request)
    {
        $validated = $request->validate([
            'order_id' => 'required|exists:orders,id',
        ]);

        $order = Order::with('user')->findOrFail($validated['order_id']);

        if ($order->user_id !== $request->user()->id) {
            return $this->success(['message' => 'Unauthorized'], 403);
        }

        if (!$order->midtrans_order_id) {
            $order->midtrans_order_id = 'ORDER-' . $order->id . '-' . time();
            $order->save();
        }

        $params = [
            'transaction_details' => [
                'order_id' => $order->midtrans_order_id,
                'gross_amount' => $order->total_price,
            ],
            'customer_details' => [
                'first_name' => $order->user->name,
                'email' => $order->user->email,
            ],
        ];

        $snapToken = Snap::getSnapToken($params);

        return $this->success(['snap_token' => $snapToken]);
    }

    public function handleCallback(Request $request)
    {
        $raw = $request->getContent() ?: file_get_contents('php://input');
        $payload = json_decode($raw);

        Log::info('Midtrans callback hit', ['raw' => $raw, 'payload' => $payload]);

        if (!$payload || !isset($payload->order_id)) {
            Log::error('Midtrans callback: payload/order_id not found', ['payload' => $payload, 'raw' => $raw]);
            return $this->success(['message' => 'Invalid payload'], 400);
        }

        $orderIdParts = explode('-', $payload->order_id);
        $userId = end($orderIdParts);

        $user = User::find($userId);
        if (!$user) {
            Log::error('User not found for callback', ['user_id' => $userId]);
            return $this->success(['message' => 'User not found'], 404);
        }

        // Set user context untuk autentikasi
        $request->setUserResolver(function () use ($user) {
            return $user;
        });

        // Ambil data checkout dari tabel checkout_sessions
        $checkoutData = DB::table('checkout_sessions')->where('midtrans_order_id', $payload->order_id)->first();
        if ($checkoutData) {
            $request->merge([
                'midtrans_order_id' => $payload->order_id,
                'status' => $payload->transaction_status,
                'payment_method' => $payload->payment_type ?? 'midtrans',
                'order_type' => $checkoutData->order_type,
                'address' => $checkoutData->address,
            ]);
        } else {
            $request->merge([
                'midtrans_order_id' => $payload->order_id,
                'status' => $payload->transaction_status,
                'payment_method' => $payload->payment_type ?? 'midtrans',
                'order_type' => 'pickup', // Default jika tidak ada data
                'address' => '-', // Default jika tidak ada data
            ]);
            Log::warning('No checkout data found for midtrans_order_id', ['midtrans_order_id' => $payload->order_id]);
        }

        if (in_array($payload->transaction_status, ['capture', 'settlement'])) {
            Log::info('Preparing to confirm payment', ['midtrans_order_id' => $payload->order_id, 'status' => $payload->transaction_status]);

            // Panggil confirmPayment dengan user context
            $orderController = app('App\Http\Controllers\OrderController');
            $response = $orderController->confirmPayment($request);
            Log::info('Confirm payment response', ['response' => $response->getData()]);

            // Hapus data checkout setelah digunakan
            if ($checkoutData) {
                DB::table('checkout_sessions')->where('midtrans_order_id', $payload->order_id)->delete();
            }

            return $response;
        } elseif (in_array($payload->transaction_status, ['deny', 'cancel', 'expire'])) {
            Log::info('Payment failed, no order created', ['order_id' => $payload->order_id]);
            // Hapus data checkout jika gagal
            DB::table('checkout_sessions')->where('midtrans_order_id', $payload->order_id)->delete();
            return $this->success(['message' => 'Payment failed, no order created'], 200);
        } elseif ($payload->transaction_status === 'pending') {
            Log::info('Payment pending, no order created yet', ['order_id' => $payload->order_id]);
            return $this->success(['message' => 'Payment pending'], 200);
        }

        return $this->success(['message' => 'Callback processed']);
    }

    public function cancelOrder(Request $request)
    {
        $validated = $request->validate([
            'order_id' => 'required|exists:orders,id',
        ]);

        $order = Order::with('items.product')->findOrFail($validated['order_id']);

        if ($order->user_id !== $request->user()->id) {
            return $this->success(['message' => 'Unauthorized'], 403);
        }

        foreach ($order->items as $item) {
            $product = $item->product;
            if ($product) {
                $product->stock += $item->quantity;
                $product->save();
            }
        }

        $order->delete();
        OrderItem::where('order_id', $order->id)->delete();

        return $this->success(['message' => 'Order cancelled and removed'], 200);
    }
}
