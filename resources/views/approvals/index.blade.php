@extends('layouts.app')
@section('title', 'Persetujuan - Pisang Blenger')
@section('page-title', 'Persetujuan')

@section('content')
<div class="section mt-2 mb-4">
    @if($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif

    <h4>Bahan Baru</h4>
    @forelse($ingredients as $item)
        <div class="card mb-2"><div class="card-body">
            <strong>{{ $item->name }}</strong> ({{ $item->type }}, {{ $item->unit }})<br>
            <small>{{ $item->requester?->name }} • stok awal {{ \App\Support\Qty::format($item->stock) }} • {{ $item->approval_status }} {{ $item->reject_reason }}</small>
            @if($item->approval_status === 'menunggu' && auth()->user()->isOwner())
                <form method="POST" action="{{ route('approvals.ingredient', $item->id) }}">
                    @csrf @method('PATCH')
                    <input name="reason" class="form-control mb-1" placeholder="Alasan (jika ditolak)">
                    <button name="action" value="setuju" class="btn btn-sm btn-success">Setujui</button>
                    <button name="action" value="tolak" class="btn btn-sm btn-danger">Tolak</button>
                </form>
            @endif
        </div></div>
    @empty
        <p class="text-muted">Belum ada pengajuan.</p>
    @endforelse

    <h4 class="mt-3">Restock</h4>
    @forelse($restocks as $r)
        <div class="card mb-2"><div class="card-body">
            <strong>{{ $r->ingredient?->name }}</strong> +{{ \App\Support\Qty::format($r->quantity) }} {{ $r->ingredient?->unit }}
            <a href="{{ route('approvals.nota', $r) }}" target="_blank">Lihat nota</a><br>
            <small>{{ $r->user->name }}, {{ $r->created_at->format('d M Y H:i') }} • {{ $r->status }}
                @if($r->reviewer) oleh {{ $r->reviewer->name }} @endif
                @if($r->approved_quantity) (diterima {{ \App\Support\Qty::format($r->approved_quantity) }}) @endif
                {{ $r->reject_reason }}</small>
            @if($r->status === 'menunggu' && auth()->user()->isOwner())
                <form method="POST" action="{{ route('approvals.restock', $r) }}">
                    @csrf @method('PATCH')
                    <input type="number" step="0.01" name="quantity" value="{{ $r->quantity }}" class="form-control mb-1">
                    <input name="reason" class="form-control mb-1" placeholder="Alasan (jika ditolak)">
                    <button name="action" value="setuju" class="btn btn-sm btn-success">Setujui</button>
                    <button name="action" value="tolak" class="btn btn-sm btn-danger">Tolak</button>
                </form>
            @endif
        </div></div>
    @empty
        <p class="text-muted">Belum ada pengajuan.</p>
    @endforelse
    {{ $restocks->links() }}
</div>
@endsection
