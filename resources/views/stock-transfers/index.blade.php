@extends('layouts.app')

@section('title', 'Pengiriman Stok - Pisang Blenger')
@section('page-title', auth()->user()->isOwner() ? 'Kirim Stok' : 'Terima Stok')

@section('header-left')
    <a href="{{ route('dashboard') }}" class="headerButton text-light">
        <ion-icon name="chevron-back-outline"></ion-icon>
    </a>
@endsection

@section('content')
<div class="section mb-5 pb-4">
    @if(auth()->user()->isOwner())
        <a href="{{ route('stock-transfers.create') }}" class="btn btn-primary btn-block mb-2">
            + Kirim Stok ke Outlet
        </a>
    @endif

    <!-- Filter -->
    <form method="GET" action="{{ route('stock-transfers.index') }}" class="card mb-2">
        <div class="card-body">
            <div class="row g-2">
                <div class="{{ auth()->user()->isOwner() ? 'col-6' : 'col-12' }}">
                    <select name="status" class="form-control custom-select">
                        <option value="">Semua Status</option>
                        <option value="dikirim" {{ request('status') === 'dikirim' ? 'selected' : '' }}>Dikirim (Menunggu)</option>
                        <option value="diterima" {{ request('status') === 'diterima' ? 'selected' : '' }}>Diterima</option>
                        <option value="bermasalah" {{ request('status') === 'bermasalah' ? 'selected' : '' }}>Bermasalah / Selisih</option>
                        <option value="dibatalkan" {{ request('status') === 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
                    </select>
                </div>

                @if(auth()->user()->isOwner())
                    <div class="col-6">
                        <select name="outlet_id" class="form-control custom-select">
                            <option value="">Semua Outlet</option>
                            @foreach($outlets as $outlet)
                                <option value="{{ $outlet->id }}" {{ request('outlet_id') == $outlet->id ? 'selected' : '' }}>
                                    {{ $outlet->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="col-8">
                    <button type="submit" class="btn btn-primary btn-sm btn-block">Terapkan Filter</button>
                </div>
                <div class="col-4">
                    <a href="{{ route('stock-transfers.index') }}" class="btn btn-outline-secondary btn-sm btn-block">Reset</a>
                </div>
            </div>
        </div>
    </form>

    <!-- Daftar Pengiriman -->
    @forelse($transfers as $transfer)
        <div class="card mb-2">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <strong>{{ $transfer->transfer_code }}</strong>
                        <div class="text-muted small">
                            Tujuan: <strong>{{ $transfer->outlet?->name ?? '-' }}</strong>
                        </div>
                        <div class="text-muted small">
                            Dikirim: {{ $transfer->sent_at?->format('d M Y, H:i') }} oleh {{ $transfer->sender?->name ?? '-' }}
                        </div>
                        @if($transfer->received_at)
                            <div class="text-success small">
                                Diterima: {{ $transfer->received_at->format('d M Y, H:i') }} oleh {{ $transfer->receiver?->name ?? '-' }}
                            </div>
                        @endif
                    </div>
                    <div>
                        @if($transfer->status === 'dikirim')
                            <span class="badge bg-warning text-dark">Dikirim</span>
                        @elseif($transfer->status === 'diterima')
                            <span class="badge bg-success">Diterima</span>
                        @elseif($transfer->status === 'bermasalah')
                            <span class="badge bg-danger">Bermasalah</span>
                        @else
                            <span class="badge bg-secondary">Dibatalkan</span>
                        @endif
                    </div>
                </div>

                <ul class="list-unstyled mt-2 mb-2 border-top border-bottom py-1 small">
                    @foreach($transfer->items as $item)
                        <li class="d-flex justify-content-between">
                            <span>{{ $item->ingredient?->name ?? '-' }}</span>
                            <span>
                                Kirim: <strong>{{ \App\Support\Qty::format($item->qty_sent) }} {{ $item->ingredient?->unit }}</strong>
                                @if(!is_null($item->qty_received))
                                    | Terima: <strong class="{{ (float) $item->qty_received < (float) $item->qty_sent ? 'text-danger' : 'text-success' }}">
                                        {{ \App\Support\Qty::format($item->qty_received) }} {{ $item->ingredient?->unit }}
                                    </strong>
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ul>

                @if($transfer->notes)
                    <div class="small text-muted mb-1">
                        <strong>Catatan Owner:</strong> {{ $transfer->notes }}
                    </div>
                @endif
                @if($transfer->receive_notes)
                    <div class="small text-muted mb-2">
                        <strong>Catatan Crew:</strong> {{ $transfer->receive_notes }}
                    </div>
                @endif

                <div class="d-flex justify-content-end gap-1 mt-2">
                    @if(auth()->user()->isOwner() && $transfer->status === 'dikirim')
                        <form action="{{ route('stock-transfers.cancel', $transfer) }}" method="POST"
                              onsubmit="return confirm('Batalkan pengiriman {{ $transfer->transfer_code }}?')">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-sm btn-outline-danger">Batalkan</button>
                        </form>
                    @endif

                    @if(!auth()->user()->isOwner() && $transfer->status === 'dikirim')
                        <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#receiveModal{{ $transfer->id }}">
                            Konfirmasi Terima
                        </button>
                    @endif
                </div>
            </div>
        </div>

        @if(!auth()->user()->isOwner() && $transfer->status === 'dikirim')
            <!-- Modal Konfirmasi Terima Crew -->
            <div class="modal fade" id="receiveModal{{ $transfer->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <form action="{{ route('stock-transfers.receive', $transfer) }}" method="POST">
                            @csrf
                            <div class="modal-header">
                                <h5 class="modal-title">Konfirmasi Terima {{ $transfer->transfer_code }}</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <p class="small text-muted mb-2">
                                    Sesuaikan jumlah aktual yang diterima jika ada selisih/kerusakan.
                                </p>
                                @foreach($transfer->items as $item)
                                    <div class="mb-2">
                                        <label class="form-label small mb-1">
                                            {{ $item->ingredient?->name }} (Dikirim: {{ \App\Support\Qty::format($item->qty_sent) }} {{ $item->ingredient?->unit }})
                                        </label>
                                        <input type="number" step="0.01" min="0"
                                               name="items[{{ $item->id }}][qty_received]"
                                               value="{{ $item->qty_sent }}"
                                               class="form-control" required>
                                    </div>
                                @endforeach

                                <div class="mt-2">
                                    <label class="form-label small mb-1">Catatan Penerimaan (opsional)</label>
                                    <textarea name="receive_notes" class="form-control" rows="2" placeholder="Misal: 1 box penyok atau kurang 2 pcs"></textarea>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-success btn-sm">Simpan & Konfirmasi</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    @empty
        <div class="card">
            <div class="card-body text-center text-muted py-4">
                Belum ada data pengiriman stok.
            </div>
        </div>
    @endforelse

    <div class="mt-2">
        {{ $transfers->links() }}
    </div>
</div>
@endsection