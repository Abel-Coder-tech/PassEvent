@extends('auth.register.layout')

@section('title', 'Vérification de sécurité — PaxEvent')
@section('page-title', 'Vérification de sécurité')
@section('page-subtitle', 'Quelques secondes pour confirmer que vous êtes bien humain.')

@section('card-content')
@if(session('error'))
    <div class="alert-danger"><i class="bi bi-exclamation-triangle me-1"></i>{{ session('error') }}</div>
@endif
@if($erreur)
    <div class="alert-danger"><i class="bi bi-exclamation-triangle me-1"></i>{{ $erreur }}</div>
@endif

<div class="text-center mb-3" style="font-size:2.4rem;color:#542680;">
    <i class="bi bi-shield-check"></i>
</div>

<p style="font-size:.9rem;color:#6c757d;line-height:1.5;text-align:center;">
    Trop de tentatives de connexion ont été détectées. Pour protéger votre compte,
    résolvez la question ci-dessous, puis reconnectez-vous.
</p>

<form method="POST" action="{{ route('securite.defi') }}">
    @csrf
    <div class="mb-3 text-start">
        <label class="form-label" for="reponse">Combien fait <strong style="color:#542680;">{{ $question }}</strong></label>
        <input type="text" inputmode="numeric" autocomplete="off" id="reponse" name="reponse"
               class="form-control text-center @error('reponse') is-invalid @enderror"
               placeholder="Votre réponse" maxlength="10" required autofocus>
        @error('reponse')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <button type="submit" class="btn-primary">Continuer</button>
</form>

<p class="back-link text-center">
    <a href="{{ route('login') }}">Retour à la connexion</a>
</p>

<p class="text-center mt-3" style="font-size:.75rem;color:#9a9a9a;">
    PaxEvent ne vous demandera jamais votre mot de passe ni un code reçu par email ou SMS.
</p>
@endsection
