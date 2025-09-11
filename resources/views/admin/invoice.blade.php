<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Nota Order #{{ $order->id }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            line-height: 1.5;
            font-size: 12px;
            color: #000;
        }
        .content {
            width: 240px;
            margin: 0 auto;
            text-align: center;
        }
        .logo {
            max-width: 100px;
            margin: 0 auto 10px auto;
            padding: 5px 0;
        }
        .header {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 5px;
            color: #000;
        }
        .address {
            font-size: 10px;
            margin-bottom: 5px;
            color: #000;
        }
        .date-time {
            font-size: 10px;
            margin-bottom: 5px;
            color: #000;
        }
        .info {
            font-size: 10px;
            margin-bottom: 5px;
        }
        .item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
            color: #000;
        }
        .total {
            font-weight: bold;
            display: flex;
            justify-content: space-between;
            margin-top: 5px;
            color: #000;
        }
        .footer {
            font-size: 10px;
            margin-top: 10px;
            color: #000;
        }
        .notes {
            font-size: 10px;
            margin-top: 5px;
            color: #000;
        }
        hr {
            border: none;
            border-top: 1px solid #000;
            margin: 8px 0;
        }
        img {
            filter: grayscale(100%);
            max-width: 100px;
            height: auto;
        }
    </style>
</head>
<body>
    <div class="content">
        <!-- Logo -->
        <div class="logo">
            <img src="{{ $base64 }}" alt="Campaign Coffee Logo">
        </div>

        <!-- Header -->
        <div class="header">Campaign Coffee</div>

        <!-- Address -->
        <div class="address">
            {{ $order->address }}
        </div>

        <!-- Date and Time -->
        <div class="date-time">
            {{ $order->created_at->format('d M Y H:i A') }}
        </div>

        <!-- 👉 Kita ganti ini: dari user.name ke "Pelanggan: Ello" -->
        <div class="info">
            Pelanggan: Ello
        </div>

        <!-- Garis di atas daftar produk -->
        <hr>

        <!-- Items List -->
        @foreach ($order->items as $item)
            <div class="item">
                <span>{{ $item->product->name }} x{{ $item->quantity }}</span>
                <span>Rp{{ number_format($item->product->price * $item->quantity, 0, ',', '.') }}</span>
            </div>
        @endforeach

        <!-- Garis bawah daftar produk -->
        <hr>

        <!-- Total -->
        <div class="total">
            <span>Total:</span>
            <span>Rp{{ number_format($order->total_price, 0, ',', '.') }}</span>
        </div>

        <!-- Garis bawah total -->
        <hr>

        <!-- Footer -->
        <div class="footer">
            www.campaigncoffee.com | @campaigncoffee
        </div>

        <!-- Notes -->
        <div class="notes">
            Notes<br>
            Terima kasih telah berkunjung!
        </div>
    </div>
</body>
</html>
