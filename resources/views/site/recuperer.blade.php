@extends('layouts.public')

@section('title', __('Récupérer mon ticket — PaxEvent'))
@section('description', __('Vous avez perdu votre billet ? Récupérez votre ticket PaxEvent en quelques clics.'))
@section('og_title', __('Récupérer mon ticket — PaxEvent'))
@section('og_description', __("Retrouvez votre billet d'événement PaxEvent facilement."))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('accueil') }}">{{ __("Accueil") }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __("Récupérer mon ticket") }}</li>
@endsection

@section('content')
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-md-6 col-lg-5">
                <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                    <div class="card-body p-4 text-center">
                        <div class="mb-4">
                            <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 64px; height: 64px; background: rgba(135,66,139,0.08);">
                                <i class="bi bi-ticket-perforated" style="font-size: 1.8rem; color: var(--violet);"></i>
                            </div>
                            <h4 class="fw-bold mb-2">{{ __("Récupérer mon ticket") }}</h4>
                            <p class="text-muted mb-0" style="font-size: 0.9rem;">
                                {{ __("Entrez l'ID de transaction et le numéro de téléphone utilisé lors de l'achat : vos billets seront envoyés à l'adresse email de votre choix.") }}
                            </p>
                        </div>

                        <form action="{{ route('tickets.rechercher') }}" method="POST">
                            @csrf

                            <div class="mb-3 text-start">
                                <label for="transaction_id" class="form-label fw-bold">{{ __("ID de transaction") }}</label>
                                <input type="text" class="form-control @error('transaction_id') is-invalid @enderror" id="transaction_id" name="transaction_id" placeholder="ex : 123456789" value="{{ old('transaction_id') }}" required>
                                <small class="text-muted">{{ __("Il figure sur le SMS ou le reçu FedaPay, dans l'email de confirmation (« Référence ») et sur votre billet PDF.") }}</small>
                                @error('transaction_id')<div class="text-danger mt-1" style="font-size:0.82rem;">{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-3">
                                <label for="telephone" class="form-label fw-bold">{{ __("Numéro de téléphone utilisé lors de l'achat") }}</label>
                                <input type="tel" class="form-control @error('telephone') is-invalid @enderror" id="telephone" name="telephone" placeholder="ex : 01 97 00 00 00" value="{{ old('telephone') }}" autocomplete="tel" required>
                                <small class="text-muted">{{ __("Le numéro WhatsApp saisi à l'achat ou celui qui a payé en Mobile Money.") }}</small>
                                @error('telephone')<div class="text-danger mt-1" style="font-size:0.82rem;">{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-4 text-start">
                                <label for="email" class="form-label fw-bold">{{ __("Email où recevoir vos billets") }}</label>
                                <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" placeholder="{{ __('vous@exemple.com') }}" value="{{ old('email') }}" required>
                                <small class="text-muted">{{ __("Elle peut être différente de l'email utilisé lors de l'achat (par exemple si vous n'y avez plus accès).") }}</small>
                                @error('email')<div class="text-danger mt-1" style="font-size:0.82rem;">{{ $message }}</div>@enderror
                            </div>

                            <button type="submit" class="btn btn-violet w-100 py-3" style="border-radius: 8px;">
                                <i class="bi bi-envelope-arrow-up me-2"></i> {{ __("Renvoyer mes billets") }}
                            </button>
                        </form>

                        <div class="alert text-start mt-4 mb-0" style="font-size: 0.82rem; background: rgba(254,213,20,0.14); color: #7a5b00; border: 1px solid rgba(254,213,20,0.5); border-radius: 8px;">
                            <i class="bi bi-exclamation-triangle me-1"></i>
                            <strong>{{ __('Important :') }}</strong> {{ __("les tickets gratuits (0 FCFA) ne sont pas récupérables en cas de perte. Conservez précieusement l'email contenant votre e-ticket.") }}
                        </div>

                        <div class="mt-4">
                            <a href="{{ route('accueil') }}" class="text-decoration-underline" style="color: var(--violet); font-size: 0.88rem;">
                                <i class="bi bi-arrow-left me-1"></i> {{ __("Retour à l'accueil") }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
