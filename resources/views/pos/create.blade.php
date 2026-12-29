@extends('layouts.app')

@section('title', 'Kasir POS - Pisang Blenger')
@section('page-title', 'Kasir POS')

@section('header-left')
    <a href="{{ route('dashboard') }}" class="headerButton text-light">
        <ion-icon name="chevron-back-outline"></ion-icon>
    </a>
@endsection

@section('content')
<div class="section mb-5 pb-4">

    @if($errors->any())
        <div class="alert alert-danger mb-2" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <form action="{{ route('pos.store') }}" method="POST" id="posForm" enctype="multipart/form-data">
        @csrf

        <!-- 1. Detail Order: Kasir, Outlet, Channel & Metode Pembayaran -->

@if($activeShift)
    <div class="card mb-3">
        <div class="card-body">
            <h3 class="h6">Shift Kasir Aktif</h3>
            <p class="mb-1">Kasir: <strong>{{ $activeShift->cashier_name }}</strong></p>
            <p class="mb-1">Outlet: <strong>{{ $activeShift->outlet_name }}</strong></p>
            <p class="mb-0 text-muted">
                Dibuka: {{ $activeShift->opened_at->format('d/m/Y H:i') }}
            </p>
        </div>
    </div>

    <input type="hidden" name="cashier_name" value="{{ $activeShift->cashier_name }}">
    <input type="hidden" name="outlet_name" value="{{ $activeShift->outlet_name }}">

    <div class="section-heading">
        <h2 class="title">Detail Order</h2>
        <a href="{{ route('transactions.index') }}" class="link">Lihat Antrean</a>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="form-group basic">
                <div class="input-wrapper">
                    <label class="label" for="channel_id">Channel Penjualan</label>
                    <select class="form-control custom-select" name="channel_id" id="channel_id" required>
                        @foreach($channels as $channel)
                            <option value="{{ $channel->id }}" {{ old('channel_id') == $channel->id ? 'selected' : '' }}>
                                {{ $channel->name }} ({{ strtoupper($channel->type) }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="form-group basic">
                <div class="input-wrapper">
                    <label class="label" for="payment_method_id">Metode Pembayaran</label>
                    <select class="form-control custom-select" name="payment_method_id" id="payment_method_id" required>
                        @foreach($paymentMethods as $method)
                            <option value="{{ $method->id }}" {{ old('payment_method_id') == $method->id ? 'selected' : '' }}>
                                {{ $method->name }}
                            </option>
                        @endforeach
                    </select>
                    <div id="proofBox" style="display:none">
                        <label class="label mt-2">Foto Bukti Transfer (wajib)</label>
                        <input type="file" name="payment_proof" id="payment_proof" accept="image/*" class="form-control">
                    </div>
                </div>
            </div>

            <div class="form-group basic">
                <div class="input-wrapper">
                    <label class="label" for="notes">Catatan Pesanan (Opsional)</label>
                    <input type="text" class="form-control" name="notes" id="notes"
                           value="{{ old('notes') }}"
                           placeholder="Contoh: Ekstra keju, pisah saus...">
                </div>
            </div>
        </div>
    </div>
@else
    <div class="alert alert-warning">
        <strong>Shift kasir belum dibuka.</strong>
        <p class="mb-2">Buka shift terlebih dahulu sebelum membuat transaksi.</p>
        <a href="{{ route('cash-shifts.index') }}" class="btn btn-warning btn-sm">
            Buka Shift Kasir
        </a>
    </div>
@endif

        <!-- 2. Daftar Menu -->
        <div class="section-heading mt-3">
            <h2 class="title">Pilih Menu</h2>
        </div>
        <ul class="listview image-listview media inset">
            @foreach($menus as $menu)
                @php
                    $maxPortions = $menu->ingredients->map(function($ing) {
                        return $ing->pivot->quantity_needed > 0
                            ? floor($ing->stock / $ing->pivot->quantity_needed)
                            : 999;
                    })->min() ?? 0;
                @endphp
                <li>
                    <div class="item">
                        <div class="in">
                            <div>
                                <strong>{{ $menu->name }}</strong>
                                <div class="text-muted">
                                    Rp {{ number_format($menu->price, 0, ',', '.') }}
                                    @if(auth()->user()->isOwner())
                                        <span class="text-warning"> | HPP: Rp {{ number_format($menu->hpp, 0, ',', '.') }}</span>
                                    @endif
                                </div>
                                <small class="{{ $maxPortions <= 5 ? 'text-danger' : 'text-success' }}">
                                    Sisa kapasitas bahan: {{ $maxPortions }} porsi
                                </small>
                            </div>

                            <div class="d-flex align-items-center gap-1">
                                <button type="button" class="btn btn-sm btn-outline-secondary btn-minus" data-id="{{ $menu->id }}">-</button>
                                <input type="number"
                                       class="form-control form-control-sm text-center qty-input"
                                       style="width: 52px;"
                                       id="qty-{{ $menu->id }}"
                                       value="0"
                                       min="0"
                                       max="{{ $maxPortions }}"
                                       data-id="{{ $menu->id }}"
                                       data-price="{{ $menu->price }}"
                                       data-hpp="{{ $menu->hpp }}"
                                       readonly>
                                <button type="button" class="btn btn-sm btn-primary btn-plus" data-id="{{ $menu->id }}" {{ $maxPortions <= 0 ? 'disabled' : '' }}>+</button>
                            </div>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>

        <div id="selected-items-container"></div>

        <!-- 3. Ringkasan Kalkulasi Otomatis -->
        <div class="card mt-3">
            <div class="card-body">
                <div class="d-flex justify-content-between mb-1">
                    <span>Total Item:</span>
                    <strong id="display-total-qty">0 Porsi</strong>
                </div>
                @if(auth()->user()->isOwner())
                <div class="d-flex justify-content-between mb-1 text-muted">
                    <span>Estimasi Total HPP:</span>
                    <span id="display-total-hpp">Rp 0</span>
                </div>
                @endif
                <div class="d-flex justify-content-between border-top pt-2">
                    <span class="h5 mb-0">Total Harga Jual:</span>
                    <span class="h4 text-primary mb-0" id="display-total-price">Rp 0</span>
                </div>
            </div>
        </div>

        <div class="mt-3">
            <button type="submit" class="btn btn-primary btn-block btn-lg" id="btn-submit"
    {{ !$activeShift ? 'disabled' : 'disabled' }}>
                Proses Pesanan & Potong Stok
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        var method = document.getElementById('payment_method_id');
        function toggle() {
            var isTransfer = (method.options[method.selectedIndex]?.text || '').trim().toLowerCase() === 'transfer';
            document.getElementById('proofBox').style.display = isTransfer ? 'block' : 'none';
            document.getElementById('payment_proof').required = isTransfer;
        }
        method.addEventListener('change', toggle);
        toggle();
    })();
</script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const qtyInputs = document.querySelectorAll('.qty-input');
        const container = document.getElementById('selected-items-container');
        const btnSubmit = document.getElementById('btn-submit');

        function formatRupiah(angka) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(angka);
        }

        function recalculate() {
            let totalQty = 0;
            let totalPrice = 0;
            let totalHpp = 0;
            container.innerHTML = '';
            let itemIndex = 0;

            qtyInputs.forEach(input => {
                const qty = parseInt(input.value) || 0;
                const menuId = input.dataset.id;
                const price = parseFloat(input.dataset.price) || 0;
                const hpp = parseFloat(input.dataset.hpp) || 0;

                if (qty > 0) {
                    totalQty += qty;
                    totalPrice += (price * qty);
                    totalHpp += (hpp * qty);

                    container.innerHTML += `
                        <input type="hidden" name="items[${itemIndex}][menu_id]" value="${menuId}">
                        <input type="hidden" name="items[${itemIndex}][qty]" value="${qty}">
                    `;
                    itemIndex++;
                }
            });

            document.getElementById('display-total-qty').textContent = totalQty + ' Porsi';
            document.getElementById('display-total-price').textContent = formatRupiah(totalPrice);
            const hppEl = document.getElementById('display-total-hpp');
            if (hppEl) hppEl.textContent = formatRupiah(totalHpp);

            btnSubmit.disabled = totalQty === 0;
        }

        document.querySelectorAll('.btn-plus').forEach(btn => {
            btn.addEventListener('click', function () {
                const input = document.getElementById('qty-' + this.dataset.id);
                const max = parseInt(input.getAttribute('max'));
                let val = parseInt(input.value) || 0;
                if (val < max) {
                    input.value = val + 1;
                    recalculate();
                }
            });
        });

        document.querySelectorAll('.btn-minus').forEach(btn => {
            btn.addEventListener('click', function () {
                const input = document.getElementById('qty-' + this.dataset.id);
                let val = parseInt(input.value) || 0;
                if (val > 0) {
                    input.value = val - 1;
                    recalculate();
                }
            });
        });
    });
</script>
@endpush
