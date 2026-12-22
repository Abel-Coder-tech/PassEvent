@extends('auth.register.layout')

@section('title', 'Inscription affilié — PaxEvent')
@section('step', 0)

@section('card-content')
@if($errors->any())
    <div class="alert-danger">{{ $errors->first() }}</div>
@endif

<form method="POST" action="{{ route('affiliate.register.send-code') }}">
    @csrf
    <div class="mb-3 text-start">
        <label class="form-label" for="email">Adresse email</label>
        <div class="auth-champ"><i class="bi bi-envelope" aria-hidden="true"></i>
        <input type="email" id="email" autocomplete="email" name="email" class="form-control @error('email') is-invalid @enderror"
               value="{{ old('email') }}" required autofocus placeholder="exemple@email.com"></div>
    </div>
    <button type="submit" class="btn btn-primary">Recevoir mon code</button>
</form>
    @if(config('services.google.client_id'))
        <a href="{{ route('affiliate.google') }}" class="btn-google w-100 mt-2">
            <i class="bi bi-google" style="color:#4285F4;font-size:1.1rem;"></i> S'inscrire avec Google
        </a>
    @endif

@endsection
