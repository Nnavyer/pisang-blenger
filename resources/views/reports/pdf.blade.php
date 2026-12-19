<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Penjualan Pisang Blenger</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; color: #333; }
        h2 { margin-bottom: 4px; }
        .subtitle { color: #666; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .text-right { text-align: right; }
        .summary-box { background: #f9f9f9; padding: 10px; border: 1px solid #ddd; margin-bottom: 16px; }
    </style>
</head>
<body>
    <h2>LAPORAN PENJUALAN & HPP - PISANG BLENGER</h2>
    <div class="subtitle">Periode: {{ $startDate }} s/d {{ $endDate }}</div>

    <div class="summary-box">
        <strong>Total Transaksi Selesai:</strong> {{ $transactions->count() }} Order<br>
        <strong>Total Penjualan (Omzet):</strong> Rp {{ number_format($totalOmzet, 0, ',', '.') }}<br>
        <strong>Total Modal Bahan (HPP):</strong> Rp {{ number_format($totalHpp, 0, ',', '.') }}<br>
        <strong>Estimasi Laba Kotor (Profit):</strong> Rp {{ number_format($totalProfit, 0, ',', '.') }}
    </div>

    <h4>Rincian Transaksi</h4>
    <table>
        <thead>
            <tr>
                <th>Invoice</th>
                <th>Waktu</th>
                <th>Channel</th>
                <th>Bayar</th>
                <th class="text-right">Omzet</th>
                <th class="text-right">HPP</th>
                <th class="text-right">Profit</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transactions as $trx)
                <tr>
                    <td>{{ $trx->invoice_code }}</td>
                    <td>{{ $trx->created_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $trx->channel->name }}</td>
                    <td>{{ $trx->paymentMethod->name }}</td>
                    <td class="text-right">Rp {{ number_format($trx->total_amount, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($trx->total_hpp, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($trx->total_amount - $trx->total_hpp, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>