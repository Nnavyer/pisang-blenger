@extends('layouts.app')

@section('title', 'Edit Pengguna - Pisang Blenger')
@section('page-title', 'Edit Pengguna')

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

            <form action="{{ route('users.update', $user) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="form-group basic">
                    <label class="label">Nama Lengkap</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                </div>

                <div class="form-group basic">
                    <label class="label">Email Login</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
                </div>

                <div class="form-group basic">
                    <label class="label">Peran (Hak Akses)</label>
                    <select name="role" id="role-select" class="form-select" required>
                        <option value="crew" {{ old('role', $user->role) == 'crew' ? 'selected' : '' }}>Crew Outlet (Kasir & Stok)</option>
                        <option value="owner" {{ old('role', $user->role) == 'owner' ? 'selected' : '' }}>Owner (Akses Penuh)</option>
                    </select>
                </div>

                <div class="form-group basic" id="outlet-group">
                    <label class="label">Outlet</label>
                    <select name="outlet_id" id="outlet-select" class="form-select">
                        <option value="">-- Pilih Outlet --</option>
                        @foreach($outlets as $outlet)
                            <option value="{{ $outlet->id }}" {{ old('outlet_id', $user->outlet_id) == $outlet->id ? 'selected' : '' }}>
                                {{ $outlet->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group basic">
                    <label class="label">Password Baru (kosongkan jika tidak diubah)</label>
                    <input type="password" name="password" class="form-control">
                </div>

                <div class="form-group basic">
                    <label class="label">Konfirmasi Password Baru</label>
                    <input type="password" name="password_confirmation" class="form-control">
                </div>

                <div class="mt-3">
                    <button type="submit" class="btn btn-primary btn-block">Update Pengguna</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const roleSelect = document.getElementById('role-select');
    const outletGroup = document.getElementById('outlet-group');
    const outletSelect = document.getElementById('outlet-select');

    function toggleOutletField() {
        const isCrew = roleSelect.value === 'crew';
        outletGroup.style.display = isCrew ? '' : 'none';
        outletSelect.required = isCrew;
        if (!isCrew) {
            outletSelect.value = '';
        }
    }

    roleSelect.addEventListener('change', toggleOutletField);
    toggleOutletField();
</script>
@endpush