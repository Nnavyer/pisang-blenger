<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk {{ $transaction->invoice_code }} - Pisang Blenger</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            color: #000;
            background: #f4f4f4;
            margin: 0;
            padding: 16px;
        }
        .receipt {
            width: 300px;
            margin: 0 auto;
            background: #fff;
            padding: 16px;
            border: 1px solid #ddd;
        }
        .center {
            text-align: center;
        }
        .right {
            text-align: right;
        }
        .bold {
            font-weight: bold;
        }
        .store-name {
            font-size: 16px;
            font-weight: bold;
            margin: 0;
        }
        .muted {
            font-size: 11px;
            color: #333;
        }
        .divider {
            border-top: 1px dashed #000;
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
        .total-row td {
            font-size: 14px;
            font-weight: bold;
            padding-top: 6px;
        }
        .actions {
            width: 300px;
            margin: 12px auto 0;
            display: flex;
            gap: 8px;
        }
        .btn {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 6px;
            font-family: sans-serif;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
        }
        .btn-print {
            background: #6236FF;
            color: #fff;
        }
        .btn-back {
            background: #e2e2e2;
            color: #333;
        }
        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .receipt {
                width: 100%;
                max-width: 80mm;
                border: none;
                padding: 0;
                margin: 0;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="receipt">
        <div class="center">
            <p class="store-name">PISANG BLENGER</p>
            <div class="muted">{{ $transaction->outlet_name ?? 'Outlet Utama' }}</div>
        </div>

        <div class="divider"></div>

        <table>
            <tr>
                <td>No. Invoice</td>
                <td class="right bold">{{ $transaction->invoice_code }}</td>
            </tr>
            <tr>
                <td>Tanggal</td>
                <td class="right">{{ $transaction->created_at->format('d/m/Y H:i') }}</td>
            </tr>
            <tr>
                <td>Kasir</td>
                <td class="right">{{ $transaction->cashier_name ?? $transaction->user?->name ?? '-' }}</td>
            </tr>
            <tr>
                <td>Channel</td>
                <td class="right">{{ $transaction->channel->name ?? '-' }}</td>
            </tr>
            <tr>
                <td>Bayar</td>
                <td class="right">{{ $transaction->paymentMethod->name ?? '-' }}</td>
            </tr>
            <tr>
                <td>Status</td>
                <td class="right bold">{{ strtoupper($transaction->status) }}</td>
            </tr>
        </table>

        <div class="divider"></div>

        <table>
            @foreach ($transaction->details as $detail)
                <tr>
                    <td colspan="2" class="bold">{{ $detail->menu->name }}</td>
                </tr>
                <tr>
                    <td class="muted">
                        {{ $detail->qty }} x Rp {{ number_format($detail->unit_price, 0, ',', '.') }}
                    </td>
                    <td class="right">
                        Rp {{ number_format($detail->subtotal, 0, ',', '.') }}
                    </td>
                </tr>
            @endforeach
        </table>

        <div class="divider"></div>

        <table>
            <tr class="total-row">
                <td>TOTAL</td>
                <td class="right">Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}</td>
            </tr>
        </table>

        @if ($transaction->notes)
            <div class="divider"></div>
            <div class="muted">
                <strong>Catatan:</strong> {{ $transaction->notes }}
            </div>
        @endif

        <div class="divider"></div>

        <div class="center muted">
            Terima kasih atas kunjungan Anda!<br>
            Simpan struk ini sebagai bukti pembayaran.
        </div>
    </div>

    <div class="actions no-print">
        <a href="{{ route('transactions.index') }}" class="btn btn-back">Kembali</a>
        <button type="button" onclick="window.print()" class="btn btn-print">Cetak / PDF</button>
    </div>
</body>
</html>