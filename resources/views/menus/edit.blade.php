@extends('layouts.app')

@section('title', 'Edit Menu - Pisang Blenger')
@section('page-title', 'Edit Menu')

@section('content')
<div class="section mt-2">

    <div class="section-heading">
        <h2 class="title">Edit Menu</h2>
    </div>

    <div class="card">
        <div class="card-body">

            <form action="{{ route('menus.update', $menu->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="form-group basic">
                    <label class="label">Nama Menu</label>
                    <input
                        type="text"
                        name="name"
                        class="form-control"
                        value="{{ old('name', $menu->name) }}"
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
                        value="{{ old('category', $menu->category) }}"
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
                        min="0"
                        step="1"
                        value="{{ old('price', (int) $menu->price) }}"
                        required
                    >
                    @error('price')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="form-group basic">
                    <label class="label">Status Ketersediaan</label>
                    <select name="is_available" class="form-control" required>
                        <option value="1" {{ old('is_available', $menu->is_available ? '1' : '0') == '1' ? 'selected' : '' }}>
                            Tersedia
                        </option>
                        <option value="0" {{ old('is_available', $menu->is_available ? '1' : '0') == '0' ? 'selected' : '' }}>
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
                    @php
                        $isChecked = array_key_exists($ingredient->id, $selectedIngredients);
                        $qtyValue = $isChecked ? $selectedIngredients[$ingredient->id] : '';
                    @endphp
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2 p-2 border rounded">
                        <div class="form-check">
                            <input
                                type="checkbox"
                                class="form-check-input"
                                name="ingredient_ids[]"
                                value="{{ $ingredient->id }}"
                                id="ingredient_{{ $ingredient->id }}"
                                {{ $isChecked ? 'checked' : '' }}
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
                                value="{{ $qtyValue }}"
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
                        Simpan Perubahan
                    </button>
                </div>

            </form>

        </div>
    </div>

</div>
@endsection