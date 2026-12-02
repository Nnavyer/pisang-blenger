@extends('layouts.app')

@section('title', 'Stock Opname - Pisang Blenger')
@section('page-title', 'Stock Opname')

@section('header-left')
    <a href="{{ route('dashboard') }}" class="headerButton text-light">
        <ion-icon name="chevron-back-outline"></ion-icon>
    </a>
@endsection

@section('content')
<div class="section mt-2 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-1">
        <div>
            <h3 class="mb-0">Opname Stok Akhir Shift</h3>
            <small class="text-muted">Tanggal: {{ \Carbon\Carbon::parse($today)->locale('id')->translatedFormat('d F Y') }}</small>
        </div>
        <a href="{{ route('stock-opnames.index') }}" class="btn btn-outline-secondary btn-sm">
            <ion-icon name="time-outline"></ion-icon> Riwayat
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="alert alert-info mb-2">
        Isi <strong>stok fisik</strong> hasil hitung langsung. Baris yang dikosongkan tidak diproses.
        Setelah disimpan, stok sistem otomatis disesuaikan dengan stok fisik.
    </div>

    <form action="{{ route('stock-opnames.store') }}" method="POST">
        @csrf
        <div class="card">
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Bahan</th>
                            <th class="text-end">Stok Sistem</th>
                            <th style="min-width: 130px">Stok Fisik</th>
                            <th class="text-end">Selisih</th>
                            <th style="min-width: 160px">Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ingredients as $ingredient)
                            <tr>
                                <td class="align-middle fw-bold">{{ $ingredient->name }}</td>
                                <td class="align-middle text-end">
                                    {{ \App\Support\Qty::format($ingredient->stock) }} {{ $ingredient->unit }}
                                </td>
                                <td class="align-middle">
                                    <input type="number" step="0.01" min="0" class="form-control form-control-sm physical"
                                        name="items[{{ $ingredient->id }}][physical_stock]"
                                        data-system="{{ (float) $ingredient->stock }}"
                                        value="{{ old('items.'.$ingredient->id.'.physical_stock') }}">
                                </td>
                                <td class="align-middle text-end fw-bold diff">–</td>
                                <td class="align-middle">
                                    <input type="text" maxlength="255" class="form-control form-control-sm"
                                        name="items[{{ $ingredient->id }}][note]"
                                        value="{{ old('items.'.$ingredient->id.'.note') }}"
                                        placeholder="opsional">
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">Belum ada data bahan baku.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3">
            <button type="submit" class="btn btn-primary btn-block"
                onclick="return confirm('Simpan hasil opname? Stok sistem akan disesuaikan dengan stok fisik.')">
                Simpan Hasil Opname
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    // Pratinjau selisih (fisik - sistem). Hanya tampilan; perhitungan resmi dilakukan server.
    document.querySelectorAll('input.physical').forEach(function (input) {
        var cell = input.closest('tr').querySelector('.diff');
        function update() {
            if (input.value === '') { cell.textContent = '–'; cell.className = 'align-middle text-end fw-bold diff'; return; }
            var diff = Math.round((parseFloat(input.value) - parseFloat(input.dataset.system)) * 100) / 100;
            cell.textContent = (diff > 0 ? '+' : '') + diff.toLocaleString('id-ID');
            cell.className = 'align-middle text-end fw-bold diff ' + (diff < 0 ? 'text-danger' : (diff > 0 ? 'text-success' : 'text-muted'));
        }
        input.addEventListener('input', update);
        update();
    });
</script>
@endpush
