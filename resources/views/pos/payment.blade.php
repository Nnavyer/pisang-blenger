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

            <form id="local-confirm-form"
                  action="{{ route('midtrans.confirmLocal', $transaction) }}"
                  method="POST"
                  class="d-none">
                @csrf
                <input type="hidden" name="payment_type" id="local-payment-type">
                <input type="hidden" name="transaction_id" id="local-transaction-id">
            </form>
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
            onSuccess: function (result) {
                @if(app()->environment('local'))
                    document.getElementById('local-payment-type').value = result.payment_type || '';
                    document.getElementById('local-transaction-id').value = result.transaction_id || '';
                    document.getElementById('local-confirm-form').submit();
                @else
                    window.location.href = "{{ route('transactions.index') }}";
                @endif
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