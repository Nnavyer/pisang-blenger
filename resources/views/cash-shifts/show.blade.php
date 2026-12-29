@extends('layouts.app')

@section('title', 'Detail Shift - Pisang Blenger')
@section('page-title', 'Detail Shift Kasir')

@section('header-left')
    <a href="{{ route('cash-shifts.index') }}" class="headerButton text-light">
        <ion-icon name="chevron-back-outline"></ion-icon>
    </a>
@endsection

@section('content')
<div class="section mb-5 pb-4">

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Periksa kembali input:</strong>
            <ul class="mb-0 mt-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- INFORMASI SHIFT -->
    <div class="card mb-3">
        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Informasi Shift</h5>

                @if($cashShift->status === 'open')
                    <span class="badge badge-success">Aktif</span>
                @else
                    <span class="badge badge-secondary">Ditutup</span>
                @endif
            </div>

            <hr>

            <p class="mb-1">
                <strong>Kasir:</strong> {{ $cashShift->cashier_name }}
            </p>

            <p class="mb-1">
                <strong>Outlet:</strong> {{ $cashShift->outlet_name }}
            </p>

            <p class="mb-1">
                <strong>Mulai:</strong>
                {{ $cashShift->opened_at->format('d/m/Y H:i') }}
            </p>

            @if($cashShift->closed_at)
                <p class="mb-0">
                    <strong>Selesai:</strong>
                    {{ $cashShift->closed_at->format('d/m/Y H:i') }}
                </p>
            @endif

        </div>
    </div>

    <!-- RINGKASAN PENJUALAN -->
    <div class="section-heading">
        <h2 class="title">Ringkasan Penjualan</h2>
    </div>

    <div class="card mb-3">
        <div class="card-body">

            <div class="d-flex justify-content-between mb-3">
                <span>Modal Awal</span>
                <strong>
                    Rp {{ number_format($cashShift->opening_cash, 0, ',', '.') }}
                </strong>
            </div>

            <div class="d-flex justify-content-between mb-3">
                <span>Penjualan Tunai</span>
                <strong>
                    Rp {{ number_format($cashSales, 0, ',', '.') }}
                </strong>
            </div>

            <div class="d-flex justify-content-between mb-3">
                <span>Penjualan Non-Tunai</span>
                <strong>
                    Rp {{ number_format($nonCashSales, 0, ',', '.') }}
                </strong>
            </div>

            <div class="d-flex justify-content-between mb-3">
                <span>Jumlah Transaksi Selesai</span>
                <strong>{{ $transactions->count() }} transaksi</strong>
            </div>

            <hr>

            <div class="d-flex justify-content-between">
                <strong>Kas Seharusnya</strong>
                <strong class="text-primary">
                    Rp {{ number_format(
                        $cashShift->status === 'closed'
                            ? $cashShift->expected_cash
                            : $expectedCash,
                        0, ',', '.'
                    ) }}
                </strong>
            </div>

        </div>
    </div>

    <!-- RINCIAN PEMBAYARAN -->
    <div class="section-heading">
        <h2 class="title">Rincian Metode Pembayaran</h2>
    </div>

    <div class="card mb-3">
        <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead>
                    <tr>
                        <th>Metode</th>
                        <th>Transaksi</th>
                        <th>Total</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($paymentSummary as $method => $summary)
                        <tr>
                            <td>{{ $method }}</td>
                            <td>{{ $summary['count'] }}</td>
                            <td>
                                Rp {{ number_format($summary['total'], 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center text-muted">
                                Belum ada transaksi selesai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- DAFTAR TRANSAKSI -->
    <div class="section-heading">
        <h2 class="title">Daftar Transaksi Selesai</h2>
    </div>

    <div class="card mb-3">
        <div class="table-responsive">
            <table class="table table-striped mb-0 small">
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Channel</th>
                        <th>Metode</th>
                        <th>Total</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($transactions as $transaction)
                        <tr>
                            <td>
                                {{ $transaction->invoice_code }}
                                <br>
                                <small class="text-muted">
                                    {{ $transaction->created_at->format('H:i') }}
                                </small>
                            </td>

                            <td>
                                {{ $transaction->channel?->name ?? '-' }}
                            </td>

                            <td>
                                {{ $transaction->paymentMethod?->name ?? '-' }}
                            </td>

                            <td>
                                Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted">
                                Belum ada transaksi selesai pada shift ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- PENUTUPAN SHIFT -->
    @if($cashShift->status === 'open')

        <div class="section-heading">
            <h2 class="title">Tutup Shift Kasir</h2>
        </div>

        <div class="card mb-3">
            <div class="card-body">

                <p class="text-muted small">
                    Hitung seluruh uang tunai fisik yang tersedia di kasir.
                    Masukkan jumlahnya untuk menghitung selisih kas.
                </p>

                <div class="alert alert-info">
                    <strong>Kas yang seharusnya tersedia:</strong>
                    <h4 class="mt-1 mb-0">
                        Rp {{ number_format($expectedCash, 0, ',', '.') }}
                    </h4>
                </div>

                <form method="POST"
                    action="{{ route('cash-shifts.close', $cashShift) }}">

                    @csrf
                    @if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

                    <div class="form-group">
                        <label>Uang Tunai Aktual</label>

                        <input type="number"
                            name="closing_cash"
                            class="form-control"
                            min="0"
                            step="0.01"
                            value="{{ old('closing_cash') }}"
                            placeholder="Masukkan jumlah uang tunai"
                            required>
                    </div>

                    <div class="form-group">
                        <label>Catatan (Opsional)</label>

                        <textarea name="notes"
                            class="form-control"
                            rows="3"
                            placeholder="Contoh: Terdapat selisih uang kas...">{{ old('notes') }}</textarea>
                    </div>

                    <button type="submit"
                        class="btn btn-danger btn-block"
                        onclick="return confirm('Apakah kamu yakin ingin menutup shift ini?')">

                        <ion-icon name="lock-closed-outline"></ion-icon>
                        Tutup Shift
                    </button>

                </form>
            </div>
        </div>

    @else

        <!-- HASIL PENUTUPAN -->
        <div class="section-heading">
            <h2 class="title">Hasil Penutupan Shift</h2>
        </div>

        <div class="card mb-3">
            <div class="card-body">

                <div class="d-flex justify-content-between mb-2">
                    <span>Kas Seharusnya</span>
                    <strong>
                        Rp {{ number_format($cashShift->expected_cash, 0, ',', '.') }}
                    </strong>
                </div>

                <div class="d-flex justify-content-between mb-2">
                    <span>Uang Tunai Aktual</span>
                    <strong>
                        Rp {{ number_format($cashShift->closing_cash, 0, ',', '.') }}
                    </strong>
                </div>

                <hr>

                <div class="d-flex justify-content-between">
                    <strong>Selisih Kas</strong>

                    <strong class="{{ $cashShift->difference < 0 ? 'text-danger' : ($cashShift->difference > 0 ? 'text-success' : 'text-primary') }}">
                        Rp {{ number_format($cashShift->difference, 0, ',', '.') }}
                    </strong>
                </div>

                <div class="mt-2">
                    @if($cashShift->difference < 0)
                        <span class="text-danger">
                            Kas mengalami kekurangan.
                        </span>
                    @elseif($cashShift->difference > 0)
                        <span class="text-success">
                            Kas mengalami kelebihan.
                        </span>
                    @else
                        <span class="text-primary">
                            Kas sesuai dengan perhitungan.
                        </span>
                    @endif
                </div>

                @if($cashShift->notes)
                    <hr>
                    <p class="mb-1"><strong>Catatan:</strong></p>
                    <p class="text-muted mb-0">
                        {{ $cashShift->notes }}
                    </p>
                @endif

            </div>
        </div>

    @endif

    <a href="{{ route('cash-shifts.index') }}"
        class="btn btn-secondary btn-block">
        Kembali ke Daftar Shift
    </a>

</div>
@endsection
