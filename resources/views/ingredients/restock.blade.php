@extends('layouts.app')

@section('title', 'Restock - Pisang Blenger')
@section('page-title', 'Restock Bahan')

@section('header-left')
    <a href="{{ route('ingredients.index') }}" class="headerButton text-light">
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

            <h4 class="mb-1">{{ $ingredient->name }}</h4>
            <p class="text-muted mb-3">
                Stok saat ini:
                <strong>{{ \App\Support\Qty::format($ingredient->stock) }} {{ $ingredient->unit }}</strong>
                (minimum {{ \App\Support\Qty::format($ingredient->min_stock) }})
            </p>

            <form action="{{ route('ingredients.restock', $ingredient) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="form-group basic">
                    <label class="label">Foto Nota Pembelian (wajib)</label>
                    <input type="file" name="proof" accept="image/*" class="form-control" required>
                </div>
                <div class="form-group basic">
                    <label class="label">Jumlah Barang Masuk ({{ $ingredient->unit }})</label>
                    <input type="number" id="quantity" name="quantity" class="form-control" step="0.01" min="0.01"
                        value="{{ old('quantity') }}" required autofocus>
                </div>

                <p class="mt-2 mb-0">
                    Stok setelah restock:
                    <strong id="preview">{{ \App\Support\Qty::format($ingredient->stock) }}</strong> {{ $ingredient->unit }}
                </p>

                <div class="mt-3">
                    <button type="submit" class="btn btn-success btn-block">{{ auth()->user()->isOwner() ? 'Tambah Stok' : 'Ajukan Restock' }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Pratinjau stok setelah restock (hanya tampilan; perhitungan resmi dilakukan server).
    (function () {
        var current = {{ (float) $ingredient->stock }};
        var input = document.getElementById('quantity');
        var preview = document.getElementById('preview');
        input.addEventListener('input', function () {
            var qty = parseFloat(input.value);
            var total = isNaN(qty) ? current : current + qty;
            preview.textContent = (Math.round(total * 100) / 100).toLocaleString('id-ID');
        });
    })();
</script>
@endpush
