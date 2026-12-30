<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Penjualan Pisang Blenger</title>
    <style>
        body { font-family: sans-serif; font-size: 11px; color: #333; }
        h2 { margin-bottom: 4px; }
        h4 { margin-top: 14px; margin-bottom: 6px; }
        .subtitle { color: #666; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        th, td { border: 1px solid #ccc; padding: 5px 6px; text-align: left; }
        th { background-color: #f2f2f2; }
        .text-right { text-align: right; }
        .summary-box { background: #f9f9f9; padding: 10px; border: 1px solid #ddd; margin-bottom: 16px; }
        .small-text { font-size: 10px; color: #555; }
        .bar-bg { width: 100%; background: #ececec; height: 10px; border-radius: 3px; }
        .bar-fill { background: #6236FF; height: 10px; border-radius: 3px; }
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

    <h4>Traffic Jam Ramai Outlet</h4>
    <table>
        <thead>
            <tr>
                <th style="width: 15%;">Jam</th>
                <th style="width: 45%;">Grafik</th>
                <th class="text-right" style="width: 15%;">Order</th>
                <th class="text-right" style="width: 25%;">Omzet</th>
            </tr>
        </thead>
        <tbody>
            @forelse($peakHours as $row)
                @php
                    $percent = $maxOrderCount > 0 ? round(($row['count'] / $maxOrderCount) * 100) : 0;
                @endphp
                <tr>
                    <td><strong>{{ $row['hour'] }}</strong></td>
                    <td>
                        <div class="bar-bg">
                            <div class="bar-fill" style="width: {{ $percent }}%;"></div>
                        </div>
                    </td>
                    <td class="text-right">{{ $row['count'] }}</td>
                    <td class="text-right">Rp {{ number_format($row['omzet'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" style="text-align: center; color: #777;">Belum ada data pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if(!request()->filled('outlet_id'))
        <h4>Rincian Per Outlet</h4>
        <table>
            <thead>
                <tr>
                    <th>Outlet</th>
                    <th class="text-right">Order</th>
                    <th class="text-right">Omzet</th>
                    <th class="text-right">HPP</th>
                    <th class="text-right">Profit</th>
                </tr>
            </thead>
            <tbody>
                @forelse($byOutlet as $outletName => $stat)
                    <tr>
                        <td><strong>{{ $outletName }}</strong></td>
                        <td class="text-right">{{ $stat['count'] }}</td>
                        <td class="text-right">Rp {{ number_format($stat['omzet'], 0, ',', '.') }}</td>
                        <td class="text-right">Rp {{ number_format($stat['hpp'], 0, ',', '.') }}</td>
                        <td class="text-right">Rp {{ number_format($stat['profit'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; color: #777;">Belum ada data pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endif

    <h4>Rincian Transaksi</h4>
    <table>
        <thead>
            <tr>
                <th>Invoice</th>
                <th>Waktu</th>
                <th>Kasir & Outlet</th>
                <th>Channel</th>
                <th>Bayar</th>
                <th class="text-right">Omzet</th>
                <th class="text-right">HPP</th>
                <th class="text-right">Profit</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $trx)
                <tr>
                    <td>{{ $trx->invoice_code }}</td>
                    <td>{{ $trx->created_at->format('d/m/Y H:i') }}</td>
                    <td>
                        <strong>{{ $trx->cashier_name ?? $trx->user?->name ?? '-' }}</strong><br>
                        <span class="small-text">{{ $trx->outlet_name ?? $trx->user?->outlet?->name ?? $trx->user?->outlet_name ?? '-' }}</span>
                    </td>
                    <td>{{ $trx->channel?->name ?? '-' }}</td>
                    <td>{{ $trx->paymentMethod?->name ?? '-' }}</td>
                    <td class="text-right">Rp {{ number_format($trx->total_amount, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($trx->total_hpp, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($trx->total_amount - $trx->total_hpp, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align: center; color: #777;">Belum ada transaksi pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>