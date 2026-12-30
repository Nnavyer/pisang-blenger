@extends('layouts.app')

@section('title', 'Kirim Stok Baru - Pisang Blenger')
@section('page-title', 'Kirim Stok ke Outlet')

@section('header-left')
    <a href="{{ route('stock-transfers.index') }}" class="headerButton text-light">
        <ion-icon name="chevron-back-outline"></ion-icon>
    </a>
@endsection

@section('content')
<div class="section mb-5 pb-4">
    <form action="{{ route('stock-transfers.store') }}" method="POST" class="card">
        @csrf
        <div class="card-body">
            <div class="mb-3">
                <label class="form-label">Outlet Tujuan</label>
                <select name="outlet_id" class="form-control custom-select" required>
                    <option value="">-- Pilih Outlet Tujuan --</option>
                    @foreach($outlets as $outlet)
                        <option value="{{ $outlet->id }}" {{ old('outlet_id') == $outlet->id ? 'selected' : '' }}>
                            {{ $outlet->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="mb-2 d-flex justify-content-between align-items-center">
                <label class="form-label mb-0">Daftar Bahan yang Dikirim</label>
                <button type="button" id="add-item-btn" class="btn btn-sm btn-outline-primary">+ Tambah Bahan</button>
            </div>

            <div id="items-container">
                <div class="row g-2 mb-2 item-row">
                    <div class="col-7">
                        <select name="items[0][ingredient_id]" class="form-control custom-select" required>
                            <option value="">Pilih Bahan</option>
                            @foreach($ingredients as $ing)
                                <option value="{{ $ing->id }}">{{ $ing->name }} ({{ $ing->unit }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-4">
                        <input type="number" step="0.01" min="0.01" name="items[0][qty_sent]" class="form-control" placeholder="Qty" required>
                    </div>
                    <div class="col-1 d-flex align-items-center">
                        <button type="button" class="btn btn-sm btn-outline-danger remove-item-btn d-none">&times;</button>
                    </div>
                </div>
            </div>

            <div class="mb-3 mt-2">
                <label class="form-label">Catatan Pengiriman (opsional)</label>
                <textarea name="notes" class="form-control" rows="2" placeholder="Misal: Dikirim via kurir sore">{{ old('notes') }}</textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Kirim Stok Sekarang</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    let itemIndex = 1;
    const container = document.getElementById('items-container');
    const addBtn = document.getElementById('add-item-btn');

    function updateRemoveButtons() {
        const rows = container.querySelectorAll('.item-row');
        rows.forEach((row) => {
            const btn = row.querySelector('.remove-item-btn');
            if (rows.length > 1) {
                btn.classList.remove('d-none');
            } else {
                btn.classList.add('d-none');
            }
        });
    }

    addBtn.addEventListener('click', function () {
        const firstRow = container.querySelector('.item-row');
        const newRow = firstRow.cloneNode(true);

        newRow.querySelectorAll('select, input').forEach((el) => {
            el.value = '';
            el.name = el.name.replace(/\[\d+\]/, `[${itemIndex}]`);
        });

        container.appendChild(newRow);
        itemIndex++;
        updateRemoveButtons();
    });

    container.addEventListener('click', function (e) {
        if (e.target.classList.contains('remove-item-btn')) {
            e.target.closest('.item-row').remove();
            updateRemoveButtons();
        }
    });
</script>
@endpush