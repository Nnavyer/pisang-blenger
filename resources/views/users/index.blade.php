@extends('layouts.app')

@section('title', 'Kelola Pengguna - Pisang Blenger')
@section('page-title', 'Kelola Pengguna')

@section('header-left')
    <a href="{{ route('dashboard') }}" class="headerButton text-light">
        <ion-icon name="chevron-back-outline"></ion-icon>
    </a>
@endsection

@section('content')
    <div class="section mt-2 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h3 class="mb-0">Daftar Akun Sistem</h3>
            <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm">
                <ion-icon name="add-outline"></ion-icon> Tambah User
            </a>
        </div>

        <!-- Search & Filter -->
        <form method="GET" action="{{ route('users.index') }}" class="card mb-3">
            <div class="card-body py-2">
                <div class="row g-2">
                    <div class="col-md-6">
                        <input type="text" name="search" class="form-control" placeholder="Cari nama atau email..."
                            value="{{ $search }}">
                    </div>
                    <div class="col-md-4">
                        <select name="role" class="form-select">
                            <option value="">Semua Role</option>
                            <option value="owner" {{ $role == 'owner' ? 'selected' : '' }}>Owner</option>
                            <option value="crew" {{ $role == 'crew' ? 'selected' : '' }}>Crew Outlet</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-secondary w-100">Filter</button>
                    </div>
                </div>
            </div>
        </form>

        <!-- Tabel Data User -->
        <div class="card">
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Outlet</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $user)
                            <tr>
                                <td class="align-middle fw-bold">{{ $user->name }}</td>
                                <td class="align-middle">{{ $user->email }}</td>
                                <td class="align-middle">
                                    <span class="badge {{ $user->role == 'owner' ? 'bg-primary' : 'bg-info' }}">
                                        {{ strtoupper($user->role) }}
                                    </span>
                                </td>
                                <td class="align-middle">
                                    @if ($user->role === 'owner')
                                        <span class="text-muted small">Semua Outlet</span>
                                    @else
                                        {{ $user->outlet?->name ?? $user->outlet_name ?? '-' }}
                                    @endif
                                </td>
                                <td class="text-end align-middle">
                                    <a href="{{ route('users.edit', $user) }}" class="btn btn-warning btn-sm"
                                        title="Edit Pengguna">
                                        <ion-icon name="create-outline"></ion-icon>
                                    </a>
                                    @if ($user->id !== auth()->id())
                                        <form action="{{ route('users.destroy', $user) }}" method="POST" class="d-inline"
                                            onsubmit="return confirm('Hapus user {{ $user->name }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm" title="Hapus Pengguna">
                                                <ion-icon name="trash-outline"></ion-icon>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">Data pengguna tidak ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-2">
            {{ $users->links() }}
        </div>
    </div>
@endsection