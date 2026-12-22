@extends('auth.register.layout')

@section('title', 'Connexion affilié — PaxEvent')

@section('card-content')
@if(session('success'))
    <div class="alert-success">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="alert-danger">{{ $errors->first() }}</div>
@endif

<form method="POST" action="{{ route('affiliate.login.post') }}">
    @csrf
    <div class="mb-3 text-start">
        <label class="form-label" for="email">Adresse email</label>
        <div class="auth-champ"><i class="bi bi-envelope" aria-hidden="true"></i>
        <input type="email" id="email" name="email" autocomplete="username" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required autofocus placeholder="Entrez votre email"></div>
    </div>
    <div class="mb-2 text-start">
            <div class="d-flex justify-content-between align-items-baseline">
                <label class="form-label" for="password">Mot de passe</label>
                <a href="{{ route('affiliate.password.request') }}" style="color:#542680;font-size:0.82rem;font-weight:600;text-decoration:none;">Mot de passe oublié ?</a>
            </div>
        <div class="auth-champ"><i class="bi bi-lock" aria-hidden="true"></i>
            <input type="password" id="password" name="password" autocomplete="current-password" class="form-control @error('password') is-invalid @enderror" required placeholder="Entrez votre mot de passe" style="padding-right:2.6rem;">
            <button type="button" class="btn position-absolute border-0 bg-transparent toggle-password" aria-label="Afficher le mot de passe"
                    style="right:4px;top:50%;transform:translateY(-50%);padding:4px;z-index:5;">
                <i class="bi bi-eye" style="color:#9a9a9a;"></i>
            </button>
        </div>
    </div>
    <button type="submit" class="btn-primary" style="margin-top:.75rem;">Se connecter</button>
    @if(config('services.google.client_id'))
        <a href="{{ route('affiliate.google') }}" class="btn-google w-100 mt-2">
            <i class="bi bi-google" style="color:#4285F4;font-size:1.1rem;"></i> Se connecter avec Google
        </a>
    @endif
    <p class="text-center mt-3" style="font-size:.72rem;color:#9a9a9a;line-height:1.5;">
        <i class="bi bi-shield-check me-1"></i>PaxEvent ne vous demandera jamais votre mot de passe ni un code par email ou SMS.
    </p>
</form>

@endsection

@section('scripts')
<script>
document.querySelectorAll('.toggle-password').forEach(btn => {
    btn.addEventListener('click', function () {
        const input = this.parentElement.querySelector('input');
        const icon = this.querySelector('i');
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        this.setAttribute('aria-label', visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
        icon.classList.toggle('bi-eye', !visible);
        icon.classList.toggle('bi-eye-slash', visible);
    });
});
</script>
@endsection
