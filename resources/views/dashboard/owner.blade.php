@extends('layouts.app')

@section('title', 'Dashboard Owner - Pisang Blenger')
@section('page-title', 'Dashboard Owner')

@section('content')
<div class="section mt-2 mb-5 pb-4">

    <!-- Filter Periode Penjualan -->
    <form method="GET" action="{{ route('dashboard') }}" class="card mb-3">
        <div class="card-body py-2">
            <div class="row g-2 align-items-end">
                <div class="col-5">
                    <label class="form-label small text-muted mb-1">Dari Tanggal</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $startDate }}">
                </div>
                <div class="col-5">
                    <label class="form-label small text-muted mb-1">Sampai Tanggal</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $endDate }}">
                </div>
                <div class="col-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100 d-flex align-items-center justify-content-center gap-1" style="height: 34px;" title="Terapkan Filter">
                        <ion-icon name="filter-outline"></ion-icon>
                        <span class="d-none d-sm-inline">Filter</span>
                    </button>
                </div>
            </div>

            @if ($startDate !== now()->toDateString() || $endDate !== now()->toDateString())
                <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center">
                    <span class="small text-muted">Menampilkan periode terpilih</span>
                    <a href="{{ route('dashboard') }}" class="small fw-semibold text-primary">Reset ke Hari Ini</a>
                </div>
            @endif
        </div>
    </form>

    <!-- Ringkasan Omzet, HPP, Profit -->
    <div class="card mb-3 shadow-sm">
        <div class="card-body pb-2">
            <div class="d-flex justify-content-between align-items-center pb-3 border-bottom">
                <div>
                    <span class="small text-muted d-block mb-1">Omzet {{ $periodLabel }}</span>
                    <h1 class="mb-0 fw-bold">Rp {{ number_format($todayOmzet, 0, ',', '.') }}</h1>
                </div>
                <span class="badge bg-primary rounded-pill px-3 py-2">{{ $todayCount }} Transaksi</span>
            </div>

            <div class="row g-2 py-3 border-bottom text-center">
                <div class="col-6 border-end">
                    <div class="small text-muted mb-1">Total HPP</div>
                    <div class="text-danger fw-bold fs-6">
                        Rp {{ number_format($todayHpp, 0, ',', '.') }}
                    </div>
                </div>
                <div class="col-6">
                    <div class="small text-muted mb-1">Estimasi Profit</div>
                    <div class="text-success fw-bold fs-6">
                        Rp {{ number_format($todayProfit, 0, ',', '.') }}
                    </div>
                </div>
            </div>

            <div class="row g-2 pt-3 pb-1 text-center">
                <div class="col-3">
                    <a href="{{ route('reports.index') }}" class="text-decoration-none text-dark d-flex flex-column align-items-center">
                        <div class="bg-primary text-white d-flex align-items-center justify-content-center mb-1"
                             style="width: 48px; height: 48px; border-radius: 12px; font-size: 22px;">
                            <ion-icon name="document-text-outline"></ion-icon>
                        </div>
                        <strong class="small">Laporan</strong>
                    </a>
                </div>
                <div class="col-3">
                    <a href="{{ route('transactions.index') }}" class="text-decoration-none text-dark d-flex flex-column align-items-center">
                        <div class="bg-info text-white d-flex align-items-center justify-content-center mb-1"
                             style="width: 48px; height: 48px; border-radius: 12px; font-size: 22px;">
                            <ion-icon name="receipt-outline"></ion-icon>
                        </div>
                        <strong class="small">Riwayat</strong>
                    </a>
                </div>
                <div class="col-3">
                    <a href="{{ route('stock-transfers.index') }}" class="text-decoration-none text-dark d-flex flex-column align-items-center">
                        <div class="bg-warning text-white d-flex align-items-center justify-content-center mb-1"
                             style="width: 48px; height: 48px; border-radius: 12px; font-size: 22px;">
                            <ion-icon name="send-outline"></ion-icon>
                        </div>
                        <strong class="small">Kirim Stok</strong>
                    </a>
                </div>
                <div class="col-3">
                    <a href="{{ route('ingredients.index') }}" class="text-decoration-none text-dark d-flex flex-column align-items-center">
                        <div class="bg-success text-white d-flex align-items-center justify-content-center mb-1"
                             style="width: 48px; height: 48px; border-radius: 12px; font-size: 22px;">
                            <ion-icon name="cube-outline"></ion-icon>
                        </div>
                        <strong class="small">Bahan Baku</strong>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Grafik Jam Ramai Outlet (ApexCharts) -->
    <div class="section-heading mt-3 mb-2 d-flex justify-content-between align-items-center">
        <h2 class="title mb-0">Traffic Jam Ramai Outlet</h2>
        <span class="small text-muted">{{ $periodLabel }}</span>
    </div>
    <div class="card mb-3">
        <div class="card-body">
            <div id="peakHoursChart"></div>
        </div>
    </div>

    <!-- Peringatan Stok Menipis -->
    <div class="section-heading mt-3 mb-2 d-flex justify-content-between align-items-center">
        <h2 class="title mb-0">Peringatan Bahan Baku Menipis</h2>
        <a href="{{ route('ingredients.index') }}" class="small text-primary">Lihat Semua</a>
    </div>
    <div class="card">
        <div class="card-body py-2">
            @forelse($lowStocks as $item)
                <div class="d-flex justify-content-between align-items-center py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                    <div>
                        <strong class="d-block">{{ $item->name }}</strong>
                        <span class="small text-muted">Perlu segera restok</span>
                    </div>
                    <span class="badge bg-danger">
                        Sisa {{ \App\Support\Qty::format($item->stock) }} {{ $item->unit }}
                    </span>
                </div>
            @empty
                <div class="d-flex align-items-center gap-2 py-2 text-success">
                    <ion-icon name="checkmark-circle-outline" class="fs-5"></ion-icon>
                    <span class="mb-0">Semua stok bahan baku dalam batas aman.</span>
                </div>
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
                toolbar: { show: false },
                fontFamily: 'inherit'
            },
            colors: ['#6236FF'],
            plotOptions: {
                bar: {
                    borderRadius: 6,
                    columnWidth: '50%'
                }
            },
            grid: {
                borderColor: '#f1f1f1',
                strokeDashArray: 4
            },
            dataLabels: { enabled: false },
            xaxis: {
                categories: @json($hours),
                labels: { style: { fontSize: '11px' } }
            },
            yaxis: {
                title: { text: 'Total Order' },
                forceNiceScale: true,
                labels: {
                    formatter: function (val) { return Math.floor(val); }
                }
            },
            tooltip: {
                y: {
                    formatter: function (val) {
                        return val + ' transaksi';
                    }
                }
            }
        };

        var chart = new ApexCharts(document.querySelector("#peakHoursChart"), options);
        chart.render();
    });
</script>
@endpush