@php $payment = $order->paidPayment; @endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk {{ $order->code }} - JOGO Kopi</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f5f0ea; font-family: "Courier New", ui-monospace, monospace; color: #1c1917; font-size: 13px; }
        .receipt { width: 300px; margin: 24px auto; background: #fff; padding: 20px 18px; box-shadow: 0 2px 10px rgba(0,0,0,.08); }
        .center { text-align: center; }
        .row { display: flex; justify-content: space-between; gap: 8px; }
        .muted { color: #57534e; }
        hr { border: 0; border-top: 1px dashed #a8a29e; margin: 10px 0; }
        h1 { font-size: 18px; margin: 0; letter-spacing: 1px; }
        .total { font-weight: bold; font-size: 15px; }
        .note { font-size: 11px; color: #57534e; padding-left: 12px; }
        .actions { width: 300px; margin: 0 auto 24px; display: flex; gap: 8px; font-family: system-ui, sans-serif; }
        .actions a, .actions button { flex: 1; padding: 10px; border-radius: 8px; border: 1px solid #d6d3d1; background: #fff; font-size: 14px; font-weight: 600; text-align: center; text-decoration: none; color: #2b1a14; cursor: pointer; }
        .actions button { background: #2b1a14; color: #fff; border-color: #2b1a14; }
        @media print {
            body { background: #fff; }
            .receipt { margin: 0; box-shadow: none; width: 58mm; padding: 0; }
            .actions { display: none; }
        }
    </style>
</head>
<body>
    <div class="receipt">
        <div class="center">
            <h1>JOGO KOPI</h1>
            <div class="muted">Artisanal Roastery &amp; Cafe</div>
            <div class="muted">Buka 18.00 - 23.00 WIB</div>
        </div>
        <hr>
        <div class="row"><span>No. Pesanan</span><span>{{ $order->code }}</span></div>
        <div class="row"><span>Tanggal</span><span>{{ $payment->paid_at->format('d/m/Y H:i') }}</span></div>
        <div class="row"><span>Pelanggan</span><span>{{ \Illuminate\Support\Str::limit($order->user->name ?? '-', 16) }}</span></div>
        <div class="row"><span>Tipe</span><span>{{ $order->order_type === 'takeaway' ? 'Takeaway' : 'Dine-In Meja ' . ($order->diningTable->number ?? '-') }}</span></div>
        @if ($payment->cashier)
            <div class="row"><span>Kasir</span><span>{{ \Illuminate\Support\Str::limit($payment->cashier->name, 16) }}</span></div>
        @endif
        <hr>
        @foreach ($order->items as $item)
            <div>{{ $item->menu_name }}</div>
            <div class="row muted">
                <span>{{ $item->quantity }} x {{ number_format($item->price, 0, ',', '.') }}</span>
                <span>{{ number_format($item->price * $item->quantity, 0, ',', '.') }}</span>
            </div>
            @if ($item->note)
                <div class="note">* {{ $item->note }}</div>
            @endif
        @endforeach
        <hr>
        <div class="row total"><span>TOTAL</span><span>Rp {{ number_format($order->total_price, 0, ',', '.') }}</span></div>
        <div class="row"><span>Bayar ({{ $payment->channel_label }})</span><span>Rp {{ number_format($payment->cash_received ?? $payment->amount, 0, ',', '.') }}</span></div>
        @if ($payment->method === 'tunai')
            <div class="row"><span>Kembali</span><span>Rp {{ number_format($payment->change, 0, ',', '.') }}</span></div>
        @else
            <div class="row muted"><span>Ref</span><span>{{ $payment->reference }}</span></div>
        @endif
        <hr>
        <div class="center">LUNAS</div>
        <div class="center muted">Terima kasih, selamat menikmati!</div>
    </div>

    <div class="actions">
        <a href="{{ route('kasir.orders.index', ['order' => $order->id]) }}">Kembali</a>
        <button type="button" onclick="window.print()">Cetak Struk</button>
    </div>
</body>
</html>
