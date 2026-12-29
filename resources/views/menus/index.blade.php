@extends('layouts.app')

@section('title', 'Data Menu - Pisang Blenger')
@section('page-title', 'Data Menu')

@section('content')
<div class="section mt-2">

    {{-- Pesan sukses --}}
    @if(session('success'))
        <div class="alert alert-success mb-2">
            {{ session('success') }}
        </div>
    @endif

    {{-- Judul dan tombol tambah --}}
    <div class="section-heading">
        <h2 class="title">Daftar Menu</h2>
        <a href="{{ route('menus.create') }}" class="btn btn-primary btn-sm">
            <ion-icon name="add-outline"></ion-icon>
            Tambah Menu
        </a>
    </div>

    {{-- Pencarian dan filter --}}
    <div class="card mb-2">
        <div class="card-body">
            <form action="{{ route('menus.index') }}" method="GET">
                <div class="form-group basic">
                    <label class="label">Cari Nama Menu</label>
                    <input
                        type="text"
                        name="search"
                        class="form-control"
                        placeholder="Masukkan nama menu..."
                        value="{{ $search }}"
                    >
                </div>

                <div class="form-group basic">
                    <label class="label">Kategori</label>
                    <select name="category" class="form-control">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $item)
                            <option value="{{ $item }}"
                                {{ $category == $item ? 'selected' : '' }}>
                                {{ $item }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mt-2 d-flex gap-1">
                    <button type="submit" class="btn btn-primary flex-fill">
                        <ion-icon name="search-outline"></ion-icon>
                        Cari
                    </button>
                    <a href="{{ route('menus.index') }}"
                       class="btn btn-secondary flex-fill">
                        Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- Daftar menu --}}
    @forelse($menus as $menu)
        @php
            $selisih = $menu->price - $menu->hpp;
        @endphp

        <div class="card mb-2">
            <div class="card-body">

                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h3 class="mb-1">{{ $menu->name }}</h3>
                        <span class="text-muted">
                            {{ $menu->category }}
                        </span>
                    </div>

                    @if($menu->is_available)
                        <span class="badge bg-success">Tersedia</span>
                    @else
                        <span class="badge bg-danger">Tidak Tersedia</span>
                    @endif
                </div>

                <div class="mt-2">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Harga Jual</span>
                        <strong>
                            Rp{{ \App\Support\Qty::format($menu->price) }}
                        </strong>
                    </div>

                    <div class="d-flex justify-content-between mt-1">
                        <span class="text-muted">HPP / Porsi</span>
                        <strong>
                            Rp{{ \App\Support\Qty::format($menu->hpp) }}
                        </strong>
                    </div>

                    <div class="d-flex justify-content-between mt-1">
                        <span class="text-muted">Selisih Harga - HPP</span>
                        <strong class="{{ $selisih >= 0 ? 'text-success' : 'text-danger' }}">
                            Rp{{ \App\Support\Qty::format($selisih) }}
                        </strong>
                    </div>
                </div>

                {{-- Daftar resep bahan baku --}}
                @if($menu->ingredients->count() > 0)
                    <div class="mt-2 pt-2 border-top">
                        <small class="text-muted d-block mb-1">Bahan Baku:</small>
                        @foreach($menu->ingredients as $ingredient)
                            <span class="badge bg-light text-dark border mb-1">
                                {{ $ingredient->name }} ({{ \App\Support\Qty::format($ingredient->pivot->quantity_needed) }} {{ $ingredient->unit ?? '' }})
                            </span>
                        @endforeach
                    </div>
                @endif

                <hr>

                <div class="d-flex justify-content-end gap-1">
                    <a href="{{ route('menus.edit', $menu->id) }}"
                       class="btn btn-warning btn-sm">
                        <ion-icon name="create-outline"></ion-icon>
                        Edit
                    </a>

                    <form action="{{ route('menus.destroy', $menu->id) }}"
                          method="POST"
                          onsubmit="return confirm('Yakin ingin menghapus menu ini?')">
                        @csrf
                        @method('DELETE')

                        <button type="submit" class="btn btn-danger btn-sm">
                            <ion-icon name="trash-outline"></ion-icon>
                            Hapus
                        </button>
                    </form>
                </div>

            </div>
        </div>
    @empty
        <div class="card">
            <div class="card-body text-center">
                <ion-icon name="fast-food-outline"
                          style="font-size: 48px;"
                          class="text-muted"></ion-icon>
                <h3 class="mt-2">Belum Ada Menu</h3>
                <p class="text-muted">
                    Belum ada data menu yang ditemukan.
                </p>
                <a href="{{ route('menus.create') }}"
                   class="btn btn-primary">
                    Tambah Menu
                </a>
            </div>
        </div>
    @endforelse

    {{-- Pagination --}}
    <div class="mt-2">
        {{ $menus->withQueryString()->links() }}
    </div>

</div>
@endsection