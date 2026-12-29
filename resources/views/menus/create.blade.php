@extends('layouts.app')

@section('title', 'Tambah Menu - Pisang Blenger')
@section('page-title', 'Tambah Menu')

@section('content')
<div class="section mt-2">

    <div class="section-heading">
        <h2 class="title">Tambah Menu Baru</h2>
    </div>

    <div class="card">
        <div class="card-body">

            <form action="{{ route('menus.store') }}" method="POST">
                @csrf

                <div class="form-group basic">
                    <label class="label">Nama Menu</label>
                    <input
                        type="text"
                        name="name"
                        class="form-control"
                        placeholder="Contoh: Pisang Blenger Tiramisu"
                        value="{{ old('name') }}"
                        required
                    >
                    @error('name')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="form-group basic">
                    <label class="label">Kategori</label>
                    <input
                        type="text"
                        name="category"
                        class="form-control"
                        placeholder="Contoh: Original"
                        value="{{ old('category') }}"
                        required
                    >
                    @error('category')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="form-group basic">
                    <label class="label">Harga Jual (Rp)</label>
                    <input
                        type="number"
                        name="price"
                        class="form-control"
                        placeholder="Contoh: 15000"
                        min="0"
                        step="1"
                        value="{{ old('price') }}"
                        required
                    >
                    @error('price')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="form-group basic">
                    <label class="label">Status Ketersediaan</label>
                    <select name="is_available" class="form-control" required>
                        <option value="1" {{ old('is_available', '1') == '1' ? 'selected' : '' }}>
                            Tersedia
                        </option>
                        <option value="0" {{ old('is_available') == '0' ? 'selected' : '' }}>
                            Tidak Tersedia
                        </option>
                    </select>
                    @error('is_available')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Bagian Resep / Bahan Baku --}}
                <hr class="mt-3 mb-2">
                <h4 class="mb-1">Resep / Bahan Baku (per 1 porsi)</h4>
                <small class="text-muted d-block mb-2">
                    Centang bahan yang dipakai lalu isi jumlah pemakaiannya.
                </small>

                @forelse($ingredients as $ingredient)
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2 p-2 border rounded">
                        <div class="form-check">
                            <input
                                type="checkbox"
                                class="form-check-input"
                                name="ingredient_ids[]"
                                value="{{ $ingredient->id }}"
                                id="ingredient_{{ $ingredient->id }}"
                            >
                            <label class="form-check-label" for="ingredient_{{ $ingredient->id }}">
                                <strong>{{ $ingredient->name }}</strong>
                                <br>
                                <small class="text-muted">
                                    Sisa: {{ \App\Support\Qty::format($ingredient->stock) }} {{ $ingredient->unit ?? 'unit' }}
                                </small>
                            </label>
                        </div>

                        <div style="width: 110px;">
                            <input
                                type="number"
                                name="quantities[{{ $ingredient->id }}]"
                                class="form-control"
                                placeholder="Jumlah"
                                step="0.01"
                                min="0.01"
                            >
                        </div>
                    </div>
                @empty
                    <p class="text-muted">Belum ada data bahan baku.</p>
                @endforelse

                <div class="mt-3 d-flex gap-1">
                    <a href="{{ route('menus.index') }}"
                       class="btn btn-secondary flex-fill">
                        Kembali
                    </a>

                    <button type="submit"
                            class="btn btn-primary flex-fill">
                        <ion-icon name="save-outline"></ion-icon>
                        Simpan Menu
                    </button>
                </div>

            </form>

        </div>
    </div>

</div>
@endsection