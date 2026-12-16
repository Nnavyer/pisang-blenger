@extends('layouts.app')

@section('content')
<div class="container">

    <div style="margin-bottom: 20px;">
        <h2>Tambah Bahan Baku</h2>
        <p style="color: #777;">Masukkan informasi bahan baku yang akan digunakan dalam produk.</p>
    </div>

    {{-- Menampilkan pesan validasi --}}
    @if ($errors->any())
        <div style="background: #fee2e2; color: #991b1b; padding: 12px; border-radius: 8px; margin-bottom: 15px;">
            <strong>Periksa kembali data yang dimasukkan:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('ingredients.store') }}" method="POST">
        @csrf

        <div style="background: white; padding: 20px; border-radius: 10px; max-width: 650px;">

            {{-- Nama bahan --}}
            <div style="margin-bottom: 18px;">
                <label for="name" style="display: block; margin-bottom: 8px; font-weight: bold;">
                    Nama Bahan Baku
                </label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name') }}"
                    placeholder="Contoh: Pisang Kepok"
                    required
                    style="width: 100%; padding: 11px; border: 1px solid #ddd; border-radius: 7px; box-sizing: border-box;"
                >
            </div>

            {{-- Satuan --}}
            <div style="margin-bottom: 18px;">
                <label for="unit" style="display: block; margin-bottom: 8px; font-weight: bold;">
                    Satuan
                </label>

                <input
                    type="text"
                    id="unit"
                    name="unit"
                    value="{{ old('unit') }}"
                    placeholder="Contoh: gram, kg, pcs"
                    required
                    style="width: 100%; padding: 11px; border: 1px solid #ddd; border-radius: 7px; box-sizing: border-box;"
                >
            </div>

            {{-- Stok --}}
            <div style="margin-bottom: 18px;">
                <label for="stock" style="display: block; margin-bottom: 8px; font-weight: bold;">
                    Jumlah Stok
                </label>

                <input
                    type="number"
                    id="stock"
                    name="stock"
                    value="{{ old('stock', 0) }}"
                    min="0"
                    step="0.01"
                    required
                    style="width: 100%; padding: 11px; border: 1px solid #ddd; border-radius: 7px; box-sizing: border-box;"
                >
            </div>

            {{-- Stok minimum --}}
            <div style="margin-bottom: 18px;">
                <label for="min_stock" style="display: block; margin-bottom: 8px; font-weight: bold;">
                    Batas Minimum Stok
                </label>

                <input
                    type="number"
                    id="min_stock"
                    name="min_stock"
                    value="{{ old('min_stock', 10) }}"
                    min="0"
                    step="0.01"
                    required
                    style="width: 100%; padding: 11px; border: 1px solid #ddd; border-radius: 7px; box-sizing: border-box;"
                >
            </div>

            {{-- Harga per satuan --}}
            <div style="margin-bottom: 25px;">
                <label for="cost_per_unit" style="display: block; margin-bottom: 8px; font-weight: bold;">
                    Harga per Satuan (Rp)
                </label>

                <input
                    type="number"
                    id="cost_per_unit"
                    name="cost_per_unit"
                    value="{{ old('cost_per_unit', 0) }}"
                    min="0"
                    step="0.01"
                    required
                    style="width: 100%; padding: 11px; border: 1px solid #ddd; border-radius: 7px; box-sizing: border-box;"
                >

                <small style="color: #777;">
                    Masukkan harga untuk satu satuan bahan baku yang dipilih.
                </small>
            </div>

            {{-- Tombol --}}
            <div style="display: flex; gap: 10px;">
                <button
                    type="submit"
                    style="background: #eab308; color: #222; padding: 11px 18px; border: none; border-radius: 7px; font-weight: bold; cursor: pointer;"
                >
                    Simpan Bahan
                </button>

                <a
                    href="{{ route('ingredients.index') }}"
                    style="background: #e5e7eb; color: #333; padding: 11px 18px; border-radius: 7px; text-decoration: none;"
                >
                    Batal
                </a>
            </div>

        </div>
    </form>

</div>
@endsection

@extends('layouts.app')

@section('content')
<div class="container">

    <div style="margin-bottom: 20px;">
        <h2>Tambah Bahan Baku</h2>
        <p style="color: #777;">Masukkan informasi bahan baku yang akan digunakan dalam produk.</p>
    </div>

    {{-- Menampilkan pesan validasi --}}
    @if ($errors->any())
        <div style="background: #fee2e2; color: #991b1b; padding: 12px; border-radius: 8px; margin-bottom: 15px;">
            <strong>Periksa kembali data yang dimasukkan:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('ingredients.store') }}" method="POST">
        @csrf

        <div style="background: white; padding: 20px; border-radius: 10px; max-width: 650px;">

            {{-- Nama bahan --}}
            <div style="margin-bottom: 18px;">
                <label for="name" style="display: block; margin-bottom: 8px; font-weight: bold;">
                    Nama Bahan Baku
                </label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name') }}"
                    placeholder="Contoh: Pisang Kepok"
                    required
                    style="width: 100%; padding: 11px; border: 1px solid #ddd; border-radius: 7px; box-sizing: border-box;"
                >
            </div>

            {{-- Satuan --}}
            <div style="margin-bottom: 18px;">
                <label for="unit" style="display: block; margin-bottom: 8px; font-weight: bold;">
                    Satuan
                </label>

                <input
                    type="text"
                    id="unit"
                    name="unit"
                    value="{{ old('unit') }}"
                    placeholder="Contoh: gram, kg, pcs"
                    required
                    style="width: 100%; padding: 11px; border: 1px solid #ddd; border-radius: 7px; box-sizing: border-box;"
                >
            </div>

            {{-- Stok --}}
            <div style="margin-bottom: 18px;">
                <label for="stock" style="display: block; margin-bottom: 8px; font-weight: bold;">
                    Jumlah Stok
                </label>

                <input
                    type="number"
                    id="stock"
                    name="stock"
                    value="{{ old('stock', 0) }}"
                    min="0"
                    step="0.01"
                    required
                    style="width: 100%; padding: 11px; border: 1px solid #ddd; border-radius: 7px; box-sizing: border-box;"
                >
            </div>

            {{-- Stok minimum --}}
            <div style="margin-bottom: 18px;">
                <label for="min_stock" style="display: block; margin-bottom: 8px; font-weight: bold;">
                    Batas Minimum Stok
                </label>

                <input
                    type="number"
                    id="min_stock"
                    name="min_stock"
                    value="{{ old('min_stock', 10) }}"
                    min="0"
                    step="0.01"
                    required
                    style="width: 100%; padding: 11px; border: 1px solid #ddd; border-radius: 7px; box-sizing: border-box;"
                >
            </div>

            {{-- Harga per satuan --}}
            <div style="margin-bottom: 25px;">
                <label for="cost_per_unit" style="display: block; margin-bottom: 8px; font-weight: bold;">
                    Harga per Satuan (Rp)
                </label>

                <input
                    type="number"
                    id="cost_per_unit"
                    name="cost_per_unit"
                    value="{{ old('cost_per_unit', 0) }}"
                    min="0"
                    step="0.01"
                    required
                    style="width: 100%; padding: 11px; border: 1px solid #ddd; border-radius: 7px; box-sizing: border-box;"
                >

                <small style="color: #777;">
                    Masukkan harga untuk satu satuan bahan baku yang dipilih.
                </small>
            </div>

            {{-- Tombol --}}
            <div style="display: flex; gap: 10px;">
                <button
                    type="submit"
                    style="background: #eab308; color: #222; padding: 11px 18px; border: none; border-radius: 7px; font-weight: bold; cursor: pointer;"
                >
                    Simpan Bahan
                </button>

                <a
                    href="{{ route('ingredients.index') }}"
                    style="background: #e5e7eb; color: #333; padding: 11px 18px; border-radius: 7px; text-decoration: none;"
                >
                    Batal
                </a>
            </div>

        </div>
    </form>

</div>
@endsection
