@extends('layouts.app')

@section('title', 'Riwayat Pergerakan Stok - Pisang Blenger')
@section('page-title', 'Riwayat Stok')

@section('header-left')
    <a href="{{ route('ingredients.index') }}" class="headerButton text-light">
        <ion-icon name="chevron-back-outline"></ion-icon>
    </a>
@endsection

@section('content')
    <div class="section mt-2 mb-4">

        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-1">
            <div>
                <h3 class="mb-0">Riwayat Pergerakan Stok</h3>
                <small class="text-muted">
                    Catatan barang masuk dan perubahan stok bahan baku.
                </small>
            </div>

            <a href="{{ route('ingredients.index') }}" class="btn btn-outline-secondary btn-sm">
                <ion-icon name="cube-outline"></ion-icon> Bahan Baku
            </a>
        </div>

        {{-- Pencarian --}}
        <form method="GET" action="{{ route('stock-movements.index') }}" class="card mb-3">
            <div class="card-body py-2">
                <div class="row g-2">
                    <div class="col-md-9">
                        <input
                            type="text"
                            name="search"
                            class="form-control"
                            placeholder="Cari nama bahan baku..."
                            value="{{ request('search') }}"
                        >
                    </div>

                    <div class="col-md-3">
                        <button type="submit" class="btn btn-secondary w-100">
                            <ion-icon name="search-outline"></ion-icon> Cari
                        </button>
                    </div>
                </div>
            </div>
        </form>

        {{-- Tabel Riwayat --}}
        <div class="card">
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Bahan Baku</th>
                            <th>Jenis</th>
                            <th class="text-end">Jumlah</th>
                            <th class="text-end">Stok Sebelum</th>
                            <th class="text-end">Stok Sesudah</th>
                            <th>Pengguna</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($movements as $movement)
                            <tr>
                                <td class="align-middle text-nowrap">
                                    {{ $movement->created_at->format('d/m/Y H:i') }}
                                </td>

                                <td class="align-middle fw-bold">
                                    {{ $movement->ingredient->name ?? 'Bahan dihapus' }}
                                </td>

                                <td class="align-middle">
                                    <span class="badge bg-success">
                                        {{ ucfirst($movement->type) }}
                                    </span>
                                </td>

                                <td class="align-middle text-end text-success fw-bold">
                                    +{{ \App\Support\Qty::format($movement->quantity) }}
                                    {{ $movement->ingredient->unit ?? '' }}
                                </td>

                                <td class="align-middle text-end">
                                    {{ \App\Support\Qty::format($movement->stock_before) }}
                                </td>

                                <td class="align-middle text-end fw-bold">
                                    {{ \App\Support\Qty::format($movement->stock_after) }}
                                </td>

                                <td class="align-middle">
                                    {{ $movement->user->name ?? '-' }}
                                </td>

                                <td class="align-middle">
                                    {{ $movement->note ?? '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    <ion-icon name="file-tray-outline" style="font-size: 30px;"></ion-icon>
                                    <p class="mb-0 mt-2">
                                        Belum ada riwayat pergerakan stok.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Pagination --}}
        <div class="mt-3">
            {{ $movements->links() }}
        </div>

    </div>
@endsection
