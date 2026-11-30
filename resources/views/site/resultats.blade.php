@extends('layouts.public')

@section('title', __('Résultats — PaxEvent'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('accueil') }}">{{ __("Accueil") }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('tickets.recuperer') }}">{{ __("Mon ticket") }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __("Resultats") }}</li>
@endsection

@section('content')
<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <h4 class="fw-bold mb-0">
                <i class="bi bi-ticket-perforated me-2" style="color: var(--violet);"></i>
                {{ trans_choice(':count billet trouvé|:count billets trouvés', count($tickets)) }}
            </h4>
            <a href="{{ route('tickets.recuperer') }}" class="btn btn-outline-secondary btn-sm" style="border-radius: 8px;">
                <i class="bi bi-arrow-left me-1"></i> {{ __("Nouvelle recherche") }}
            </a>
        </div>

        <div class="row g-3">
            @foreach($tickets as $ticket)
                @php
                    $isPaid = $ticket->statut_paiement === 'payé';
                @endphp
                <div class="col-12 col-md-6">
                    <div class="card border-0 shadow-sm" style="border-radius: 12px; border-left: 4px solid {{ $isPaid ? 'var(--violet)' : 'var(--gris)' }};">
                        <div class="card-body p-3 p-md-4">
                            <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
                                <div>
                                    <h6 class="fw-bold mb-1">{{ $ticket->evenement->titre }}</h6>
                                    <small class="text-muted">{{ $ticket->evenement->date_event->isoFormat('D MMM YYYY') }} - {{ $ticket->evenement->lieu }}</small>
                                </div>
                                @php
                                    $statusBadge = match($ticket->statut_paiement) {
                                        'payé' => 'badge-publie',
                                        'en_attente' => 'badge bg-warning text-dark',
                                        'annulé', 'remboursé' => 'badge bg-danger',
                                        default => 'badge bg-secondary',
                                    };
                                @endphp
                                <span class="{{ $statusBadge }}">{{ __(ucfirst(str_replace('_', ' ', $ticket->statut_paiement))) }}</span>
                            </div>

                            <hr>

                            <div class="row g-2 mb-3" style="font-size: 0.88rem;">
                                <div class="col-12">
                                    <span class="text-muted">{{ __("Acheteur :") }}</span><br>
                                    {{-- Données de l'acheteur masquées : la page ne sert qu'à récupérer le billet --}}
                                    <strong>{{ \Illuminate\Support\Str::mask((string) $ticket->nom_acheteur, '•', 3) }}</strong>
                                    <span class="text-muted ms-3">{{ __("Email :") }}</span>
                                    <strong>{{ \Illuminate\Support\Str::mask((string) $ticket->email_acheteur, '•', 2, max(0, strpos((string) $ticket->email_acheteur, '@') - 2)) }}</strong>
                                </div>
                                <div class="col-6">
                                    <span class="text-muted">{{ __("Type :") }}</span><br>
                                    <strong>{{ $ticket->nom_tarif }}</strong>
                                </div>
                                <div class="col-6 text-end">
                                    <span class="text-muted">{{ __("Montant :") }}</span><br>
                                    <strong style="color: var(--violet);">@if($ticket->montant > 0){{ number_format($ticket->montant, 0, ',', ' ') }} F @else {{ __('Gratuit') }} @endif</strong>
                                </div>
                                <div class="col-6">
                                    <span class="text-muted">{{ __("Code :") }}</span><br>
                                    @if($isPaid)
                                        {{-- Le code complet (valeur du QR) n'est jamais affiché ici : il est dans le PDF --}}
                                        <code class="fw-bold">{{ \Illuminate\Support\Str::mask($ticket->code_unique, '•', 4, -3) }}</code>
                                    @else
                                        <span class="text-muted fst-italic">{{ __("Communiqué après confirmation du paiement") }}</span>
                                    @endif
                                </div>
                                <div class="col-6 text-end">
                                    <span class="text-muted">{{ __("Scan :") }}</span><br>
                                    <strong>{{ $ticket->utilise ? __('Scanné') : __('Non utilisé') }}</strong>
                                </div>
                            </div>

                            @if($isPaid)
                                <div class="d-flex gap-2">
                                    <a href="{{ \Illuminate\Support\Facades\URL::signedRoute('tickets.telecharger', ['ticket' => $ticket->id]) }}" class="btn btn-violet btn-sm" style="border-radius: 6px;">
                                        <i class="bi bi-file-earmark-pdf me-1"></i> {{ __('Télécharger le PDF') }}
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
