@extends('layouts.public')

@section('title', __('Paiement confirmé — PaxEvent'))
@section('description', __('Votre paiement a été confirmé. Votre ticket vous sera envoyé par email.'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('accueil') }}">{{ __("Accueil") }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('evenements.public') }}">{{ __("Evenements") }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __("Confirmation") }}</li>
@endsection

@section('content')
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-md-6 col-lg-5">
                <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                    <div class="card-body p-4 text-center">
                        <div class="mb-4">
                            <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 80px; height: 80px; background: rgba(18,151,110,0.1);">
                                <i class="bi bi-check-circle-fill" style="font-size: 2.5rem; color: var(--violet);"></i>
                            </div>
                            @php $quantite = $groupTickets->count(); $textes = $ticket->evenement->getTextes(); @endphp
                            <h4 class="fw-bold mb-2">{{ $ticket->montant <= 0 ? ($textes['type'] === 'spectacle' ? __('Réservation confirmée !') : __('Inscription confirmée !')) : __('Paiement confirmé !') }}</h4>
                            <p class="text-muted mb-0" style="font-size: 0.9rem;">
                                {{ $quantite > 1 ? __('Vos :n :billets ont été générés avec succès.', ['n' => $quantite, 'billets' => mb_strtolower($textes['billet_pluriel'])]) : __('Votre :billet a été réservé avec succès.', ['billet' => mb_strtolower($textes['billet'])]) }}<br>
                                {{ $quantite > 1 ? __('Ils ont été envoyés par email à') : __('Il a été envoyé par email à') }} <strong>{{ $ticket->email_acheteur }}</strong>
                            </p>
                        </div>

                        <!-- Ticket details -->
                        <div class="p-3 rounded mb-4 text-start" style="background: var(--blanc-casse);">
                            <div class="row g-2" style="font-size: 0.88rem;">
                                <div class="col-6">
                                    <span class="text-muted">{{ __("Evenement") }}</span><br>
                                    <strong>{{ $ticket->evenement->titre }}</strong>
                                </div>
                                @if($ticket->montant > 0)
                                <div class="col-6">
                                    <span class="text-muted">{{ __("Type") }}</span><br>
                                    <strong>{{ $ticket->nom_tarif }}</strong>
                                </div>
                                @endif
                                <div class="col-6">
                                    <span class="text-muted">{{ __("Date") }}</span><br>
                                    <strong>
                                        @forelse($ticket->evenement->datesDebut() as $date)
                                            {{ $date->format('d/m/Y') }}{{ !$loop->last ? ' · ' : '' }}
                                        @empty
                                            —
                                        @endforelse
                                    </strong>
                                </div>
                                @if($ticket->montant > 0)
                                <div class="col-6">
                                    <span class="text-muted">{{ __('Total payé') }}</span><br>
                                    @if($quantite > 1)
                                        <strong style="color: var(--violet);">{{ number_format($groupTickets->sum('montant'), 0, ',', ' ') }} F</strong>
                                        <small class="d-block text-muted" style="font-size: 0.72rem;">{{ number_format($ticket->montant, 0, ',', ' ') }} F × {{ $quantite }}</small>
                                    @else
                                        <strong style="color: var(--violet);">{{ number_format($ticket->montant, 0, ',', ' ') }} F</strong>
                                    @endif
                                </div>
                                @endif
                            </div>

                            @if($quantite > 1)
                            <div class="mt-3 pt-2" style="border-top: 1px solid #eee;">
                                <span class="text-muted" style="font-size: 0.82rem;">{{ $textes['billet_pluriel'] }} ({{ $quantite }}) :</span><br>
                                @foreach($groupTickets as $gt)
                                    <span style="font-size: 0.78rem; display: block; margin-top: 2px;">{{ $textes['billet'] }} {{ __('n°') }}{{ $loop->iteration }}</span>
                                @endforeach
                            </div>
                            @endif
                        </div>

                        <!-- Actions -->
                        <div class="d-grid gap-2">
                            @if($quantite > 1)
                                <a href="{{ \Illuminate\Support\Facades\URL::signedRoute('tickets.telecharger-tous', ['ticket' => $ticket->id]) }}" class="btn btn-violet py-3" style="border-radius: 8px;">
                                    <i class="bi bi-file-earmark-zip me-1"></i> {{ __('Télécharger tous mes :billets (ZIP)', ['billets' => mb_strtolower($textes['billet_pluriel'])]) }}
                                </a>
                                <hr class="my-1">
                                @foreach($groupTickets as $gt)
                                    <a href="{{ \Illuminate\Support\Facades\URL::signedRoute('tickets.telecharger', ['ticket' => $gt->id]) }}" class="btn btn-outline-secondary py-2" style="border-radius: 8px;">
                                        <i class="bi bi-file-earmark-pdf me-1"></i> {{ __('Télécharger :billet :n', ['billet' => mb_strtolower($textes['billet']), 'n' => $loop->iteration]) }}
                                    </a>
                                @endforeach
                            @else
                                <a href="{{ \Illuminate\Support\Facades\URL::signedRoute('tickets.telecharger', ['ticket' => $ticket->id]) }}" class="btn btn-violet py-3" style="border-radius: 8px;">
                                    <i class="bi bi-file-earmark-pdf me-1"></i> {{ __('Télécharger le :billet PDF', ['billet' => mb_strtolower($textes['billet'])]) }}
                                </a>
                            @endif
                            <a href="{{ route('accueil') }}" class="btn btn-accent py-2" style="border-radius: 8px;">
                                <i class="bi bi-house me-1"></i> {{ __("Retour à l'accueil") }}
                            </a>
                            <a href="{{ route('evenements.public') }}" class="btn btn-outline-secondary py-2" style="border-radius: 8px;">
                                <i class="bi bi-calendar-event me-1"></i> {{ __("Voir d'autres événements") }}
                            </a>
                        </div>

                        <p class="text-muted mt-3 mb-0" style="font-size: 0.78rem;">
                            <i class="bi bi-info-circle me-1"></i>
                            {{ __("Présentez votre :billet (imprimé ou sur écran) à l'entrée de l'événement", ['billet' => mb_strtolower($textes['billet'])]) }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
