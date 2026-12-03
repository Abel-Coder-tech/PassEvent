@extends('auth.register.layout')

@section('title', 'Inscription — PaxEvent')
@section('step', 0)
@section('page-title', 'Inscription')
@section('page-subtitle', 'Créez votre compte organisateur')

@section('card-content')
@if($errors->any())
    <div class="alert-danger">
        @foreach($errors->all() as $e) {{ $e }} @break @endforeach
    </div>
@endif

@if(config('services.google.client_id'))
<a href="{{ route('google.redirect') }}" class="btn-google w-100 mb-3">
    <i class="bi bi-google" style="color:#4285F4;font-size:1.1rem;"></i> S'inscrire avec Google
</a>
<div class="divider mb-3">
    <span style="background:#fff;padding:0 12px;color:#6c757d;font-size:.85rem;">ou</span>
</div>
@endif

<form method="POST" action="{{ route('inscriptions.send-otp') }}">
    @csrf
    <div class="mb-3 text-start">
        <label class="form-label small fw-semibold text-muted">Adresse email</label>
        <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
               value="{{ old('email') }}" required autofocus placeholder="exemple@email.com">
        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <button type="submit" class="btn btn-primary">Recevoir mon code</button>
</form>

<p class="login-link" style="text-align:center;">
    Déjà un compte ? <a href="{{ route('login') }}">Connectez-vous</a>
</p>
@endsection