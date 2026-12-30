@extends('layouts.app')

@section('title', 'Bahan Baku - Pisang Blenger')
@section('page-title', 'Bahan Baku')

@section('header-left')
    <a href="{{ route('dashboard') }}" class="headerButton text-light">
        <ion-icon name="chevron-back-outline"></ion-icon>
    </a>
@endsection

@section('content')
    <div class="section mt-2 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-1">
            <h3 class="mb-0">Stok Bahan Baku</h3>
            <div>
                @if(!auth()->user()->isOwner())
                <a href="{{ route('stock-opnames.create') }}" class="btn btn-outline-primary btn-sm">
                    <ion-icon name="clipboard-outline"></ion-icon> Stock Opname
                </a>
                @endif
                <a href="{{ route('stock-opnames.index') }}" class="btn btn-outline-secondary btn-sm">
                    <ion-icon name="time-outline"></ion-icon> Riwayat
                </a>
                <a href="{{ route('stock-movements.index') }}" class="btn btn-outline-success btn-sm">
                <ion-icon name="swap-vertical-outline"></ion-icon> Riwayat Stok
                </a>
                @if (auth()->user()->isOwner())
                    <a href="{{ route('ingredients.create') }}" class="btn btn-primary btn-sm">
                        <ion-icon name="add-outline"></ion-icon> Tambah Bahan
                    </a>
                @endif
            </div>
        </div>

        @if ($lowCount > 0)
            <div class="alert alert-warning mb-2">
                <ion-icon name="warning-outline"></ion-icon>
                <strong>{{ $lowCount }}</strong> bahan stoknya menipis. Segera lakukan restock.
            </div>
        @endif

        <!-- Search & Filter -->
        <form method="GET" action="{{ route('ingredients.index') }}" class="card mb-3">
            <div class="card-body py-2">
                <div class="row g-2">
                    <div class="col-md-6">
                        <input type="text" name="search" class="form-control" placeholder="Cari nama bahan..."
                            value="{{ $search }}">
                    </div>
                    <div class="col-md-4">
                        <select name="status" class="form-select">
                            <option value="">Semua Status</option>
                            <option value="menipis" {{ $status == 'menipis' ? 'selected' : '' }}>Stok Menipis</option>
                            <option value="aman" {{ $status == 'aman' ? 'selected' : '' }}>Stok Aman</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-secondary w-100">Filter</button>
                    </div>
                </div>
            </div>
        </form>

        <!-- Tab Bahan Utama & Pelengkap -->
        <div class="card mb-3">
            <div class="card-body p-0">
                <ul class="nav nav-tabs lined" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" data-bs-toggle="tab" href="#tab-utama" role="tab">
                            Bahan Utama ({{ $utamaIngredients->count() }})
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#tab-pelengkap" role="tab">
                            Bahan Pelengkap ({{ $pelengkapIngredients->count() }})
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Isi Tab -->
        <div class="tab-content">
            <!-- Tab Bahan Utama -->
            <div class="tab-pane fade show active" id="tab-utama" role="tabpanel">
                <div class="card">
                    <div class="table-responsive">
                        <table class="table table-striped mb-0">
                            <thead>
                                <tr>
                                    <th>Bahan</th>
                                    <th class="text-end">Stok</th>
                                    <th class="text-end">Min.</th>
                                    <th class="text-end">Modal/Satuan</th>
                                    <th>Exp.</th>
                                    <th>Status</th>
                                    @if (auth()->user()->isOwner())
                                        <th class="text-end">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($utamaIngredients as $ingredient)
                                    @php
                                        $low = (float) $ingredient->stock <= (float) $ingredient->min_stock;
                                        $isExpiredSoon = $ingredient->expired_date && $ingredient->expired_date->isBefore(now()->addDays(7));
                                    @endphp
                                    <tr>
                                        <td class="align-middle fw-bold">{{ $ingredient->name }}</td>
                                        <td class="align-middle text-end">
                                            {{ \App\Support\Qty::format($ingredient->stock) }} {{ $ingredient->unit }}
                                        </td>
                                        <td class="align-middle text-end">
                                            {{ \App\Support\Qty::format($ingredient->min_stock) }}
                                        </td>
                                        <td class="align-middle text-end">
                                            Rp {{ \App\Support\Qty::format($ingredient->cost_per_unit) }}
                                        </td>
                                        <td class="align-middle {{ $isExpiredSoon ? 'text-danger fw-bold' : 'text-muted' }}">
                                            {{ $ingredient->expired_date ? $ingredient->expired_date->format('d/m/Y') : '-' }}
                                        </td>
                                        <td class="align-middle">
                                            <span class="badge {{ $low ? 'bg-danger' : 'bg-success' }}">
                                                {{ $low ? 'Menipis' : 'Aman' }}
                                            </span>
                                        </td>
                                        @if (auth()->user()->isOwner())
                                            <td class="text-end align-middle text-nowrap">
                                                <a href="{{ route('ingredients.restock.form', $ingredient) }}"
                                                    class="btn btn-success btn-sm" title="Restock (Barang Masuk)">
                                                    <ion-icon name="add-circle-outline"></ion-icon>
                                                </a>
                                                <a href="{{ route('ingredients.edit', $ingredient) }}"
                                                    class="btn btn-warning btn-sm" title="Edit Bahan">
                                                    <ion-icon name="create-outline"></ion-icon>
                                                </a>
                                                <button type="button" class="btn btn-secondary btn-sm" disabled
                                                    title="Bahan utama tidak dapat dihapus">
                                                    <ion-icon name="trash-outline"></ion-icon>
                                                </button>
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ auth()->user()->isOwner() ? 7 : 6 }}" class="text-center text-muted py-3">
                                            Data bahan utama tidak ditemukan.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Tab Bahan Pelengkap -->
            <div class="tab-pane fade" id="tab-pelengkap" role="tabpanel">
                <div class="card">
                    <div class="table-responsive">
                        <table class="table table-striped mb-0">
                            <thead>
                                <tr>
                                    <th>Bahan</th>
                                    <th class="text-end">Stok</th>
                                    <th class="text-end">Min.</th>
                                    <th class="text-end">Modal/Satuan</th>
                                    <th>Exp.</th>
                                    <th>Status</th>
                                    @if (auth()->user()->isOwner())
                                        <th class="text-end">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($pelengkapIngredients as $ingredient)
                                    @php
                                        $low = (float) $ingredient->stock <= (float) $ingredient->min_stock;
                                        $isExpiredSoon = $ingredient->expired_date && $ingredient->expired_date->isBefore(now()->addDays(7));
                                    @endphp
                                    <tr>
                                        <td class="align-middle fw-bold">{{ $ingredient->name }}</td>
                                        <td class="align-middle text-end">
                                            {{ \App\Support\Qty::format($ingredient->stock) }} {{ $ingredient->unit }}
                                        </td>
                                        <td class="align-middle text-end">
                                            {{ \App\Support\Qty::format($ingredient->min_stock) }}
                                        </td>
                                        <td class="align-middle text-end">
                                            Rp {{ \App\Support\Qty::format($ingredient->cost_per_unit) }}
                                        </td>
                                        <td class="align-middle {{ $isExpiredSoon ? 'text-danger fw-bold' : 'text-muted' }}">
                                            {{ $ingredient->expired_date ? $ingredient->expired_date->format('d/m/Y') : '-' }}
                                        </td>
                                        <td class="align-middle">
                                            <span class="badge {{ $low ? 'bg-danger' : 'bg-success' }}">
                                                {{ $low ? 'Menipis' : 'Aman' }}
                                            </span>
                                        </td>
                                        @if (auth()->user()->isOwner())
                                            <td class="text-end align-middle text-nowrap">
                                                <a href="{{ route('ingredients.restock.form', $ingredient) }}"
                                                    class="btn btn-success btn-sm" title="Restock (Barang Masuk)">
                                                    <ion-icon name="add-circle-outline"></ion-icon>
                                                </a>
                                                <a href="{{ route('ingredients.edit', $ingredient) }}"
                                                    class="btn btn-warning btn-sm" title="Edit Bahan">
                                                    <ion-icon name="create-outline"></ion-icon>
                                                </a>
                                                <form action="{{ route('ingredients.destroy', $ingredient) }}" method="POST"
                                                    class="d-inline"
                                                    onsubmit="return confirm('Hapus bahan {{ $ingredient->name }}?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-danger btn-sm" title="Hapus Bahan">
                                                        <ion-icon name="trash-outline"></ion-icon>
                                                    </button>
                                                </form>
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ auth()->user()->isOwner() ? 7 : 6 }}" class="text-center text-muted py-3">
                                            Data bahan pelengkap tidak ditemukan.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection