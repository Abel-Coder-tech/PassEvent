@extends('layouts.app')

@section('title', 'Paiement QR codes - Billetterie')
@section('page-title', $estDemande ? 'Paiement de votre demande' : 'Paiement de votre commande')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.lots-physiques.index') }}">Vente physique</a></li>
    <li class="breadcrumb-item active" aria-current="page">Paiement</li>
@endsection

@section('content')
<div class="page-content">
    <div class="container px-recap-container">
        <div class="row g-4 justify-content-center">

            {{-- Étapes : colonne de gauche --}}
            <div class="col-12 col-lg-3">
                <div class="steps-side">
                    <h6 class="steps-side-titre"><i class="bi bi-list-check me-2"></i>Étapes</h6>
                    <div class="px-etapes">
                        <div class="px-etape done"><span class="px-etape-dot"><i class="bi bi-check-lg"></i></span><span>Événement</span></div>
                        <div class="px-etape done"><span class="px-etape-dot"><i class="bi bi-check-lg"></i></span><span>Quantités</span></div>
                        <div class="px-etape done"><span class="px-etape-dot"><i class="bi bi-check-lg"></i></span><span>Template</span></div>
                        <div class="px-etape active"><span class="px-etape-dot">4</span><span>Récapitulatif</span></div>
                    </div>
                </div>
            </div>

            {{-- Récapitulatif --}}
            <div class="col-12 col-md-8 col-lg-8">
            @if(session('error'))
            <div class="alert alert-danger py-2 mb-3" style="font-size:.85rem;border-radius:10px;">
                <i class="bi bi-exclamation-circle me-1"></i> {{ session('error') }}
            </div>
            @endif

            <div class="cmd-carte">
                <div class="cmd-entete" @if($imageUrl) style="background-image:linear-gradient(180deg,rgba(33,28,49,.15),rgba(33,28,49,.85)),url('{{ $imageUrl }}');" @endif>
                    <div class="cmd-kicker">Récapitulatif</div>
                    <h1 class="cmd-titre">{{ $evenementTitre }}</h1>
                </div>
                <div class="cmd-corps">
                    @foreach($lots as $lot)
                    @php $valeur = round((float) $lot->montant_commission * 100 / max(0.01, (float) $lot->commission_pourcentage), 0); @endphp
                    <div class="cmd-ligne">
                        <span>{{ $lot->quantite }} × {{ $lot->tarif?->nom ?? 'Standard' }}</span>
                        <strong>{{ number_format($valeur, 0, ',', ' ') }} FCFA</strong>
                    </div>
                    @endforeach

                    <div class="cmd-ligne">
                        <span>Commission PaxEvent ({{ number_format($lots->first()->commission_pourcentage, 2, ',', ' ') }} %)</span>
                        <strong>{{ number_format($lots->sum('montant_commission'), 0, ',', ' ') }} FCFA</strong>
                    </div>
                    @php
                        $tranches = collect($lots->first()->commission_tranches ?? [])
                            ->map(fn ($t) => rtrim(rtrim(number_format((float) $t['taux'], 2, ',', ''), '0'), ',').' % × '.$t['quantite'])
                            ->implode(' + ');
                    @endphp
                    @if($tranches !== '')
                    <div class="cmd-ligne small text-muted">
                        <span>{{ $tranches }}</span>
                    </div>
                    @endif
                    @if($lots->sum('montant_impression') > 0)
                    <div class="cmd-ligne">
                        <span>Impression</span>
                        <strong>{{ number_format($lots->sum('montant_impression'), 0, ',', ' ') }} FCFA</strong>
                    </div>
                    @endif

                    <div class="cmd-total">
                        <span>Total</span>
                        <strong>{{ number_format($total, 0, ',', ' ') }} FCFA</strong>
                    </div>

                    <p class="cmd-envoi">
                        <i class="bi bi-envelope me-2"></i>
                        Les {{ $nombreBillets }} billets seront envoyés à <strong>{{ $lots->first()->email_reception }}</strong>
                    </p>

                    <div id="paymentError" class="mt-3 text-center" style="display:none;color:var(--danger);font-size:.85rem;"></div>

                    <button type="button" id="btnFedaPay" class="show-btn-payer">
                        <i class="bi bi-shield-lock me-2"></i> Payer {{ number_format($total, 0, ',', ' ') }} FCFA
                    </button>

                    <div class="d-flex align-items-center justify-content-center gap-2 mt-3">
                        <small class="text-muted" style="font-size:.75rem;">Paiement sécurisé par</small>
                        <strong style="color:#542680;font-size:.9rem;">FedaPay</strong>
                    </div>
                    @if($lots->first()->commission_provisoire)
                    <div class="text-center mt-2" style="font-size:.78rem;color:#999;">
                        <i class="bi bi-info-circle me-1"></i> Taux de 2 % provisoire, confirmé à la clôture de l'événement.
                    </div>
                    @endif

                    <div class="text-center mt-3">
                        <a href="{{ route('admin.lots-physiques.index') }}" style="color:#542680;font-size:.85rem;font-weight:600;text-decoration:none;">
                            <i class="bi bi-arrow-left me-1"></i> Modifier ma commande
                        </a>
                    </div>
                </div>
            </div>
            </div>
        </div>
    </div>

    <style>
    .cmd-carte{background:#fff;border-radius:18px;overflow:hidden;box-shadow:0 6px 24px rgba(33,28,49,.08)}
    .cmd-entete{min-height:200px;display:flex;flex-direction:column;justify-content:flex-end;padding:1.25rem 1.5rem;background:linear-gradient(135deg,#542680,#9972B0);background-size:cover;background-position:center;color:#fff}
    .cmd-kicker{font-size:.72rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;opacity:.85}
    .cmd-titre{font-size:1.6rem;font-weight:800;margin:.2rem 0 0;color:#fff}
    .cmd-corps{padding:1.25rem 1.5rem 1.5rem}
    .cmd-infos{color:#6b6474;font-size:.92rem;margin-bottom:.9rem}
    .cmd-ligne{display:flex;justify-content:space-between;gap:1rem;padding:.35rem 0;font-size:.95rem;color:#211C31}
    .cmd-total{display:flex;justify-content:space-between;align-items:baseline;border-top:2px dashed #ddd6e3;margin-top:.8rem;padding-top:1rem;font-weight:700;color:#211C31}
    .cmd-total strong{font-size:1.9rem;font-weight:800}
    .cmd-envoi{font-size:.88rem;color:#4a4453;margin:.6rem 0 1.2rem}
    .show-btn-payer{width:100%;border:0;border-radius:12px;padding:.95rem;background:#542680;color:#fff;font-weight:700;font-size:1rem}
    .show-btn-payer:hover{background:#45206a}
    .px-recap-container{max-width:1000px}
    .steps-side{background:#fff;border-radius:16px;padding:1.1rem;box-shadow:0 6px 24px rgba(33,28,49,.06);position:sticky;top:1rem}
    .steps-side-titre{font-size:.85rem;font-weight:800;color:var(--sombre);margin-bottom:.9rem}
    .steps-side-retour{display:block;margin-top:1rem;font-size:.82rem;color:#542680;text-decoration:none;font-weight:600}
    .px-etapes{display:flex;flex-direction:column;gap:.35rem}
    .px-etape{display:flex;align-items:center;gap:.7rem;padding:.5rem .6rem;border-radius:10px;font-size:.85rem;color:var(--gris)}
    .px-etape-dot{width:26px;height:26px;border-radius:50%;display:grid;place-items:center;background:var(--gris-clair);color:var(--gris);font-size:.75rem;font-weight:800;flex-shrink:0}
    .px-etape.done{color:var(--vert);font-weight:600}
    .px-etape.done .px-etape-dot{background:var(--vert);color:#fff}
    .px-etape.active{background:rgba(123,63,160,.08);color:var(--violet);font-weight:700}
    .px-etape.active .px-etape-dot{background:var(--violet);color:#fff}
    </style>
</div>
@endsection

@section('scripts')
<script src="https://cdn.fedapay.com/checkout.js?v=1.1.3"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const btn = document.getElementById('btnFedaPay');
    const errorDiv = document.getElementById('paymentError');
    const callbackUrl = '{{ route('paiement.callback') }}?source=lot_physique&reference={{ $reference }}';

    if (!btn) return;

    function afficherErreur(message) {
        errorDiv.textContent = message;
        errorDiv.style.display = 'block';
    }

    if (typeof FedaPay === 'undefined') {
        afficherErreur('Erreur de chargement du module de paiement. Actualisez la page.');
        return;
    }

    FedaPay.init(btn, {
        public_key: '{{ $publicKey }}',
        environment: '{{ $sandbox ? 'sandbox' : 'live' }}',
        transaction: {
            amount: {{ (int) ceil($total) }},
            description: '{{ $estDemande ? 'Demande de QR codes' : 'QR codes physiques' }} - {{ $lots->first()->evenement?->titre ?? 'PaxEvent' }}',
            external_id: '{{ $reference }}',
            custom_metadata: {
                type: 'lot_physique',
                reference: '{{ $reference }}'
            }
        },
        customer: {
            email: '{{ $lots->first()->email_reception }}',
            firstname: '{{ addslashes(Auth::user()->nom) }}'
        },
        currency: {
            iso: 'XOF'
        },
        onComplete: function(data) {
            if (data.transaction && data.transaction.id) {
                window.location.href = callbackUrl + '&id=' + data.transaction.id + '&status=' + (data.transaction.status || 'approved');
            } else {
                afficherErreur('Paiement annulé ou fermé. Vous pouvez réessayer.');
            }
        }
    });

});
</script>
@endsection
