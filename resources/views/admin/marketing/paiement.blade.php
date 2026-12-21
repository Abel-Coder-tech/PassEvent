@extends('layouts.app')

@section('title', 'Paiement pack marketing - PaxEvent')
@section('page-title', 'Paiement du pack')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.marketing.index') }}">Campagnes marketing</a></li>
    <li class="breadcrumb-item active" aria-current="page">Paiement</li>
@endsection

@section('content')
<div class="page-content">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <strong><i class="bi bi-megaphone me-1" style="color:var(--violet);"></i> Pack {{ strtoupper($achat->pack) }}</strong>
                </div>
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between py-2 border-bottom small">
                        <span class="text-muted">Type</span>
                        <span class="fw-semibold">{{ strtoupper($achat->type) }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom small">
                        <span class="text-muted">Crédits</span>
                        <span class="fw-semibold">{{ number_format($achat->quantite, 0, ',', ' ') }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-3">
                        <span class="fw-bold">Total à payer</span>
                        <strong class="h4 mb-0" style="color:var(--violet);">{{ number_format($achat->montant, 0, ',', ' ') }} F</strong>
                    </div>

                    <div id="paymentError" class="alert alert-danger py-2 small d-none"></div>

                    <button type="button" id="btnFedaPay" class="btn w-100 text-white" style="background:var(--violet);border-radius:10px;font-weight:700;padding:.8rem;">
                        <i class="bi bi-shield-lock me-2"></i> Payer {{ number_format($achat->montant, 0, ',', ' ') }} F
                    </button>
                    <p class="text-center text-muted mt-3 mb-0" style="font-size:.75rem;">
                        <i class="bi bi-lock me-1"></i> Paiement sécurisé par FedaPay
                    </p>
                    <div class="text-center mt-3">
                        <a href="{{ route('admin.marketing.index') }}" style="font-size:.85rem;color:var(--violet);text-decoration:none;">
                            <i class="bi bi-arrow-left me-1"></i> Annuler
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.fedapay.com/checkout.js?v=1.1.3"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const btn = document.getElementById('btnFedaPay');
    const errorDiv = document.getElementById('paymentError');
    const callbackUrl = '{{ route('marketing.callback') }}?reference={{ $achat->reference_paiement }}';

    if (typeof FedaPay === 'undefined') {
        errorDiv.textContent = 'Erreur de chargement du module de paiement. Actualisez la page.';
        errorDiv.classList.remove('d-none');
        return;
    }

    FedaPay.init(btn, {
        public_key: '{{ $publicKey }}',
        environment: '{{ $sandbox ? 'sandbox' : 'live' }}',
        transaction: {
            amount: {{ (int) ceil($achat->montant) }},
            description: 'Pack marketing {{ strtoupper($achat->pack) }}',
            external_id: '{{ $achat->reference_paiement }}',
            custom_metadata: { type: 'marketing', reference: '{{ $achat->reference_paiement }}' }
        },
        customer: { email: '{{ Auth::user()->email }}', firstname: '{{ addslashes(Auth::user()->nom) }}' },
        currency: { iso: 'XOF' },
        onComplete: function (data) {
            if (data.transaction && data.transaction.id) {
                window.location.href = callbackUrl + '&id=' + data.transaction.id + '&status=' + (data.transaction.status || 'approved');
            } else {
                errorDiv.textContent = 'Paiement annulé ou fermé.';
                errorDiv.classList.remove('d-none');
            }
        }
    });
});
</script>
@endsection
