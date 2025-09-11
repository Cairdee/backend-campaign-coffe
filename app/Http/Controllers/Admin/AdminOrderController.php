<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Http\Traits\ResponseApi;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AdminOrderController extends Controller
{
    use ResponseApi;

    // Semua Pesanan Delivery
    public function index()
    {
        $orders = Order::with(['user', 'items.product'])
            ->where('order_type', 'delivery')
            ->latest()->get();

        $orders = $orders->map(function ($order) {
            return $this->formatOrder($order);
        });

        return $this->success($orders);
    }

    // Detail Pesanan
    public function show($id)
    {
        $order = Order::with(['user', 'items.product'])->findOrFail($id);
        return $this->success($this->formatOrder($order));
    }

    // Ubah Status Pesanan
    public function updateStatus(Request $request, $id)
    {
        $request->validate(['status' => 'required|string|in:pending,paid,inprogress,completed,cancelled']);
        $order = Order::findOrFail($id);

        // Simpan status lama untuk pengecekan
        $oldStatus = $order->status;

        // Update status
        $order->status = $request->status;
        $order->save();

        // Jika status diubah menjadi completed, update total sales
        if ($request->status === 'completed' && $oldStatus !== 'completed') {
            $this->updateMonthlySales($order->total_price);
        }

        // Jika status diubah menjadi cancelled, kembalikan stok
        if ($request->status === 'cancelled' && $oldStatus !== 'cancelled') {
            $this->restoreProductStock($order);
        }

        return $this->success(['message' => 'Status updated', 'order' => $this->formatOrder($order)]);
    }

    // Fungsi untuk mengembalikan stok produk
    private function restoreProductStock($order)
    {
        foreach ($order->items as $item) {
            $product = $item->product;
            if ($product) {
                $product->stock += $item->quantity;
                $product->save();
            }
        }
    }

    // Soft Delete
    public function destroy($id)
    {
        $order = Order::findOrFail($id);
        $order->delete();

        return $this->success(['message' => 'Order deleted (soft)']);
    }

    // Filter Berdasarkan Status
    public function filterByStatus($status)
    {
        $orders = Order::with(['user', 'items.product'])
            ->where('order_type', 'delivery')
            ->where('status', $status)
            ->get();

        $orders = $orders->map(function ($order) {
            return $this->formatOrder($order);
        });

        return $this->success($orders);
    }

    // Lihat Pesanan Selesai
    public function completedOrders()
    {
        $orders = Order::with(['user', 'items.product'])
            ->where('order_type', 'delivery')
            ->whereIn('status', ['completed', 'delivered'])
            ->get();

        $orders = $orders->map(function ($order) {
            return $this->formatOrder($order);
        });

        return $this->success($orders);
    }

    // Restore Pesanan
    public function restore($id)
    {
        $order = Order::onlyTrashed()->findOrFail($id);
        $order->restore();

        return $this->success(['message' => 'Order restored']);
    }

    // Force Delete
    public function forceDelete($id)
    {
        $order = Order::onlyTrashed()->findOrFail($id);
        $order->forceDelete();

        return $this->success(['message' => 'Order permanently deleted']);
    }

    // Pickup List (belum diproses)
    public function pickupList()
    {
        $orders = Order::with(['user', 'items.product'])
            ->where('order_type', 'pickup')
            ->where('status', 'paid')
            ->latest()->get();

        $orders = $orders->map(function ($order) {
            return $this->formatOrder($order);
        });

        return $this->success($orders);
    }

    // In Progress Pickup
    public function pickupInProgress()
    {
        $orders = Order::with(['user', 'items.product'])
            ->where('order_type', 'pickup')
            ->where('status', 'inprogress')
            ->latest()->get();

        $orders = $orders->map(function ($order) {
            return $this->formatOrder($order);
        });

        return $this->success($orders);
    }

    // Completed Pickup
    public function pickupCompleted()
    {
        $orders = Order::with(['user', 'items.product'])
            ->where('order_type', 'pickup')
            ->whereIn('status', ['completed'])
            ->latest()->get();

        $orders = $orders->map(function ($order) {
            return $this->formatOrder($order);
        });

        return $this->success($orders);
    }

    // Generate Invoice
    public function generateInvoice($id)
    {
        $order = Order::with('user', 'items.product')->findOrFail($id);

        Log::info('Generating invoice for order ID: ' . $id, [
            'order_id' => $order->id,
            'user_name' => $order->user->name ?? 'Pelanggan',
            'total_price' => $order->total_price,
        ]);

        $imagePath = public_path('storage/images/logocampaigncoffe.png');
        if (file_exists($imagePath)) {
            Log::info('Image file found at: ' . $imagePath);
            $type = pathinfo($imagePath, PATHINFO_EXTENSION);
            $data = file_get_contents($imagePath);
            $base64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
        } else {
            Log::warning('Image file not found at: ' . $imagePath);
            $base64 = ''; // Fallback jika gambar tidak ada
        }

        $pdf = Pdf::loadView('admin.invoice', compact('order', 'base64'));

        Log::info('PDF generated successfully for order ID: ' . $id);

        return $pdf->stream('invoice_order_' . $order->id . '.pdf');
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

    public function orderHistory()
    {
        $orders = Order::with(['user', 'items.product'])
            ->whereIn('status', ['completed', 'delivered'])
            ->latest()
            ->get();

        $orders = $orders->map(function ($order) {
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
        });

        return $this->success($orders);
    }
}
