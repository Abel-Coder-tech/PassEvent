@extends('auth.register.layout')

@section('title', 'Connexion affilié — PaxEvent')
@section('page-title', 'Connexion')
@section('page-subtitle', 'Accédez à votre espace affilié')

@section('card-content')
@if(session('success'))
    <div class="alert-success">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="alert-danger">{{ $errors->first() }}</div>
@endif

@if(config('services.google.client_id'))
    <a href="{{ route('affiliate.google') }}" class="btn-google w-100 mb-3">
        <i class="bi bi-google" style="color:#4285F4;font-size:1.1rem;"></i> Se connecter avec Google
    </a>
    <div class="divider mb-3">
        <span style="background:#fff;padding:0 12px;color:#6c757d;font-size:.85rem;">ou</span>
    </div>
@endif

<form method="POST" action="{{ route('affiliate.login.post') }}">
    @csrf
    <div class="mb-3 text-start">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required autofocus placeholder="Entrez votre email">
    </div>
    <div class="mb-2 text-start">
        <label class="form-label">Mot de passe</label>
        <div style="position:relative;">
            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required placeholder="Entrez votre mot de passe" style="padding-right:2.6rem;">
            <button type="button" class="btn position-absolute border-0 bg-transparent toggle-password" aria-label="Afficher le mot de passe"
                    style="right:4px;top:50%;transform:translateY(-50%);padding:4px;z-index:5;">
                <i class="bi bi-eye" style="color:#9a9a9a;"></i>
            </button>
        </div>
    </div>
    <div class="mb-3">
        <a href="{{ route('affiliate.password.request') }}" style="color:#542680;font-size:0.82rem;font-weight:600;">Mot de passe oublié ?</a>
    </div>
    <button type="submit" class="btn-primary" style="margin-top:0;">Se connecter</button>
    <p class="text-center mt-3" style="font-size:.72rem;color:#9a9a9a;line-height:1.5;">
        <i class="bi bi-shield-check me-1"></i>PaxEvent ne vous demandera jamais votre mot de passe ni un code par email ou SMS.
    </p>
</form>

<p class="login-link" style="text-align:center;">
    Pas encore affilié ? <a href="{{ route('affiliate.register') }}">Créer un compte</a>
</p>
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
