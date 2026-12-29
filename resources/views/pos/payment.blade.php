@extends('layouts.app')

@section('title', 'Pembayaran - Pisang Blenger')
@section('page-title', 'Pembayaran')

@section('content')
<div class="section">
    <div class="card">
        <div class="card-body text-center">
            <h3>Pembayaran Pesanan</h3>

            <p class="text-muted">
                Invoice: {{ $transaction->invoice_code }}
            </p>

            <h2 class="text-primary">
                Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}
            </h2>

            <p>Silakan lanjutkan pembayaran melalui Midtrans.</p>

            <button id="pay-button" class="btn btn-primary btn-block">
                Bayar Sekarang
            </button>

            <a href="{{ route('transactions.index') }}"
               class="btn btn-outline-secondary btn-block mt-2">
                Kembali ke Antrean
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script
    src="https://app.sandbox.midtrans.com/snap/snap.js"
    data-client-key="{{ config('services.midtrans.client_key') }}">
</script>

<script>
    document.getElementById('pay-button').addEventListener('click', function () {
        snap.pay(@json($transaction->snap_token), {
            onSuccess: function () {
                window.location.href = "{{ route('transactions.index') }}";
            },
            onPending: function () {
                window.location.href = "{{ route('transactions.index') }}";
            },
            onError: function () {
                alert('Pembayaran gagal. Silakan coba kembali.');
            },
            onClose: function () {
                alert('Popup pembayaran ditutup. Pembayaran belum dikonfirmasi.');
            }
        });
    });
</script>
@endpush
