@extends('layouts.app')

@section('title', 'Shift Kasir - Pisang Blenger')
@section('page-title', 'Manajemen Shift Kasir')

@section('header-left')
    <a href="{{ route('dashboard') }}" class="headerButton text-light">
        <ion-icon name="chevron-back-outline"></ion-icon>
    </a>
@endsection

@section('content')
<div class="section mb-5 pb-4">

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    @if($activeShift)
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="card-title mb-0">Shift Sedang Berjalan</h5>
                    <span class="badge badge-success">Aktif</span>
                </div>

                <h4>{{ $activeShift->cashier_name }}</h4>
                <p class="text-muted mb-1">{{ $activeShift->outlet_name }}</p>
                <p class="small text-muted">
                    Dibuka: {{ $activeShift->opened_at->format('d/m/Y H:i') }}
                </p>

                <a href="{{ route('cash-shifts.show', $activeShift) }}"
                   class="btn btn-primary btn-block">
                    Lihat Rekap & Tutup Shift
                </a>
            </div>
        </div>
    @else
        <div class="card mb-3">
            <div class="card-body">
                <h5 class="card-title">Buka Shift Kasir</h5>
                <p class="text-muted small">
                    Masukkan modal awal sebelum mulai melayani transaksi.
                </p>

                <form method="POST" action="{{ route('cash-shifts.store') }}">
                    @csrf

                    <div class="form-group">
                        <label>Nama Kasir</label>
                        <input type="text"
                               name="cashier_name"
                               class="form-control bg-light"
                               value="{{ auth()->user()->name }}"
                               readonly
                               required>
                    </div>

                    <div class="form-group">
                        <label>Outlet</label>
                        <input type="text"
                               name="outlet_name"
                               class="form-control bg-light"
                               value="{{ auth()->user()->outlet?->name ?? auth()->user()->outlet_name ?? 'Outlet Utama' }}"
                               readonly
                               required>
                    </div>

                    <div class="form-group">
                        <label>Modal Awal Kas</label>
                        <input type="number"
                               name="opening_cash"
                               class="form-control"
                               min="0"
                               step="0.01"
                               placeholder="Contoh: 200000"
                               required>
                    </div>

                    <button type="submit" class="btn btn-success btn-block">
                        <ion-icon name="lock-open-outline"></ion-icon>
                        Mulai Shift
                    </button>
                </form>
            </div>
        </div>
    @endif

    <div class="section-heading">
        <h2 class="title">Riwayat Shift Kasir</h2>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-striped mb-0 small">
                <thead>
                    <tr>
                        <th>Kasir</th>
                        <th>Outlet</th>
                        <th>Waktu Buka</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($shifts as $shift)
                        <tr>
                            <td>{{ $shift->cashier_name }}</td>
                            <td>{{ $shift->outlet_name }}</td>
                            <td>{{ $shift->opened_at->format('d/m/Y H:i') }}</td>
                            <td>
                                @if($shift->status === 'open')
                                    <span class="badge badge-success">Aktif</span>
                                @else
                                    <span class="badge badge-secondary">Ditutup</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('cash-shifts.show', $shift) }}"
                                   class="btn btn-sm btn-primary">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted">
                                Belum ada riwayat shift.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="card-body">
            {{ $shifts->links() }}
        </div>
    </div>

</div>
@endsection