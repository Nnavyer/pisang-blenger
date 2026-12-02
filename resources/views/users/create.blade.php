@extends('layouts.app')

@section('title', 'Tambah Pengguna - Pisang Blenger')
@section('page-title', 'Tambah Pengguna')

@section('header-left')
    <a href="{{ route('users.index') }}" class="headerButton text-light">
        <ion-icon name="chevron-back-outline"></ion-icon>
    </a>
@endsection

@section('content')
<div class="section mt-2 mb-4">
    <div class="card">
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('users.store') }}" method="POST">
                @csrf
                <div class="form-group basic">
                    <label class="label">Nama Lengkap</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
                </div>

                <div class="form-group basic">
                    <label class="label">Email Login</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
                </div>

                <div class="form-group basic">
                    <label class="label">Peran (Hak Akses)</label>
                    <select name="role" class="form-select" required>
                        <option value="crew" {{ old('role') == 'crew' ? 'selected' : '' }}>Crew Outlet (Kasir & Stok)</option>
                        <option value="owner" {{ old('role') == 'owner' ? 'selected' : '' }}>Owner (Akses Penuh)</option>
                    </select>
                </div>

                <div class="form-group basic">
                    <label class="label">Password (minimal 6 karakter)</label>
                    <input type="password" name="password" class="form-control" required>
                </div>

                <div class="form-group basic">
                    <label class="label">Konfirmasi Password</label>
                    <input type="password" name="password_confirmation" class="form-control" required>
                </div>

                <div class="mt-3">
                    <button type="submit" class="btn btn-primary btn-block">Simpan Pengguna</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection