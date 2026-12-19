@extends('layouts.app')

@section('title', 'Dashboard Owner - Pisang Blenger')
@section('page-title', 'Dashboard Owner')

@section('content')
<div class="section wallet-card-section pt-1">
    <div class="wallet-card">
        <div class="balance">
            <div class="left">
<<<<<<< HEAD
                <span class="title">Total Omzet Hari Ini ({{ auth()->user()->name }})</span>
                <h1 class="total">Rp {{ number_format($todaySales, 0, ',', '.') }}</h1>
            </div>
            <div class="right">
                <a href="{{ route('users.create') }}" class="button" title="Tambah User">
                    <ion-icon name="person-add-outline"></ion-icon>
                </a>
            </div>
        </div>

=======
                <span class="title">Omzet Hari Ini ({{ $todayCount }} Transaksi)</span>
                <h1 class="total">Rp {{ number_format($todayOmzet, 0, ',', '.') }}</h1>
            </div>
        </div>
>>>>>>> rafif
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
<<<<<<< HEAD
                <a href="{{ route('users.index') }}">
                    <div class="text-primary fw-bold">{{ $totalUsers }} Akun</div>
                    <strong>Kelola User</strong>
=======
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
>>>>>>> rafif
                </a>
            </div>
        </div>
    </div>
</div>

<<<<<<< HEAD
<!-- Peringatan Stok Menipis -->
<div class="section mt-3">
    <div class="section-heading">
        <h2 class="title">Peringatan Stok Bahan Baku</h2>
=======
<!-- Grafik Jam Ramai Outlet (ApexCharts) -->
<div class="section mt-3">
    <div class="section-heading">
        <h2 class="title">Traffic Jam Ramai Outlet (Peak Hours)</h2>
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
>>>>>>> rafif
    </div>
    <div class="card">
        <div class="card-body">
            @forelse($lowStocks as $item)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2">
<<<<<<< HEAD
                    <div>
                        <strong>{{ $item->name }}</strong>
                        <div class="text-muted small">Batas minimum: {{ $item->min_stock }} {{ $item->unit }}</div>
                    </div>
                    <span class="badge bg-danger">Sisa {{ $item->stock }} {{ $item->unit }}</span>
                </div>
            @empty
                <p class="text-success mb-0">Semua stok bahan baku dalam kondisi aman.</p>
=======
                    <strong>{{ $item->name }}</strong>
                    <span class="badge bg-danger">Sisa {{ $item->stock }} {{ $item->unit }}</span>
                </div>
            @empty
                <p class="text-success mb-0">Semua stok bahan baku dalam batas aman.</p>
>>>>>>> rafif
            @endforelse
        </div>
    </div>
</div>
<<<<<<< HEAD

<!-- Transaksi Terbaru -->
<div class="section mt-3 mb-4">
    <div class="section-heading">
        <h2 class="title">Transaksi Terakhir</h2>
    </div>
    <div class="transactions">
        @forelse($recentTransactions as $trx)
            <div class="item">
                <div class="detail">
                    <div>
                        <strong>{{ $trx->invoice_code }}</strong>
                        <p>{{ $trx->channel->name }} • {{ $trx->paymentMethod->name }}</p>
                    </div>
                </div>
                <div class="right">
                    <div class="price">Rp {{ number_format($trx->total_amount, 0, ',', '.') }}</div>
                    <span class="badge {{ $trx->status == 'selesai' ? 'bg-success' : ($trx->status == 'diproses' ? 'bg-warning' : 'bg-danger') }}">
                        {{ ucfirst($trx->status) }}
                    </span>
                </div>
            </div>
        @empty
            <div class="card">
                <div class="card-body text-center text-muted">Belum ada transaksi tercatat.</div>
            </div>
        @endforelse
    </div>
</div>
@endsection
=======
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
>>>>>>> rafif
