<!DOCTYPE html>
<html lang="zh-Hant">
<head>
    <meta charset="utf-8">
    <title>收據 {{ $sale->invoice_number }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Courier New', monospace;
            width: 80mm;
            margin: 0 auto;
            padding: 10px;
            font-size: 12px;
            color: #000;
        }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
        .divider { border-top: 1px dashed #000; margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 2px 0; vertical-align: top; }
        .actions { margin: 12px 0; text-align: center; }
        .actions button {
            padding: 8px 16px; margin: 0 4px; border: 1px solid #999; background: #f3f4f6; border-radius: 6px; cursor: pointer;
        }
        @media print {
            .actions { display: none; }
            body { width: auto; }
        }
    </style>
</head>
<body>
    <div class="center bold" style="font-size: 16px;">{{ \App\Models\Setting::get('store_name', config('app.name')) }}</div>
    <div class="center">{{ \App\Models\Setting::get('store_address') }}</div>
    <div class="center">{{ \App\Models\Setting::get('store_phone') }}</div>

    <div class="divider"></div>
    <div>單號：{{ $sale->invoice_number }}</div>
    <div>時間：{{ $sale->created_at->format('Y-m-d H:i:s') }}</div>
    <div>收銀員：{{ $sale->user?->name }}</div>
    <div>會員：{{ $sale->customer?->name ?? '一般消費者' }}</div>
    <div class="divider"></div>

    <table>
        @foreach ($sale->items as $item)
            <tr>
                <td colspan="3">{{ $item->product_name }}</td>
            </tr>
            <tr>
                <td>{{ $item->quantity }} x {{ number_format($item->unit_price, 1) }}</td>
                <td></td>
                <td class="right">{{ number_format($item->subtotal, 0) }}</td>
            </tr>
        @endforeach
    </table>

    <div class="divider"></div>
    <table>
        <tr><td>小計</td><td class="right">NT$ {{ number_format($sale->subtotal, 1) }}</td></tr>
        <tr><td>稅金</td><td class="right">NT$ {{ number_format($sale->tax_amount, 1) }}</td></tr>
        <tr><td>折扣</td><td class="right">- NT$ {{ number_format($sale->discount_amount, 1) }}</td></tr>
        <tr class="bold" style="font-size: 14px;"><td>總計</td><td class="right">NT$ {{ number_format($sale->total, 0) }}</td></tr>
    </table>
    <div class="divider"></div>

    <table>
        @foreach ($sale->payments as $payment)
            <tr>
                <td>{{ match($payment->method) {
                    'cash' => '現金', 'card' => '信用卡', 'ewallet' => '電子錢包',
                    'bank_transfer' => '銀行轉帳', 'store_credit' => '儲值金', default => $payment->method,
                } }}</td>
                <td class="right">NT$ {{ number_format($payment->amount, 1) }}</td>
            </tr>
        @endforeach
        <tr><td>找零</td><td class="right">NT$ {{ number_format($sale->change_amount, 1) }}</td></tr>
    </table>

    <div class="divider"></div>
    <div class="center">{{ \App\Models\Setting::get('receipt_footer', '感謝您的惠顧！') }}</div>

    <div class="actions">
        <button onclick="window.print()">列印</button>
        <button onclick="window.close()">關閉</button>
    </div>

    <script>window.addEventListener('load', () => window.print());</script>
</body>
</html>
