@extends('auth.register.layout')

@section('title', 'Connexion — PaxEvent')

@section('card-content')
@if (session('status'))
    <div class="alert alert-success d-flex align-items-center gap-2" role="status">
        <i class="bi bi-check-circle-fill flex-shrink-0"></i>
        <span>{{ session('status') }}</span>
    </div>
@endif
@if (session('success'))
    <div class="success-icon text-center"><i class="bi bi-check-circle-fill"></i></div>
    <h2 style="font-size:1.3rem;font-weight:800;color:#211C31;text-align:center;margin-bottom:0.5rem;">Inscription réussie !</h2>
    <p style="text-align:center;color:#6c757d;font-size:.9rem;line-height:1.5;">Votre compte a été créé avec succès.<br>Vous recevrez sous peu un email de confirmation une fois votre compte validé par PaxEvent.</p>
    <div style="margin-top:1.5rem;display:flex;flex-direction:column;gap:0.6rem;">
        <a href="{{ route('evenements.public') }}" class="btn-primary" style="text-align:center;text-decoration:none;display:block;">
            <i class="bi bi-calendar-event me-1"></i> Explorer les événements
        </a>
        <a href="{{ route('login') }}" class="btn-secondary" style="text-align:center;margin-top:0;">
            <i class="bi bi-box-arrow-in-right me-1"></i> Se connecter
        </a>
    </div>
@else
    <form method="POST" action="{{ route('login.post') }}">
        @csrf
        <div class="mb-3 text-start">
            <label class="form-label" for="email">Adresse email</label>
            <div class="auth-champ"><i class="bi bi-envelope" aria-hidden="true"></i>
            <input type="email" id="email" autocomplete="username" class="form-control @error('email') is-invalid @enderror" name="email"
                   placeholder="Entrez votre email" value="{{ old('email') }}" required autofocus></div>
            @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="mb-2 text-start">
            <div class="d-flex justify-content-between align-items-baseline">
                <label class="form-label" for="mot_de_passe">Mot de passe</label>
                <a href="{{ route('password.request') }}" style="color:#542680;font-size:0.82rem;font-weight:600;text-decoration:none;">Mot de passe oublié ?</a>
            </div>
            <div class="auth-champ"><i class="bi bi-lock" aria-hidden="true"></i>
                <input type="password" autocomplete="current-password" class="form-control @error('mot_de_passe') is-invalid @enderror"
                       id="mot_de_passe" name="mot_de_passe" placeholder="Entrez votre mot de passe" required>
                <button type="button" class="btn position-absolute border-0 bg-transparent toggle-password"
                        style="right:4px;top:50%;transform:translateY(-50%);padding:4px;z-index:5;">
                    <i class="bi bi-eye" style="color:#9a9a9a;"></i>
                </button>
            </div>
            @error('mot_de_passe')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn-primary" style="margin-top:.75rem;">Se connecter</button>
    </form>
    @if(config('services.google.client_id'))
        <a href="{{ route('google.redirect') }}" class="btn-google w-100 mt-2">
            <i class="bi bi-google" style="color:#4285F4;font-size:1.1rem;"></i> Se connecter avec Google
        </a>
    @endif
    
@endif
@endsection

@section('scripts')
<script>
document.querySelectorAll('.toggle-password').forEach(btn => {
    btn.addEventListener('click', function() {
        const input = this.parentElement.querySelector('input');
        if (!input) return;
        const icon = this.querySelector('i');
        input.type = input.type === 'password' ? 'text' : 'password';
        icon.classList.toggle('bi-eye');
        icon.classList.toggle('bi-eye-slash');
    });
});
</script>
@endsection