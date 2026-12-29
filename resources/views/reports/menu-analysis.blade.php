@extends('layouts.app')

@section('title', 'Analisis Menu Terlaris - Pisang Blenger')
@section('page-title', 'Analisis Menu Terlaris')

@section('header-left')
    <a href="{{ route('dashboard') }}" class="headerButton text-light">
        <ion-icon name="chevron-back-outline"></ion-icon>
    </a>
@endsection

@section('content')
<div class="section mb-5 pb-4">

    {{-- Filter Periode --}}
    <form method="GET" action="{{ route('reports.menu-analysis') }}" class="card mb-2">
        <div class="card-body">
            <div class="row g-2">
                <div class="col-6">
                    <label class="small text-muted">Dari Tanggal</label>
                    <input type="date"
                           name="start_date"
                           class="form-control"
                           value="{{ $startDate }}">
                </div>

                <div class="col-6">
                    <label class="small text-muted">Sampai Tanggal</label>
                    <input type="date"
                           name="end_date"
                           class="form-control"
                           value="{{ $endDate }}">
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-primary btn-sm btn-block">
                        <ion-icon name="filter-outline"></ion-icon>
                        Tampilkan Analisis
                    </button>
                </div>

                <div class="col-12 text-center">
                    <a href="{{ route('reports.menu-analysis') }}" class="small">
                        Reset Filter
                    </a>
                </div>
            </div>
        </div>
    </form>

    {{-- Ringkasan Penjualan --}}
    <div class="card mb-3">
        <div class="card-body">
            <h5 class="card-title">Ringkasan Penjualan</h5>

            <div class="d-flex justify-content-between border-bottom py-2">
                <span>Total Porsi Terjual</span>
                <strong>{{ number_format($totalMenuSold, 0, ',', '.') }} Porsi</strong>
            </div>

            <div class="d-flex justify-content-between border-bottom py-2">
                <span>Total Transaksi</span>
                <strong>{{ number_format($totalTransactions, 0, ',', '.') }} Order</strong>
            </div>

            <div class="d-flex justify-content-between pt-2">
                <span class="fw-bold">Total Omzet</span>
                <strong class="text-success">
                    Rp {{ number_format($totalOmzet, 0, ',', '.') }}
                </strong>
            </div>
        </div>
    </div>

    {{-- Menu Terlaris --}}
    <div class="section-heading">
        <h2 class="title">Menu Terlaris</h2>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            @if($bestSellingMenu && $bestSellingMenu->total_sold > 0)
                <div class="d-flex align-items-center">
                    <ion-icon name="trophy"
                              class="text-warning mr-3"
                              style="font-size: 36px;"></ion-icon>

                    <div>
                        <small class="text-muted">Peringkat Pertama</small>
                        <h5 class="mb-1">{{ $bestSellingMenu->name }}</h5>
                        <strong class="text-success">
                            {{ number_format($bestSellingMenu->total_sold, 0, ',', '.') }} Porsi Terjual
                        </strong>
                    </div>
                </div>
            @else
                <p class="text-muted text-center mb-0">
                    Belum ada penjualan selesai pada periode ini.
                </p>
            @endif
        </div>
    </div>

    {{-- Peringkat Penjualan --}}
    <div class="section-heading">
        <h2 class="title">Rincian Penjualan Menu</h2>
    </div>

    <div class="card mb-3">
        <div class="table-responsive">
            <table class="table table-striped mb-0 small">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Menu</th>
                        <th>Terjual</th>
                        <th>Order</th>
                        <th>Omzet</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($menus as $index => $menu)
                        <tr>
                            <td>
                                @if($menu->total_sold > 0)
                                    {{ $index + 1 }}
                                @else
                                    -
                                @endif
                            </td>

                            <td>
                                <strong>{{ $menu->name }}</strong>
                                <br>
                                <small class="text-muted">{{ $menu->category }}</small>
                            </td>

                            <td>
                                {{ number_format($menu->total_sold, 0, ',', '.') }}
                            </td>

                            <td>
                                {{ number_format($menu->transaction_count, 0, ',', '.') }}
                            </td>

                            <td>
                                Rp {{ number_format($menu->total_revenue, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted">
                                Belum ada data menu.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Menu dengan Penjualan Terendah --}}
    @if($leastSellingMenu && $leastSellingMenu->total_sold > 0)
        <div class="card mb-3">
            <div class="card-body">
                <h5 class="card-title">Menu dengan Penjualan Terendah</h5>

                <div class="d-flex justify-content-between align-items-center">
                    <strong>{{ $leastSellingMenu->name }}</strong>

                    <span class="text-muted">
                        {{ number_format($leastSellingMenu->total_sold, 0, ',', '.') }} Porsi
                    </span>
                </div>
            </div>
        </div>
    @endif

</div>
@endsection
