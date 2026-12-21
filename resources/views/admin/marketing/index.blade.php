@extends('layouts.app')

@section('title', 'Campagnes marketing - PaxEvent')
@section('page-title', 'Campagnes marketing')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Tableau de bord</a></li>
    <li class="breadcrumb-item active" aria-current="page">Campagnes marketing</li>
@endsection

@section('content')
<div class="page-content">
    <x-hero chip="Marketing" icone="bi-megaphone"
        titre="Vos campagnes"
        texte="Achetez des crédits SMS et email pour vos événements."
        :etapes="[
            ['val' => number_format($soldes['sms']['restants'], 0, ',', ' '), 'lib' => 'SMS restants', 'accent' => true],
            ['val' => number_format($soldes['email']['restants'], 0, ',', ' '), 'lib' => 'Emails restants'],
            ['val' => $achats->count(), 'lib' => 'Commandes'],
        ]" />

    @if(session('success'))
        <div class="alert alert-success py-2 small">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger py-2 small">{{ session('error') }}</div>
    @endif

    <div class="row g-3 mb-4">
        @foreach($smsPacks as $cle => $pack)
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm h-100 mk-carte">
                <div class="card-body p-4">
                    <div class="mk-icone"><i class="bi bi-chat-dots"></i></div>
                    <h6 class="fw-bold mb-1" style="color:var(--sombre);">{{ $pack['label'] }}</h6>
                    <div class="h4 fw-bold mb-1" style="color:var(--violet);">{{ number_format($pack['prix'], 0, ',', ' ') }} F</div>
                    <div class="small text-muted mb-3">
                        {{ number_format($pack['quantite'], 0, ',', ' ') }} SMS ·
                        {{ number_format($pack['prix'] / $pack['quantite'], 0, ',', ' ') }} F/SMS
                    </div>
                    <form method="POST" action="{{ route('admin.marketing.commander') }}">
                        @csrf
                        <input type="hidden" name="type" value="sms">
                        <input type="hidden" name="pack" value="{{ $cle }}">
                        <button type="submit" class="btn w-100 text-white" style="background:var(--violet);border-radius:10px;">
                            <i class="bi bi-shield-lock me-1"></i> Acheter ce pack
                        </button>
                    </form>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-2" style="color:var(--sombre);"><i class="bi bi-envelope me-2" style="color:var(--violet);"></i>Pack email</h6>
                    <p class="small text-muted mb-3">
                        {{ $emailGratuit }} emails offerts par événement. Au-delà, forfait
                        <strong>{{ number_format($emailPack['prix'], 0, ',', ' ') }} F</strong> pour
                        {{ number_format($emailPack['quantite'], 0, ',', ' ') }} emails supplémentaires.
                    </p>
                    <form method="POST" action="{{ route('admin.marketing.commander') }}">
                        @csrf
                        <input type="hidden" name="type" value="email">
                        <input type="hidden" name="pack" value="email2000">
                        <button type="submit" class="btn text-white" style="background:var(--vert);border-radius:10px;">
                            <i class="bi bi-shield-lock me-1"></i> Acheter {{ number_format($emailPack['prix'], 0, ',', ' ') }} F
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3" style="color:var(--sombre);"><i class="bi bi-pie-chart me-2" style="color:var(--violet);"></i>Vos soldes</h6>
                    <div class="d-flex justify-content-between py-2 border-bottom small">
                        <span class="text-muted">SMS achetés / utilisés / restants</span>
                        <span class="fw-semibold">{{ $soldes['sms']['achetes'] }} / {{ $soldes['sms']['utilises'] }} / <strong style="color:var(--violet);">{{ $soldes['sms']['restants'] }}</strong></span>
                    </div>
                    <div class="d-flex justify-content-between py-2 small">
                        <span class="text-muted">Emails achetés / utilisés / restants</span>
                        <span class="fw-semibold">{{ $soldes['email']['achetes'] }} / {{ $soldes['email']['utilises'] }} / <strong style="color:var(--vert);">{{ $soldes['email']['restants'] }}</strong></span>
                    </div>
                    <div class="form-text mt-2">L'envoi effectif des campagnes sera disponible prochainement ; les crédits sont déjà comptabilisés à l'achat.</div>
                </div>
            </div>
        </div>
    </div>

    @if($achats->isNotEmpty())
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3"><strong><i class="bi bi-clock-history me-1"></i> Mes commandes</strong></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light"><tr><th>Référence</th><th>Pack</th><th>Quantité</th><th>Montant</th><th>Statut</th><th>Date</th></tr></thead>
                <tbody>
                    @foreach($achats as $achat)
                    <tr>
                        <td class="fw-semibold">{{ $achat->reference_paiement }}</td>
                        <td>{{ strtoupper($achat->type) }} · {{ $achat->pack }}</td>
                        <td>{{ number_format($achat->quantite, 0, ',', ' ') }}</td>
                        <td>{{ number_format($achat->montant, 0, ',', ' ') }} F</td>
                        <td>
                            <span class="badge bg-{{ $achat->estPaye() ? 'success' : 'secondary' }}">
                                {{ $achat->estPaye() ? 'Payé' : 'En attente' }}
                            </span>
                        </td>
                        <td>{{ $achat->created_at->format('d/m/Y H:i') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <style>
    .mk-carte{transition:transform .15s,box-shadow .15s}
    .mk-carte:hover{transform:translateY(-2px);box-shadow:0 12px 28px rgba(48,25,52,.10)}
    .mk-icone{width:44px;height:44px;border-radius:12px;display:grid;place-items:center;background:rgba(123,63,160,.1);color:var(--violet);font-size:1.2rem;margin-bottom:.8rem}
    </style>
</div>
@endsection
