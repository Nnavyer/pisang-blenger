{{-- Form bersama untuk Tambah & Edit bahan baku.
     Variabel: $ingredient, $units, $action, $method (POST/PUT), $submitLabel --}}
@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ $action }}" method="POST">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="form-group basic">
        <label class="label">Nama Bahan</label>
        <input type="text" name="name" class="form-control" value="{{ old('name', $ingredient->name) }}"
            placeholder="Contoh: Pisang Kepok" required>
    </div>

    <div class="form-group basic">
        <label class="label">Jenis Bahan</label>
        <select name="type" class="form-select" required>
            <option value="utama" {{ old('type', $ingredient->type ?? 'utama') === 'utama' ? 'selected' : '' }}>
                Bahan Utama
            </option>
            <option value="pelengkap" {{ old('type', $ingredient->type) === 'pelengkap' ? 'selected' : '' }}>
                Bahan Pelengkap
            </option>
        </select>
        <small class="text-muted">Bahan utama tidak dapat dihapus dari sistem.</small>
    </div>

    <div class="form-group basic">
        <label class="label">Satuan</label>
        <select name="unit" class="form-select" required>
            @foreach ($units as $unit)
                <option value="{{ $unit }}" {{ old('unit', $ingredient->unit) == $unit ? 'selected' : '' }}>{{ $unit }}</option>
            @endforeach
        </select>
    </div>

    @if ($ingredient->exists)
        <div class="form-group basic">
            <label class="label">Stok Saat Ini</label>
            <input type="text" class="form-control"
                value="{{ \App\Support\Qty::format($ingredient->stock) }} {{ $ingredient->unit }}" disabled>
            <small class="text-muted">Stok diubah lewat menu Restock atau Stock Opname, bukan dari form ini.</small>
        </div>
    @else
        <div class="form-group basic">
            <label class="label">Stok Awal</label>
            <input type="number" name="stock" class="form-control" step="0.01" min="0"
                value="{{ old('stock', $ingredient->stock) }}" required>
        </div>
    @endif

    <div class="form-group basic">
        <label class="label">Batas Minimum Stok (peringatan menipis)</label>
        <input type="number" name="min_stock" class="form-control" step="0.01" min="0"
            value="{{ old('min_stock', $ingredient->min_stock) }}" required>
    </div>

    <div class="form-group basic">
        <label class="label">Modal per Satuan (Rp)</label>
        <input type="number" name="cost_per_unit" class="form-control" step="0.01" min="0"
            value="{{ old('cost_per_unit', $ingredient->cost_per_unit) }}" required>
        <small class="text-muted">Dipakai untuk menghitung HPP menu.</small>
    </div>

    <div class="form-group basic">
        <label class="label">Tanggal Kedaluwarsa (Opsional)</label>
        <input type="date" name="expired_date" class="form-control"
            value="{{ old('expired_date', $ingredient->expired_date?->format('Y-m-d')) }}">
        <small class="text-muted">Akan ditandai merah otomatis jika sisa ≤ 7 hari.</small>
    </div>

    <div class="mt-3">
        <button type="submit" class="btn btn-primary btn-block">{{ $submitLabel }}</button>
    </div>
</form>