@extends('layouts.app')

@section('title', 'Laporan Keuangan - Pisang Blenger')
@section('page-title', 'Laporan & Export')

@section('header-left')
    <a href="{{ route('dashboard') }}" class="headerButton text-light">
        <ion-icon name="chevron-back-outline"></ion-icon>
    </a>
@endsection

@section('content')
<div class="section mb-5 pb-4">

    <!-- Filter Periode -->
    <form method="GET" action="{{ route('reports.index') }}" class="card mb-2">
        <div class="card-body">
            <div class="row g-2">
                <div class="col-6">
                    <label class="small text-muted">Dari Tanggal</label>
                    <input type="date" name="start_date" class="form-control" value="{{ $startDate }}">
                </div>
                <div class="col-6">
                    <label class="small text-muted">Sampai Tanggal</label>
                    <input type="date" name="end_date" class="form-control" value="{{ $endDate }}">
                </div>
                <div class="col-6">
                    <select name="outlet_id" class="form-control custom-select">
                        <option value="">Semua Outlet</option>
                        @foreach($outlets as $outlet)
                            <option value="{{ $outlet->id }}" {{ request('outlet_id') == $outlet->id ? 'selected' : '' }}>
                                {{ $outlet->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6">
                    <select name="channel_id" class="form-control custom-select">
                        <option value="">Semua Channel Penjualan</option>
                        @foreach($channels as $ch)
                            <option value="{{ $ch->id }}" {{ request('channel_id') == $ch->id ? 'selected' : '' }}>
                                {{ $ch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <input type="text"
                           name="cashier"
                           class="form-control"
                           placeholder="Cari nama pegawai / kasir..."
                           value="{{ $cashier ?? request('cashier') }}">
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary btn-sm btn-block">Tampilkan Laporan</button>
                </div>
            </div>
        </div>
    </form>

    <!-- Tombol Export PDF & CSV -->
    <div class="row g-2 mb-3">
        <div class="col-6">
            <a href="{{ route('reports.export.pdf', request()->query()) }}" class="btn btn-danger btn-block">
                <ion-icon name="document-outline"></ion-icon> Export PDF
            </a>
        </div>
        <div class="col-6">
            <a href="{{ route('reports.export.csv', request()->query()) }}" class="btn btn-success btn-block">
                <ion-icon name="grid-outline"></ion-icon> Export CSV
            </a>
        </div>
    </div>

    <!-- Ringkasan Omzet, HPP, Profit -->
    <div class="card mb-3">
        <div class="card-body">
            <h5 class="card-title">Ringkasan Periode ({{ $transactions->count() }} Order Selesai)</h5>
            <div class="d-flex justify-content-between border-bottom py-2">
                <span>Total Penjualan (Omzet)</span>
                <strong class="text-primary">Rp {{ number_format($totalOmzet, 0, ',', '.') }}</strong>
            </div>
            <div class="d-flex justify-content-between border-bottom py-2">
                <span>Total Modal (HPP)</span>
                <strong class="text-danger">Rp {{ number_format($totalHpp, 0, ',', '.') }}</strong>
            </div>
            <div class="d-flex justify-content-between pt-2">
                <span class="fw-bold">Estimasi Laba Kotor (Profit)</span>
                <strong class="text-success h5 mb-0">Rp {{ number_format($totalProfit, 0, ',', '.') }}</strong>
            </div>
        </div>
    </div>

    <!-- Traffic Jam Ramai Outlet (Tabel) -->
    <div class="section-heading">
        <h2 class="title mb-0">Traffic Jam Ramai Outlet</h2>
    </div>
    <div class="card mb-3">
        <div class="table-responsive">
            <table class="table table-striped mb-0 small align-middle">
                <thead>
                    <tr>
                        <th style="width: 24%;">Jam</th>
                        <th style="width: 31%;">Grafik</th>
                        <th class="text-center" style="width: 15%;">Order</th>
                        <th class="text-end" style="width: 30%;">Omzet</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($peakHours as $row)
                        @php
                            $percent = $maxOrderCount > 0 ? round(($row['count'] / $maxOrderCount) * 100) : 0;
                            $isPeak = $row['count'] === $maxOrderCount && $maxOrderCount > 0;
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $row['hour'] }}</strong>
                                @if($isPeak)
                                    <span class="badge bg-warning text-dark ms-1">Ramai</span>
                                @endif
                            </td>
                            <td>
                                <div class="progress" style="height: 8px; background-color: #ececec;">
                                    <div class="progress-bar {{ $isPeak ? 'bg-warning' : 'bg-primary' }}"
                                         role="progressbar"
                                         style="width: {{ $percent }}%;"
                                         aria-valuenow="{{ $percent }}"
                                         aria-valuemin="0"
                                         aria-valuemax="100"></div>
                                </div>
                            </td>
                            <td class="text-center fw-bold">{{ $row['count'] }}</td>
                            <td class="text-end">Rp {{ number_format($row['omzet'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-3">Belum ada data transaksi pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if(!request()->filled('outlet_id'))
        <!-- Rekap Per Outlet -->
        <div class="section-heading">
            <h2 class="title">Rincian Per Outlet</h2>
        </div>
        <div class="card mb-3">
            <div class="table-responsive">
                <table class="table table-striped mb-0 small">
                    <thead>
                        <tr>
                            <th>Outlet</th>
                            <th>Order</th>
                            <th>Omzet</th>
                            <th>Profit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($byOutlet as $outletName => $stat)
                            <tr>
                                <td><strong>{{ $outletName }}</strong></td>
                                <td>{{ $stat['count'] }}</td>
                                <td>Rp {{ number_format($stat['omzet'], 0, ',', '.') }}</td>
                                <td class="text-success">Rp {{ number_format($stat['profit'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted">Belum ada data pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if(!request()->filled('channel_id'))
        <!-- Rekap Per Channel -->
        <div class="section-heading">
            <h2 class="title">Rincian Per Channel</h2>
        </div>
        <div class="card mb-3">
            <div class="table-responsive">
                <table class="table table-striped mb-0 small">
                    <thead>
                        <tr>
                            <th>Channel</th>
                            <th>Order</th>
                            <th>Omzet</th>
                            <th>Profit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($byChannel as $channelName => $stat)
                            <tr>
                                <td><strong>{{ $channelName }}</strong></td>
                                <td>{{ $stat['count'] }}</td>
                                <td>Rp {{ number_format($stat['omzet'], 0, ',', '.') }}</td>
                                <td class="text-success">Rp {{ number_format($stat['profit'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted">Belum ada data pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Rincian Transaksi (dengan Nama Kasir & Outlet) -->
    <div class="section-heading">
        <h2 class="title">Rincian Transaksi</h2>
    </div>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-striped mb-0 small">
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Kasir & Outlet</th>
                        <th>Channel</th>
                        <th class="text-end">Omzet</th>
                        <th class="text-end">Profit</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $trx)
                        <tr>
                            <td>
                                <strong>{{ $trx->invoice_code }}</strong><br>
                                <small class="text-muted">{{ $trx->created_at->format('d/m/Y H:i') }}</small>
                            </td>
                            <td>
                                <strong>{{ $trx->cashier_name ?? $trx->user?->name ?? '-' }}</strong><br>
                                <small class="text-muted">{{ $trx->outlet_name ?? $trx->user?->outlet?->name ?? $trx->user?->outlet_name ?? '-' }}</small>
                            </td>
                            <td>{{ $trx->channel?->name ?? '-' }}</td>
                            <td class="text-end">Rp {{ number_format($trx->total_amount, 0, ',', '.') }}</td>
                            <td class="text-end text-success">Rp {{ number_format($trx->total_amount - $trx->total_hpp, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">Belum ada transaksi pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection