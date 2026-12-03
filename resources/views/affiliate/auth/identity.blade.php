@extends('auth.register.layout')

@section('title', 'Inscription affilié — PaxEvent')
@section('step', 1)
@section('page-title', 'Vos informations')
@section('page-subtitle', 'Dernière étape avant votre espace affilié')

@section('card-content')
@if($errors->any())
    <div class="alert-danger">{{ $errors->first() }}</div>
@endif

<div class="info-email">{{ $email }}</div>

@php
    // Inscription Google : prénom et nom proposés depuis le nom du compte Google
    [$prenomGoogle, $nomGoogle] = array_pad(explode(' ', trim($nomGoogle), 2), 2, '');
@endphp

<form method="POST" action="{{ route('affiliate.register.post') }}">
    @csrf
    <div class="row g-2 text-start">
        <div class="col-6">
            <label class="form-label">Prénom</label>
            <input type="text" name="prenom" class="form-control @error('prenom') is-invalid @enderror" value="{{ old('prenom', $prenomGoogle) }}" required autofocus>
        </div>
        <div class="col-6">
            <label class="form-label">Nom</label>
            <input type="text" name="nom" class="form-control @error('nom') is-invalid @enderror" value="{{ old('nom', $nomGoogle) }}" required>
        </div>
    </div>
    <div class="mt-3 mb-3 text-start">
        <label class="form-label">Téléphone <span class="text-muted fw-normal">(facultatif)</span></label>
        <input type="tel" name="telephone" class="form-control" value="{{ old('telephone') }}" placeholder="+229 XX XX XX XX">
    </div>
    @unless($fromGoogle)
        <div class="mb-3 text-start">
            <label class="form-label">Mot de passe</label>
            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required minlength="8" placeholder="8 caractères minimum">
        </div>
        <div class="mb-3 text-start">
            <label class="form-label">Confirmer le mot de passe</label>
            <input type="password" name="password_confirmation" class="form-control" required minlength="8">
        </div>
    @endunless
    <button type="submit" class="btn btn-primary">Créer mon compte affilié</button>
</form>
@endsection
