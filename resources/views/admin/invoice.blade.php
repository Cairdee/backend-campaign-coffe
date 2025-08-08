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
            color: #000; /* Pastikan semua teks hitam */
        }
        .content {
            width: 240px; /* Ukuran lebih cocok untuk struk 80mm */
            margin: 0 auto;
            text-align: center;
        }
        .logo {
            max-width: 100px; /* Ukuran logo */
            margin: 0 auto 10px auto; /* Centered di atas dengan margin bawah */
            padding: 5px 0;
        }
        .header {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 5px;
            color: #000; /* Hitam untuk header */
        }
        .address {
            font-size: 10px;
            margin-bottom: 5px;
            color: #000; /* Hitam untuk alamat */
        }
        .date-time {
            font-size: 10px;
            margin-bottom: 5px;
            color: #000; /* Hitam untuk tanggal */
        }
        .collector {
            font-size: 12px;
            margin-bottom: 5px;
            font-weight: bold;
            color: #000; /* Hitam untuk kolektor */
        }
        .item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
            color: #000; /* Hitam untuk item */
        }
        .total {
            font-weight: bold;
            display: flex;
            justify-content: space-between;
            margin-top: 5px;
            color: #000; /* Hitam untuk total */
        }
        .footer {
            font-size: 10px;
            margin-top: 10px;
            color: #000; /* Hitam untuk footer */
        }
        .notes {
            font-size: 10px;
            margin-top: 5px;
            color: #000; /* Hitam untuk notes */
        }
        hr {
            border: none;
            border-top: 1px solid #000; /* Garis hitam */
            margin: 8px 0;
        }
        /* Pastikan gambar hitam putih */
        img {
            filter: grayscale(100%); /* Ubah ke hitam putih */
            max-width: 100px;
            height: auto;
        }
    </style>
</head>
<body>
    <div class="content">
        <!-- Logo, sekarang benar-benar di tengah atas -->
        <div class="logo">
            <img src="{{ $base64 }}" alt="Campaign Coffee Logo" style="max-width: 100px; height: auto;">
        </div>

        <!-- Header -->
        <div class="header">Campaign Coffee</div>

        <!-- Address (from order) -->
        <div class="address">
            {{ $order->address }}
        </div>

        <!-- Date and Time -->
        <div class="date-time">
            {{ $order->created_at->format('d M Y H:i A') }}
        </div>

        <!-- Collector (User Name) -->
        <div class="collector">
            {{ $order->user->name ?? 'Pelanggan' }}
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
