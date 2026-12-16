@extends('layouts.app')

@section('content')
<div class="container">

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <div>
            <h2>Manajemen Bahan Baku</h2>
            <p style="color: #777;">Kelola data bahan baku Pisang Blenger.</p>
        </div>

        <a href="{{ route('ingredients.create') }}"
           style="background: #eab308; color: #222; padding: 10px 16px; border-radius: 8px; text-decoration: none; font-weight: bold;">
            + Tambah Bahan
        </a>
    </div>

    {{-- Pesan berhasil --}}
    @if (session('success'))
        <div style="background: #dcfce7; color: #166534; padding: 12px; border-radius: 8px; margin-bottom: 15px;">
            {{ session('success') }}
        </div>
    @endif

    {{-- Pesan gagal --}}
    @if (session('error'))
        <div style="background: #fee2e2; color: #991b1b; padding: 12px; border-radius: 8px; margin-bottom: 15px;">
            {{ session('error') }}
        </div>
    @endif

    {{-- Pencarian --}}
    <form action="{{ route('ingredients.index') }}" method="GET" style="margin-bottom: 20px;">
        <input
            type="text"
            name="search"
            value="{{ $search }}"
            placeholder="Cari nama bahan baku..."
            style="padding: 10px; width: 250px; border: 1px solid #ddd; border-radius: 8px;"
        >

        <button type="submit"
                style="padding: 10px 16px; background: #333; color: white; border: none; border-radius: 8px;">
            Cari
        </button>

        <a href="{{ route('ingredients.index') }}"
           style="margin-left: 8px; color: #555;">
            Reset
        </a>
    </form>

    {{-- Tabel bahan baku --}}
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; background: white;">
            <thead>
                <tr style="background: #f3f4f6; text-align: left;">
                    <th style="padding: 12px;">No.</th>
                    <th style="padding: 12px;">Nama Bahan</th>
                    <th style="padding: 12px;">Satuan</th>
                    <th style="padding: 12px;">Stok</th>
                    <th style="padding: 12px;">Stok Minimum</th>
                    <th style="padding: 12px;">Harga per Satuan</th>
                    <th style="padding: 12px;">Status Stok</th>
                    <th style="padding: 12px;">Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($ingredients as $index => $ingredient)
                    <tr style="border-bottom: 1px solid #eee;">
                        <td style="padding: 12px;">
                            {{ $ingredients->firstItem() + $index }}
                        </td>

                        <td style="padding: 12px;">
                            {{ $ingredient->name }}
                        </td>

                        <td style="padding: 12px;">
                            {{ $ingredient->unit }}
                        </td>

                        <td style="padding: 12px;">
                            {{ number_format($ingredient->stock, 2, ',', '.') }}
                        </td>

                        <td style="padding: 12px;">
                            {{ number_format($ingredient->min_stock, 2, ',', '.') }}
                        </td>

                        <td style="padding: 12px;">
                            Rp{{ number_format($ingredient->cost_per_unit, 0, ',', '.') }}
                        </td>

                        <td style="padding: 12px;">
                            @if ($ingredient->stock <= $ingredient->min_stock)
                                <span style="background: #fee2e2; color: #991b1b; padding: 5px 8px; border-radius: 6px;">
                                    Stok Menipis
                                </span>
                            @else
                                <span style="background: #dcfce7; color: #166534; padding: 5px 8px; border-radius: 6px;">
                                    Aman
                                </span>
                            @endif
                        </td>

                        <td style="padding: 12px; white-space: nowrap;">
                            <a href="{{ route('ingredients.edit', $ingredient) }}"
                               style="color: #2563eb; text-decoration: none;">
                                Edit
                            </a>

                            <form action="{{ route('ingredients.destroy', $ingredient) }}"
                                  method="POST"
                                  style="display: inline;"
                                  onsubmit="return confirm('Yakin ingin menghapus bahan baku ini?')">
                                @csrf
                                @method('DELETE')

                                <button type="submit"
                                        style="background: none; border: none; color: #dc2626; cursor: pointer; margin-left: 8px;">
                                    Hapus
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="padding: 20px; text-align: center; color: #777;">
                            Belum ada data bahan baku.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Navigasi halaman --}}
    <div style="margin-top: 20px;">
        {{ $ingredients->links() }}
    </div>

</div>
@endsection
