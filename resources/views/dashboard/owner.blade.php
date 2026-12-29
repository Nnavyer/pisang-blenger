@extends('layouts.app')

@section('title', 'Dashboard Owner - Pisang Blenger')
@section('page-title', 'Dashboard Owner')

@section('content')
<!-- Filter Periode Penjualan -->
<div class="section mt-2">
    <form method="GET" action="{{ route('dashboard') }}" class="card">
        <div class="card-body py-2">
            <div class="row g-2 align-items-end">
                <div class="col-5">
                    <label class="form-label small mb-1">Dari Tanggal</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $startDate }}">
                </div>
                <div class="col-5">
                    <label class="form-label small mb-1">Sampai Tanggal</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $endDate }}">
                </div>
                <div class="col-2 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm w-100" title="Terapkan Filter">
                        <ion-icon name="filter-outline"></ion-icon>
                    </button>
                </div>
            </div>
            @if ($startDate !== now()->toDateString() || $endDate !== now()->toDateString())
                <div class="mt-2 text-end">
                    <a href="{{ route('dashboard') }}" class="small text-secondary">Reset ke Hari Ini</a>
                </div>
            @endif
        </div>
    </form>
</div>

<div class="section wallet-card-section pt-2">
    <div class="wallet-card">
        <div class="balance">
            <div class="left">
                <span class="title">Omzet {{ $periodLabel }} ({{ $todayCount }} Transaksi)</span>
                <h1 class="total">Rp {{ number_format($todayOmzet, 0, ',', '.') }}</h1>
            </div>
        </div>
        <div class="wallet-footer">
            <div class="item">
                <div class="text-danger fw-bold">Rp {{ number_format($todayHpp, 0, ',', '.') }}</div>
                <strong>Total HPP</strong>
            </div>
            <div class="item">
                <div class="text-success fw-bold">Rp {{ number_format($todayProfit, 0, ',', '.') }}</div>
                <strong>Estimasi Profit</strong>
            </div>
            <div class="item">
                <a href="{{ route('reports.index') }}">
                    <div class="icon-wrapper bg-primary">
                        <ion-icon name="document-text-outline"></ion-icon>
                    </div>
                    <strong>Laporan</strong>
                </a>
            </div>
            <div class="item">
                <a href="{{ route('transactions.index') }}">
                    <div class="icon-wrapper bg-info">
                        <ion-icon name="receipt-outline"></ion-icon>
                    </div>
                    <strong>Riwayat</strong>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Grafik Jam Ramai Outlet (ApexCharts) -->
<div class="section mt-3">
    <div class="section-heading">
        <h2 class="title">Traffic Jam Ramai Outlet ({{ $periodLabel }})</h2>
    </div>
    <div class="card">
        <div class="card-body">
            <div id="peakHoursChart"></div>
        </div>
    </div>
</div>

<!-- Peringatan Stok Menipis -->
<div class="section mt-3 mb-5 pb-4">
    <div class="section-heading">
        <h2 class="title">Peringatan Bahan Baku Menipis</h2>
    </div>
    <div class="card">
        <div class="card-body">
            @forelse($lowStocks as $item)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                    <strong>{{ $item->name }}</strong>
                    <span class="badge bg-danger">Sisa {{ $item->stock }} {{ $item->unit }}</span>
                </div>
            @empty
                <p class="text-success mb-0">Semua stok bahan baku dalam batas aman.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/plugins/apexcharts/apexcharts.min.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var options = {
            series: [{
                name: 'Jumlah Transaksi',
                data: @json($orderCounts)
            }],
            chart: {
                type: 'bar',
                height: 260,
                toolbar: { show: false }
            },
            colors: ['#6236FF'],
            plotOptions: {
                bar: {
                    borderRadius: 4,
                    columnWidth: '55%'
                }
            },
            dataLabels: { enabled: false },
            xaxis: {
                categories: @json($hours),
                labels: { style: { fontSize: '11px' } }
            },
            yaxis: {
                title: { text: 'Total Order' },
                labels: {
                    formatter: function (val) { return Math.floor(val); }
                }
            }
        };

        var chart = new ApexCharts(document.querySelector("#peakHoursChart"), options);
        chart.render();
    });
</script>
@endpush