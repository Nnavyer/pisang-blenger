@extends('layouts.app')

@section('title', 'Channel & Pembayaran - Pisang Blenger POS')

@section('header-left')
    <a href="{{ route('dashboard') }}" class="headerButton">
        <ion-icon name="chevron-back-outline"></ion-icon>
    </a>
@endsection

@section('page-title', 'Channel & Pembayaran')

@section('content')
    {{-- Validasi Error Input --}}
    @if($errors->any())
        <div class="section">
            <div class="alert alert-danger alert-dismissible fade show mb-2" role="alert">
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
    @endif

    {{-- Form Pencarian Inline --}}
    <div class="section mb-2">
        <form method="GET" action="{{ route('master.channel-payment.index') }}" class="d-flex gap-2">
            <input type="text" name="search" class="form-control bg-white" placeholder="Cari channel atau metode bayar..." value="{{ $search }}">
            <button type="submit" class="btn btn-primary">
                <ion-icon name="search-outline"></ion-icon>
            </button>
            @if($search)
                <a href="{{ route('master.channel-payment.index') }}" class="btn btn-outline-secondary">Reset</a>
            @endif
        </form>
    </div>

    {{-- Tab Navigation --}}
    <div class="section">
        <div class="card">
            <div class="card-body p-1">
                <ul class="nav nav-tabs lined" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" data-bs-toggle="tab" href="#tabChannels" role="tab">
                            Channel Order ({{ $channels->count() }})
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#tabPayments" role="tab">
                            Metode Bayar ({{ $paymentMethods->count() }})
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    {{-- Tab Content --}}
    <div class="tab-content mt-2 mb-5">

        {{-- TAB 1: CHANNELS --}}
        <div class="tab-pane fade show active" id="tabChannels" role="tabpanel">
            <div class="section">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="section-title m-0">Daftar Channel Penjualan</div>
                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addChannelModal">
                        <ion-icon name="add-outline"></ion-icon> Tambah
                    </button>
                </div>

                <ul class="listview image-listview rounded">
                    @forelse($channels as $channel)
                        <li>
                            <div class="item">
                                <div class="icon-box {{ $channel->type == 'online' ? 'bg-info' : 'bg-warning' }}">
                                    <ion-icon name="{{ $channel->type == 'online' ? 'bicycle-outline' : 'storefront-outline' }}"></ion-icon>
                                </div>
                                <div class="in">
                                    <div>
                                        <strong>{{ $channel->name }}</strong>
                                        <div class="text-muted small">
                                            Tipe: <span class="text-uppercase">{{ $channel->type }}</span>
                                            •
                                            @if($channel->is_active)
                                                <span class="badge badge-success">Aktif</span>
                                            @else
                                                <span class="badge badge-secondary">Nonaktif</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="d-flex gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editChannelModal{{ $channel->id }}">
                                            <ion-icon name="create-outline"></ion-icon>
                                        </button>

                                        <form action="{{ route('channels.destroy', $channel->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus channel {{ $channel->name }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <ion-icon name="trash-outline"></ion-icon>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </li>

                        {{-- Action Sheet Edit Channel --}}
                        <div class="modal fade action-sheet" id="editChannelModal{{ $channel->id }}" tabindex="-1" role="dialog">
                            <div class="modal-dialog" role="document">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Edit Channel Order</h5>
                                    </div>
                                    <div class="modal-body">
                                        <div class="action-sheet-content">
                                            <form action="{{ route('channels.update', $channel->id) }}" method="POST">
                                                @csrf
                                                @method('PUT')
                                                <div class="form-group basic">
                                                    <label class="label">Nama Channel</label>
                                                    <input type="text" name="name" class="form-control" value="{{ $channel->name }}" required>
                                                </div>
                                                <div class="form-group basic">
                                                    <label class="label">Tipe Channel</label>
                                                    <select name="type" class="form-control custom-select" required>
                                                        <option value="offline" {{ $channel->type == 'offline' ? 'selected' : '' }}>Offline (Walk-in / Takeaway)</option>
                                                        <option value="online" {{ $channel->type == 'online' ? 'selected' : '' }}>Online (Ojol / Aplikasi)</option>
                                                    </select>
                                                </div>
                                                <div class="form-group basic d-flex justify-content-between align-items-center">
                                                    <label class="label m-0">Status Aktif (Tampil di Kasir)</label>
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input" type="checkbox" name="is_active" id="activeCh{{ $channel->id }}" {{ $channel->is_active ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="activeCh{{ $channel->id }}"></label>
                                                    </div>
                                                </div>
                                                <div class="form-group basic mt-2">
                                                    <button type="submit" class="btn btn-primary btn-block btn-lg">Simpan Perubahan</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <li>
                            <div class="item">
                                <div class="in text-muted text-center">Belum ada data channel order.</div>
                            </div>
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>

        {{-- TAB 2: PAYMENT METHODS --}}
        <div class="tab-pane fade" id="tabPayments" role="tabpanel">
            <div class="section">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="section-title m-0">Daftar Metode Pembayaran</div>
                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addPaymentModal">
                        <ion-icon name="add-outline"></ion-icon> Tambah
                    </button>
                </div>

                <ul class="listview image-listview rounded">
                    @forelse($paymentMethods as $payment)
                        <li>
                            <div class="item">
                                <div class="icon-box bg-success">
                                    <ion-icon name="wallet-outline"></ion-icon>
                                </div>
                                <div class="in">
                                    <div>
                                        <strong>{{ $payment->name }}</strong>
                                        <div class="text-muted small">
                                            @if($payment->is_active)
                                                <span class="badge badge-success">Aktif</span>
                                            @else
                                                <span class="badge badge-secondary">Nonaktif</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="d-flex gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editPaymentModal{{ $payment->id }}">
                                            <ion-icon name="create-outline"></ion-icon>
                                        </button>

                                        <form action="{{ route('payment-methods.destroy', $payment->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus metode {{ $payment->name }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <ion-icon name="trash-outline"></ion-icon>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </li>

                        {{-- Action Sheet Edit Payment Method --}}
                        <div class="modal fade action-sheet" id="editPaymentModal{{ $payment->id }}" tabindex="-1" role="dialog">
                            <div class="modal-dialog" role="document">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Edit Metode Pembayaran</h5>
                                    </div>
                                    <div class="modal-body">
                                        <div class="action-sheet-content">
                                            <form action="{{ route('payment-methods.update', $payment->id) }}" method="POST">
                                                @csrf
                                                @method('PUT')
                                                <div class="form-group basic">
                                                    <label class="label">Nama Metode Pembayaran</label>
                                                    <input type="text" name="name" class="form-control" value="{{ $payment->name }}" required>
                                                </div>
                                                <div class="form-group basic d-flex justify-content-between align-items-center">
                                                    <label class="label m-0">Status Aktif (Tampil di Kasir)</label>
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input" type="checkbox" name="is_active" id="activePay{{ $payment->id }}" {{ $payment->is_active ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="activePay{{ $payment->id }}"></label>
                                                    </div>
                                                </div>
                                                <div class="form-group basic mt-2">
                                                    <button type="submit" class="btn btn-primary btn-block btn-lg">Simpan Perubahan</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <li>
                            <div class="item">
                                <div class="in text-muted text-center">Belum ada data metode pembayaran.</div>
                            </div>
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>

    </div>

    {{-- Action Sheet Tambah Channel --}}
    <div class="modal fade action-sheet" id="addChannelModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Channel Order</h5>
                </div>
                <div class="modal-body">
                    <div class="action-sheet-content">
                        <form action="{{ route('channels.store') }}" method="POST">
                            @csrf
                            <div class="form-group basic">
                                <label class="label">Nama Channel</label>
                                <input type="text" name="name" class="form-control" placeholder="Contoh: ShopeeFood, GoFood, Takeaway" required>
                            </div>
                            <div class="form-group basic">
                                <label class="label">Tipe Channel</label>
                                <select name="type" class="form-control custom-select" required>
                                    <option value="offline">Offline (Walk-in / Takeaway)</option>
                                    <option value="online">Online (Ojol / Aplikasi)</option>
                                </select>
                            </div>
                            <div class="form-group basic d-flex justify-content-between align-items-center">
                                <label class="label m-0">Status Aktif</label>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="addChActive" checked>
                                    <label class="form-check-label" for="addChActive"></label>
                                </div>
                            </div>
                            <div class="form-group basic mt-2">
                                <button type="submit" class="btn btn-primary btn-block btn-lg">Simpan Channel</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Action Sheet Tambah Payment Method --}}
    <div class="modal fade action-sheet" id="addPaymentModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Metode Pembayaran</h5>
                </div>
                <div class="modal-body">
                    <div class="action-sheet-content">
                        <form action="{{ route('payment-methods.store') }}" method="POST">
                            @csrf
                            <div class="form-group basic">
                                <label class="label">Nama Metode Pembayaran</label>
                                <input type="text" name="name" class="form-control" placeholder="Contoh: Cash, QRIS, Debit BCA" required>
                            </div>
                            <div class="form-group basic d-flex justify-content-between align-items-center">
                                <label class="label m-0">Status Aktif</label>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="addPayActive" checked>
                                    <label class="form-check-label" for="addPayActive"></label>
                                </div>
                            </div>
                            <div class="form-group basic mt-2">
                                <button type="submit" class="btn btn-primary btn-block btn-lg">Simpan Metode Bayar</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection