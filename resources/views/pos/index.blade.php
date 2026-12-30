@extends('layouts.app')

@section('title', 'Riwayat Transaksi - Pisang Blenger')
@section('page-title', 'Riwayat Transaksi')

@section('header-left')
    <a href="{{ route('dashboard') }}" class="headerButton text-light">
        <ion-icon name="chevron-back-outline"></ion-icon>
    </a>
@endsection

@section('content')
<div class="section mb-5 pb-4">

{{-- 
    <a href="{{ route('pos.create') }}" class="btn btn-primary btn-block mb-2">
        + Input Pesanan Kasir Baru
    </a> --}}

    <!-- Search, Filter & Sorting -->
    <form method="GET" action="{{ route('transactions.index') }}" class="card mb-2">
        <div class="card-body">
            <div class="row g-2">
                <div class="col-12">
                    <input type="text" name="search" class="form-control" placeholder="Cari invoice (PB-...) atau nama menu..." value="{{ request('search') }}">
                </div>
                <div class="col-6">
                    <select name="channel_id" class="form-control custom-select">
                        <option value="">Semua Channel</option>
                        @foreach($channels as $ch)
                            <option value="{{ $ch->id }}" {{ request('channel_id') == $ch->id ? 'selected' : '' }}>{{ $ch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6">
                    <select name="payment_method_id" class="form-control custom-select">
                        <option value="">Semua Pembayaran</option>
                        @foreach($paymentMethods as $pm)
                            <option value="{{ $pm->id }}" {{ request('payment_method_id') == $pm->id ? 'selected' : '' }}>{{ $pm->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6">
                    <input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}" title="Dari Tanggal">
                </div>
                <div class="col-6">
                    <input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}" title="Sampai Tanggal">
                </div>
                <div class="col-6">
                    <select name="status" class="form-control custom-select">
                        <option value="">Semua Status</option>
                        <option value="diproses" {{ request('status') == 'diproses' ? 'selected' : '' }}>Diproses</option>
                        <option value="selesai" {{ request('status') == 'selesai' ? 'selected' : '' }}>Selesai</option>
                        <option value="dibatalkan" {{ request('status') == 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
                    </select>
                </div>
                <div class="col-6">
                    <select name="sort" class="form-control custom-select">
                        <option value="latest" {{ request('sort') == 'latest' ? 'selected' : '' }}>Urut: Terbaru</option>
                        <option value="oldest" {{ request('sort') == 'oldest' ? 'selected' : '' }}>Urut: Terlama</option>
                        <option value="highest" {{ request('sort') == 'highest' ? 'selected' : '' }}>Nominal Tertinggi</option>
                        <option value="lowest" {{ request('sort') == 'lowest' ? 'selected' : '' }}>Nominal Terendah</option>
                    </select>
                </div>
                <div class="col-8">
                    <button type="submit" class="btn btn-primary btn-sm btn-block">Terapkan Filter</button>
                </div>
                <div class="col-4">
                    <a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary btn-sm btn-block">Reset</a>
                </div>
            </div>
        </div>
    </form>

    <!-- Daftar Transaksi -->
    <div class="transactions">
        @forelse($transactions as $trx)
            @php
                $isMidtrans = strtolower(trim($trx->paymentMethod?->name ?? '')) === 'pembayaran lainnya';
                $canCancel = !($isMidtrans && $trx->payment_status === 'paid');
            @endphp
            <div class="card mb-2">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <strong>{{ $trx->invoice_code }}</strong>
                            <div class="text-muted small">
                                {{ $trx->created_at->format('d M Y, H:i') }} • {{ $trx->channel->name }} ({{ $trx->paymentMethod->name }})
                            </div>
                            <div class="text-muted small">
                                Kasir: <strong>{{ $trx->cashier_name ?? $trx->user?->name ?? '-' }}</strong> • {{ $trx->outlet_name ?? '-' }}
                            </div>
                        </div>
                        <div class="text-end d-flex flex-column align-items-end gap-1">
                            @if($trx->status === 'diproses')
                                <span class="badge bg-warning text-dark">Diproses</span>
                            @elseif($trx->status === 'selesai')
                                <span class="badge bg-success">Selesai</span>
                            @else
                                <span class="badge bg-danger">Dibatalkan</span>
                            @endif

                            @if($trx->payment_status === 'paid')
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Lunas</span>
                            @elseif($trx->payment_status === 'pending')
                                <span class="badge bg-secondary">Menunggu Bayar</span>
                            @endif
                        </div>
                    </div>

                    <ul class="list-unstyled mt-2 mb-2 border-top border-bottom py-1 small">
                        @foreach($trx->details as $detail)
                            <li class="d-flex justify-content-between">
                                <span>{{ $detail->qty }}x {{ $detail->menu->name }}</span>
                                <span>Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <span class="text-muted small">Total:</span>
                            <strong class="text-primary">Rp {{ number_format($trx->total_amount, 0, ',', '.') }}</strong>
                            @if(auth()->user()->isOwner())
                                <div class="text-muted small">
                                    HPP: Rp {{ number_format($trx->total_hpp, 0, ',', '.') }} |
                                    Profit: <span class="text-success">Rp {{ number_format($trx->total_amount - $trx->total_hpp, 0, ',', '.') }}</span>
                                </div>
                            @endif
                        </div>

                        <div class="d-flex gap-1 align-items-center">
                            <a href="{{ route('transactions.receipt', $trx) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                <ion-icon name="print-outline"></ion-icon> Struk
                            </a>

                            @if($trx->status === 'diproses')
                                @if($trx->payment_status === 'pending' && $isMidtrans)
                                    <a href="{{ route('midtrans.create', $trx) }}" class="btn btn-sm btn-primary">
                                        Bayar
                                    </a>
                                @endif

                                @if($trx->payment_status === 'paid')
                                    <form action="{{ route('transactions.updateStatus', $trx) }}" method="POST"
                                          onsubmit="if(!confirm('Tandai pesanan ini selesai?')) return false; this.querySelector('button').disabled = true;">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="selesai">
                                        <button type="submit" class="btn btn-sm btn-success">Selesai</button>
                                    </form>
                                @endif

                                @if($canCancel)
                                    <form action="{{ route('transactions.updateStatus', $trx) }}" method="POST"
                                          onsubmit="if(!confirm('Batalkan pesanan? Stok akan dikembalikan.')) return false; this.querySelector('button').disabled = true;">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="dibatalkan">
                                        <button type="submit" class="btn btn-sm btn-danger">Batalkan</button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center text-muted py-4">Tidak ada data transaksi yang sesuai filter.</div>
        @endforelse
    </div>

    <div class="mt-2">
        {{ $transactions->links() }}
    </div>
</div>
@endsection