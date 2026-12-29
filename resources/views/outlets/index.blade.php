@extends('layouts.app')

@section('title', 'Master Outlet - Pisang Blenger')
@section('page-title', 'Master Outlet')

@section('header-left')
    <a href="{{ route('dashboard') }}" class="headerButton text-light">
        <ion-icon name="chevron-back-outline"></ion-icon>
    </a>
@endsection

@section('content')
<div class="section mt-2 mb-5 pb-4">

    @if(session('success'))
        <div class="alert alert-success mb-2">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger mb-2">{{ $errors->first() }}</div>
    @endif

    <!-- Form Tambah Outlet -->
    <div class="card mb-3">
        <div class="card-body">
            <h5 class="card-title">Tambah Outlet Baru</h5>
            <form action="{{ route('outlets.store') }}" method="POST">
                @csrf
                <div class="form-group basic">
                    <label class="label">Nama Outlet</label>
                    <input type="text" name="name" class="form-control" placeholder="Contoh: Outlet Alam Sutera" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block mt-2">Simpan Outlet</button>
            </form>
        </div>
    </div>

    <!-- Daftar Outlet -->
    <div class="section-heading">
        <h2 class="title">Daftar Outlet</h2>
    </div>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead>
                    <tr>
                        <th>Nama Outlet</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($outlets as $outlet)
                        <tr>
                            <td>
                                <strong>{{ $outlet->name }}</strong>
                            </td>
                            <td>
                                @if($outlet->is_active)
                                    <span class="badge bg-success">Aktif</span>
                                @else
                                    <span class="badge bg-secondary">Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-1">
                                    <form action="{{ route('outlets.update', $outlet) }}" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="is_active" value="{{ $outlet->is_active ? 0 : 1 }}">
                                        @if($outlet->is_active)
                                            <button type="submit" class="btn btn-sm btn-warning">Nonaktifkan</button>
                                        @else
                                            <button type="submit" class="btn btn-sm btn-success">Aktifkan</button>
                                        @endif
                                    </form>
                                    <form action="{{ route('outlets.destroy', $outlet) }}" method="POST" onsubmit="return confirm('Hapus outlet ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center text-muted py-3">Belum ada data outlet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection