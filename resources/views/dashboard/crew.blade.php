@extends('layouts.app')

@section('title', 'Dashboard Crew - Pisang Blenger')
@section('page-title', 'Operasional Outlet')

@section('content')
<div class="section wallet-card-section pt-1">
    <div class="wallet-card">
        <div class="balance">
            <div class="left">
                <span class="title">Halo, {{ auth()->user()->name }} (Crew Outlet)</span>
                <h1 class="total">{{ $todayCount }} Transaksi</h1>
                <span class="text-muted small">Total pesanan masuk hari ini</span>
            </div>
        </div>
        <div class="wallet-footer">
            <div class="item">
                <div class="text-warning fw-bold">{{ $activeOrders }} Pesanan</div>
                <strong>Sedang Diproses</strong>
            </div>
            <div class="item">
                <div class="text-danger fw-bold">{{ $lowStocks->count() }} Bahan</div>
                <strong>Stok Menipis</strong>
            </div>
        </div>
    </div>
</div>

<div class="section mt-3 mb-4">
    <div class="section-heading">
        <h2 class="title">Status Bahan Baku Menipis</h2>
    </div>
    <div class="card">
        <div class="card-body">
            @forelse($lowStocks as $item)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                    <strong>{{ $item->name }}</strong>
                    <span class="badge bg-danger">Sisa {{ $item->stock }} {{ $item->unit }}</span>
                </div>
            @empty
                <p class="text-success mb-0">Stok bahan baku aman untuk operasional hari ini.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection