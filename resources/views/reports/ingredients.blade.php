@extends('layouts.app')

@section('title', 'Laporan Bahan Baku - Pisang Blenger')
@section('page-title', 'Laporan Bahan Baku')

@section('header-left')
    <a href="{{ route('reports.index') }}" class="headerButton text-light">
        <ion-icon name="chevron-back-outline"></ion-icon>
    </a>
@endsection

@section('content')
<div class="section mb-5 pb-4">

    <!-- Filter Laporan -->
    <form method="GET" action="{{ route('reports.ingredients') }}" class="card mb-3">
        <div class="card-body">
            <h5 class="card-title">Filter Laporan</h5>

            <div class="row g-2">
                <div class="col-6">
                    <label class="small text-muted">Dari Tanggal</label>
                    <input type="date" name="start_date"
                        class="form-control" value="{{ $startDate }}">
                </div>

                <div class="col-6">
                    <label class="small text-muted">Sampai Tanggal</label>
                    <input type="date" name="end_date"
                        class="form-control" value="{{ $endDate }}">
                </div>

                <div class="col-12">
                    <label class="small text-muted">Bahan Baku</label>
                    <select name="ingredient_id" class="form-control custom-select">
                        <option value="">Semua Bahan Baku</option>
                        @foreach($ingredients as $ingredient)
                            <option value="{{ $ingredient->id }}"
                                {{ request('ingredient_id') == $ingredient->id ? 'selected' : '' }}>
                                {{ $ingredient->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-primary btn-sm btn-block">
                        Tampilkan Laporan
                    </button>
                </div>
            </div>
        </div>
    </form>

    <!-- Ringkasan Pergerakan Stok -->
    <div class="card mb-3">
        <div class="card-body">
            <h5 class="card-title">Ringkasan Pergerakan Stok</h5>

            <div class="d-flex justify-content-between border-bottom py-2">
                <span>Total Stok Masuk</span>
                <strong class="text-success">
                    {{ number_format($totalMasuk, 2, ',', '.') }}
                </strong>
            </div>

            <div class="d-flex justify-content-between pt-2">
                <span>Total Stok Keluar</span>
                <strong class="text-danger">
                    {{ number_format($totalKeluar, 2, ',', '.') }}
                </strong>
            </div>
        </div>
    </div>

    <!-- Rekap per Bahan Baku -->
    <div class="section-heading">
        <h2 class="title">Rekap Per Bahan Baku</h2>
    </div>

    <div class="card mb-3">
        <div class="table-responsive">
            <table class="table table-striped mb-0 small">
                <thead>
                    <tr>
                        <th>Bahan Baku</th>
                        <th>Satuan</th>
                        <th>Stok Masuk</th>
                        <th>Stok Keluar</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($byIngredient as $stat)
                        <tr>
                            <td><strong>{{ $stat['ingredient']?->name ?? '-' }}</strong></td>
                            <td>{{ $stat['ingredient']?->unit ?? '-' }}</td>
                            <td class="text-success">
                                {{ number_format($stat['masuk'], 2, ',', '.') }}
                            </td>
                            <td class="text-danger">
                                {{ number_format($stat['keluar'], 2, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted">
                                Belum ada pergerakan stok pada periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Riwayat Pergerakan Stok -->
    <div class="section-heading">
        <h2 class="title">Riwayat Pergerakan Stok</h2>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-striped mb-0 small">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Bahan Baku</th>
                        <th>Jenis</th>
                        <th>Jumlah</th>
                        <th>Stok Sebelum</th>
                        <th>Stok Sesudah</th>
                        <th>Pengguna</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($movements as $movement)
                        <tr>
                            <td>
                                {{ $movement->created_at->format('d/m/Y H:i') }}
                            </td>
                            <td>{{ $movement->ingredient?->name ?? '-' }}</td>
                            <td>
                                @if($movement->type === 'masuk')
                                    <span class="badge badge-success">Masuk</span>
                                @else
                                    <span class="badge badge-danger">Keluar</span>
                                @endif
                            </td>
                            <td>{{ number_format($movement->quantity, 2, ',', '.') }}</td>
                            <td>{{ number_format($movement->stock_before, 2, ',', '.') }}</td>
                            <td>{{ number_format($movement->stock_after, 2, ',', '.') }}</td>
                            <td>{{ $movement->user?->name ?? '-' }}</td>
                            <td>{{ $movement->note ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted">
                                Belum ada riwayat pergerakan stok.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
