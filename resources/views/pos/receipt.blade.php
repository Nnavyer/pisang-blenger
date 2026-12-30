@php
    $paymentLabel = match($transaction->payment_type) {
        'qris' => 'QRIS',
        'gopay' => 'GoPay',
        'shopeepay' => 'ShopeePay',
        'bank_transfer' => 'Transfer Bank (VA)',
        'echannel' => 'Mandiri Bill',
        'cstore' => 'Gerai Retail (Indomaret/Alfamart)',
        'credit_card' => 'Kartu Kredit',
        default => $transaction->payment_type
            ? ucwords(str_replace('_', ' ', $transaction->payment_type))
            : ($transaction->paymentMethod->name ?? '-'),
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk {{ $transaction->invoice_code }} - Pisang Blenger</title>
    <style>
        body {
            font-family: 'Courier New', Courier, monospace;
            background: #f4f5f7;
            margin: 0;
            padding: 20px;
            color: #111;
        }
        .receipt-box {
            max-width: 300px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #e5e7eb;
            padding: 18px 16px;
            font-size: 12px;
            line-height: 1.45;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .fw-bold { font-weight: bold; }
        .dashed {
            border-top: 1px dashed #666;
            margin: 10px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        td {
            padding: 2px 0;
            vertical-align: top;
        }
        .title {
            font-size: 15px;
            font-weight: bold;
            letter-spacing: 1px;
        }
        .total-row td {
            font-size: 14px;
            font-weight: bold;
            padding-top: 4px;
        }
        .actions {
            max-width: 300px;
            margin: 14px auto 0;
            display: flex;
            gap: 8px;
        }
        .btn {
            flex: 1;
            text-align: center;
            padding: 10px 12px;
            border-radius: 6px;
            font-family: sans-serif;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }
        .btn-back {
            background: #e5e7eb;
            color: #111;
        }
        .btn-print {
            background: #6236FF;
            color: #fff;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .receipt-box { border: none; max-width: 100%; }
            .actions { display: none; }
        }
    </style>
</head>
<body>
    <div class="receipt-box">
        <div class="text-center">
            <div class="title">PISANG BLENGER</div>
            <div>{{ $transaction->outlet_name }}</div>
        </div>

        <div class="dashed"></div>

        <table>
            <tr>
                <td>No. Invoice</td>
                <td class="text-right fw-bold">{{ $transaction->invoice_code }}</td>
            </tr>
            <tr>
                <td>Tanggal</td>
                <td class="text-right">{{ $transaction->created_at->format('d/m/Y H:i') }}</td>
            </tr>
            <tr>
                <td>Kasir</td>
                <td class="text-right">{{ $transaction->cashier_name ?? $transaction->user?->name ?? '-' }}</td>
            </tr>
            <tr>
                <td>Channel</td>
                <td class="text-right">{{ $transaction->channel->name ?? '-' }}</td>
            </tr>
            <tr>
                <td>Bayar</td>
                <td class="text-right">{{ $paymentLabel }}</td>
            </tr>
            <tr>
                <td>Status</td>
                <td class="text-right fw-bold">{{ strtoupper($transaction->status) }}</td>
            </tr>
        </table>

        <div class="dashed"></div>

        <table>
            @foreach($transaction->details as $detail)
                <tr>
                    <td colspan="2">{{ $detail->menu->name ?? 'Menu' }}</td>
                </tr>
                <tr>
                    <td>{{ $detail->qty }} x Rp {{ number_format($detail->unit_price, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </table>

        <div class="dashed"></div>

        <table>
            <tr class="total-row">
                <td>TOTAL</td>
                <td class="text-right">Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}</td>
            </tr>
        </table>

        <div class="dashed"></div>

        <div class="text-center">
            Terima kasih atas kunjungan Anda!<br>
            Simpan struk ini sebagai bukti pembayaran.
        </div>
    </div>

    <div class="actions">
        <a href="{{ route('transactions.index') }}" class="btn btn-back">Kembali</a>
        <button type="button" onclick="window.print()" class="btn btn-print">Cetak / PDF</button>
    </div>
</body>
</html>