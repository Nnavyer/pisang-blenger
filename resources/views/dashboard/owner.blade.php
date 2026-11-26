@extends('layouts.app')

@section('title', 'Dashboard Owner - Pisang Blenger')
@section('page-title', 'Dashboard Owner')

@section('content')
<div class="section wallet-card-section pt-1">
    <div class="wallet-card">
        <div class="balance">
            <div class="left">
                <span class="title">Total Omzet Hari Ini ({{ auth()->user()->name }})</span>
                <h1 class="total">Rp {{ number_format($todaySales, 0, ',', '.') }}</h1>
            </div>
            <div class="right">
                <a href="{{ route('users.create') }}" class="button" title="Tambah User">
                    <ion-icon name="person-add-outline"></ion-icon>
                </a>
            </div>
        </div>

        <div class="wallet-footer">
            <div class="item">
                <div class="text-danger fw-bold">Rp {{ number_format($todayHpp, 0, ',', '.') }}</div>
                <strong>Total HPP</strong>
            </div>
            <div class="item">
                <div class="text-success fw-bold">Rp {{ number_format($todayProfit, 0, ',', '.') }}</div>
                <strong>Estimasi Profit</strong>
            </div>
            <div class="item">
                <a href="{{ route('users.index') }}">
                    <div class="text-primary fw-bold">{{ $totalUsers }} Akun</div>
                    <strong>Kelola User</strong>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Peringatan Stok Menipis -->
<div class="section mt-3">
    <div class="section-heading">
        <h2 class="title">Peringatan Stok Bahan Baku</h2>
    </div>
    <div class="card">
        <div class="card-body">
            @forelse($lowStocks as $item)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                    <div>
                        <strong>{{ $item->name }}</strong>
                        <div class="text-muted small">Batas minimum: {{ $item->min_stock }} {{ $item->unit }}</div>
                    </div>
                    <span class="badge bg-danger">Sisa {{ $item->stock }} {{ $item->unit }}</span>
                </div>
            @empty
                <p class="text-success mb-0">Semua stok bahan baku dalam kondisi aman.</p>
            @endforelse
        </div>
    </div>
</div>

<!-- Transaksi Terbaru -->
<div class="section mt-3 mb-4">
    <div class="section-heading">
        <h2 class="title">Transaksi Terakhir</h2>
    </div>
    <div class="transactions">
        @forelse($recentTransactions as $trx)
            <div class="item">
                <div class="detail">
                    <div>
                        <strong>{{ $trx->invoice_code }}</strong>
                        <p>{{ $trx->channel->name }} • {{ $trx->paymentMethod->name }}</p>
                    </div>
                </div>
                <div class="right">
                    <div class="price">Rp {{ number_format($trx->total_amount, 0, ',', '.') }}</div>
                    <span class="badge {{ $trx->status == 'selesai' ? 'bg-success' : ($trx->status == 'diproses' ? 'bg-warning' : 'bg-danger') }}">
                        {{ ucfirst($trx->status) }}
                    </span>
                </div>
            </div>
        @empty
            <div class="card">
                <div class="card-body text-center text-muted">Belum ada transaksi tercatat.</div>
            </div>
        @endforelse
    </div>
</div>
@endsection