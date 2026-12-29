@extends('layouts.app')

@section('title', 'Riwayat Stock Opname - Pisang Blenger')
@section('page-title', 'Riwayat Opname')

@section('header-left')
    <a href="{{ route('ingredients.index') }}" class="headerButton text-light">
        <ion-icon name="chevron-back-outline"></ion-icon>
    </a>
@endsection

@section('content')
    <div class="section mt-2 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h3 class="mb-0">Riwayat Stock Opname</h3>
            <a href="{{ route('stock-opnames.create') }}" class="btn btn-primary btn-sm">
                <ion-icon name="add-outline"></ion-icon> Opname Baru
            </a>
        </div>

        <!-- Filter -->
        <form method="GET" action="{{ route('stock-opnames.index') }}" class="card mb-3">
            <div class="card-body py-2">
                <div class="row g-2">
                    <div class="col-md-5">
                        <input type="date" name="date" class="form-control" value="{{ $date }}">
                    </div>
                    <div class="col-md-5">
                        <select name="ingredient_id" class="form-select">
                            <option value="">Semua Bahan</option>
                            @foreach ($ingredients as $ingredient)
                                <option value="{{ $ingredient->id }}" {{ $ingredientId == $ingredient->id ? 'selected' : '' }}>
                                    {{ $ingredient->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-secondary w-100">Filter</button>
                    </div>
                </div>
            </div>
        </form>

        <div class="card">
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Bahan</th>
                            <th class="text-end">Sistem</th>
                            <th class="text-end">Fisik</th>
                            <th class="text-end">Selisih</th>
                            <th>Oleh</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($opnames as $opname)
                            @php($diff = (float) $opname->difference)
                            <tr>
                                <td class="align-middle text-nowrap">{{ $opname->opname_date->format('d/m/Y') }}</td>
                                <td class="align-middle fw-bold">{{ $opname->ingredient->name }}</td>
                                <td class="align-middle text-end">{{ \App\Support\Qty::format($opname->system_stock) }}</td>
                                <td class="align-middle text-end">{{ \App\Support\Qty::format($opname->physical_stock) }}</td>
                                <td class="align-middle text-end fw-bold {{ $diff < 0 ? 'text-danger' : ($diff > 0 ? 'text-success' : 'text-muted') }}">
                                    {{ $diff > 0 ? '+' : '' }}{{ \App\Support\Qty::format($diff) }} {{ $opname->ingredient->unit }}
                                </td>
                                <td class="align-middle">{{ $opname->user->name }}</td>
                                <td class="align-middle">{{ $opname->note ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-3">Belum ada riwayat stock opname.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-2">
            {{ $opnames->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endsection
