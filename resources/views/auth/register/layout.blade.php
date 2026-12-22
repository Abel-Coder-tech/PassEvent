@extends('layouts.public')

@section('styles')
<style>
    body { background: #faf9fc !important; }

    /* Illustrations à gauche, formulaire à droite, sans carte (formulaire seul sur mobile) */
    .auth-visuel { display: none; }
    .card-register {
        width: 100%;
        max-width: 440px;
        margin: 0 auto;
        padding: 1.5rem 0;
        align-self: center;
    }
    .auth-entete { margin-bottom: 1.5rem; }
    .auth-entete h1 { font-size: 1.35rem; font-weight: 700; color: #3f3850; margin: .35rem 0 .4rem; }
    .auth-entete p { font-size: .92rem; color: #6c757d; margin: 0; }
    .auth-entete .auth-marque { font-size: 1.75rem; font-weight: 800; letter-spacing: -.02em; line-height: 1.2; color: #211C31; margin: 0; }
    .auth-bloc { background: #fff; border-radius: 14px; padding: 1.5rem; }
    .auth-bloc h2 { font-size: 1.15rem; font-weight: 700; color: #211C31; margin: 0 0 .25rem; }
    .auth-bloc .subtitle { font-size: .9rem; color: #6c757d; margin-bottom: 1.25rem; }
    .auth-champ { position: relative; }
    .auth-champ > .bi { position: absolute; left: .95rem; top: 50%; transform: translateY(-50%); color: #8d8799; z-index: 2; }
    .card-register .auth-champ .form-control { padding-left: 2.6rem; background-image: none; }
    .auth-separation { display: flex; align-items: center; gap: .75rem; margin: 1.5rem 0 1rem; font-size: .75rem; letter-spacing: .03em; text-transform: uppercase; color: #6c757d; }
    .auth-separation::before, .auth-separation::after { content: ''; flex: 1; border-top: 1px solid #e0dde3; }
    .card-register .btn-secondary.auth-autre { color: #211C31; margin-top: 0; }
    .auth-conditions { font-size: .78rem; line-height: 1.5; color: #6c757d; text-align: center; margin: 1.5rem 0 0; }
    .auth-conditions a { color: inherit; text-decoration: underline; }
    @media (min-width: 992px) {
        .auth-duo { display: grid; grid-template-columns: 1fr 1fr; gap: 3rem; align-items: center; min-height: 620px; }
        .auth-visuel { display: block; padding: 0 3rem 2.5rem; margin-top: -10px; }
        /* Illustrations superposées : l'une s'efface, puis la suivante apparaît. Le fondu
           de Bootstrap laisse voir les deux dessins mélangés (fonds transparents). */
        .auth-visuel .carousel-inner { display: grid; }
        .auth-visuel .carousel-item {
            grid-area: 1 / 1; display: block; float: none; margin: 0; transform: none;
            opacity: 0; visibility: hidden;
            transition: opacity .3s ease-in, visibility 0s .3s;
        }
        .auth-visuel .carousel-item.active:not(.carousel-item-start, .carousel-item-end),
        .auth-visuel .carousel-item-next.carousel-item-start,
        .auth-visuel .carousel-item-prev.carousel-item-end {
            opacity: 1; visibility: visible;
            transition: opacity .5s ease-out .25s, visibility 0s .25s;
        }
        @media (prefers-reduced-motion: reduce) { .auth-visuel .carousel-item.carousel-item { transition: none; } }
        .auth-visuel img { display: block; width: 100%; height: 400px; object-fit: contain; }
        .auth-visuel-texte { min-height: 5.5rem; padding-top: 1.5rem; text-align: center; }
        .auth-visuel-texte h2 { font-size: 1.35rem; font-weight: 700; color: #211C31; margin: 0 0 .35rem; }
        .auth-visuel-texte p { font-size: .95rem; color: #6c757d; margin: 0; }
        .auth-visuel .carousel-control-prev, .auth-visuel .carousel-control-next { width: 2.5rem; height: 2.5rem; top: 180px; color: #542680; opacity: 1; font-size: 1.1rem; }
        .auth-visuel .carousel-indicators { bottom: 0; margin-bottom: 0; }
        .auth-visuel .carousel-indicators [data-bs-target] { width: 8px; height: 8px; border: 0; border-radius: 4px; background: #cbbfd8; opacity: 1; transition: width .2s; }
        .auth-visuel .carousel-indicators .active { width: 20px; background: #542680; }
    }
    .card-register .form-control, .card-register .form-select {
        border-radius: 10px; padding: 0.65rem 1rem; border: 1.5px solid #e0dde3;
    }
    .card-register .form-control:focus, .card-register .form-select:focus {
        border-color: #542680; box-shadow: 0 0 0 3px rgba(84,38,128,0.12);
    }
    .card-register .is-invalid { border-color: #dc3545 !important; }
    .card-register .invalid-feedback { font-size: 0.8rem; }
    .card-register .form-label { font-size: 0.82rem; font-weight: 600; color: #495057; margin-bottom: 0.25rem; }
    .card-register .btn-primary {
        background: #542680; border: none; border-radius: 10px; padding: 0.7rem 1rem;
        font-weight: 600; width: 100%; transition: 0.2s; margin-top: 0.5rem; color: #fff;
    }
    .card-register .btn-primary:hover { background: #451e68; transform: translateY(-1px); color: #fff; }
    .card-register .btn-primary:disabled { opacity: 0.6; }
    .card-register .btn-secondary {
        background: transparent; border: 1.5px solid #e0dde3; border-radius: 10px; padding: 0.6rem 1rem;
        font-weight: 600; width: 100%; color: #6c757d; transition: 0.2s; margin-top: 0.5rem;
        text-decoration: none; display: block; text-align: center;
    }
    .card-register .btn-secondary:hover { background: #f8f6f9; }
    .card-register .login-link { margin-top: 1.5rem; font-size: 0.85rem; color: #6c757d; }
    .card-register .login-link a { color: #542680; font-weight: 600; text-decoration: none; }

    .btn-google {
        display: flex; align-items: center; justify-content: center; gap: 0.5rem;
        background: #fff; border: 1.5px solid #e0dde3; border-radius: 10px; padding: 0.7rem 1rem;
        font-weight: 600; font-size: 0.9rem; color: #1d1d1f; text-decoration: none; transition: 0.2s;
    }
    .btn-google:hover { background: #f8f6f9; border-color: #9972B0; color: #1d1d1f; }
    .divider { display: flex; align-items: center; color: #ccc; font-size: 0.85rem; }
    .divider::before, .divider::after { content: ''; flex: 1; border-bottom: 1px solid #e0dde3; }
    .alert-danger { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; border-radius: 10px; padding: 0.6rem 1rem; font-size: 0.85rem; margin-bottom: 1rem; }
    .alert-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; border-radius: 10px; padding: 0.6rem 1rem; font-size: 0.85rem; margin-bottom: 1rem; }

    .type-card {
        border: 2px solid #e0dde3; border-radius: 14px; padding: 1.25rem 0.75rem;
        cursor: pointer; transition: all 0.2s; text-align: center; height: 100%;
    }
    .type-card:hover { border-color: #9972B0; background: #faf8fb; }
    .type-card.selected { border-color: #542680; background: #f5f0f9; }
    .type-card .icon { font-size: 1.5rem; color: #542680; margin-bottom: 0.4rem; }
    .type-card .name { font-weight: 700; font-size: 0.85rem; color: #1d1d1f; margin-bottom: 0.2rem; }
    .type-card .desc { font-size: 0.72rem; color: #6c757d; line-height: 1.3; }
    input[type="radio"] { display: none; }
    .toggle-group { display: flex; gap: 0.5rem; }
    .toggle-btn {
        flex: 1; text-align: center; padding: 0.5rem 0.3rem; border-radius: 10px;
        border: 1.5px solid #e0dde3; cursor: pointer; font-weight: 600; font-size: 0.78rem;
        background: #fff; transition: 0.2s; color: #495057;
    }
    .toggle-btn:hover { border-color: #9972B0; }
    .toggle-btn.active { background: #f5f0f9; border-color: #542680; color: #542680; }
    .toggle-btn input { display: none; }
    .doc-info { background: #f8f6f9; border-radius: 10px; padding: 0.75rem 1rem; font-size: 0.82rem; color: #495057; }
    .doc-info i { color: #542680; margin-right: 0.35rem; }
    .recap-row { display: flex; justify-content: space-between; padding: 0.6rem 0; border-bottom: 1px solid #f0eeec; font-size: 0.9rem; }
    .recap-row:last-child { border-bottom: none; }
    .recap-label { color: #6c757d; }
    .recap-value { font-weight: 600; color: #1d1d1f; text-align: right; max-width: 60%; word-break: break-word; }
    .recap-section { background: #f8f6f9; border-radius: 12px; padding: 0.75rem 1rem; margin-bottom: 1rem; }
    .recap-section-title { font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #9972B0; margin-bottom: 0.5rem; }
    .avatar-preview { width: 64px; height: 64px; border-radius: 50%; object-fit: cover; border: 2px solid #e0dde3; }
    .form-check-label { font-size: 0.85rem; color: #495057; }
    .form-check-input:checked { background-color: #542680; border-color: #542680; }
    .form-check-input:focus { box-shadow: 0 0 0 3px rgba(84,38,128,0.12); border-color: #542680; }
    .success-icon { font-size: 3.5rem; color: #2E7D4F; margin-bottom: 1rem; }
    .info-email { background: #f8f6f9; border-radius: 10px; padding: 0.6rem 1rem; font-size: 0.85rem; color: #542680; margin-bottom: 1rem; word-break: break-all; }
    .resend-link { font-size: 0.85rem; color: #6c757d; margin-top: 1rem; }
    .resend-link a { color: #542680; font-weight: 600; text-decoration: underline; cursor: pointer; }
    .back-link { font-size: 0.85rem; color: #6c757d; margin-top: 0.75rem; }
    .back-link a { color: #6c757d; text-decoration: none; }

    /* Étapes numérotées : pastille, nom, précision */
    .auth-etapes { display: flex; list-style: none; padding: 0; margin: 0 0 1.5rem; text-align: center; color: #8d8799; }
    .auth-etapes li { flex: 1; padding: 0 .35rem; }
    .auth-pastille { display: grid; place-items: center; width: 46px; height: 46px; margin: 0 auto .5rem; border: 2px solid #d3cfda; border-radius: 50%; background: #fff; font-weight: 700; }
    .auth-etapes strong { display: block; font-size: .9rem; font-weight: 600; }
    .auth-etapes small { display: block; font-size: .76rem; line-height: 1.35; color: #6c757d; }
    .auth-etapes .active, .auth-etapes .faite { color: #542680; }
    .auth-etapes .active .auth-pastille { border-color: #542680; background: #542680; color: #fff; }
    .auth-etapes .faite .auth-pastille { border-color: #542680; }
</style>
@endsection

@section('content')
    @php
        $affilie = request()->routeIs('affiliate.*');
        $inscription = request()->routeIs('inscriptions.*', 'affiliate.register*');
        $etape = $inscription ? (int) trim($__env->yieldContent('step')) : null;
        // Lien vers l'autre page (connexion <-> inscription) : seulement sur la première page de chaque parcours
        $versAutre = $inscription ? $etape === 0 : (request()->routeIs('affiliate.login') || (request()->routeIs('login') && ! session('success')));

        // Quatre illustrations, légendées selon la page : connexion ou inscription, organisateur ou affilié
        $diapos = match (true) {
            request()->routeIs('affiliate.register*') => [
                ['auth-tickets', 'Inscrivez-vous comme affilié', 'Choisissez les événements à partager'],
                ['auth-scan', 'Recevez votre lien', 'Partagez-le avec son QR code'],
                ['auth-comptoir', 'Gagnez une commission', 'Sur chaque billet acheté avec votre lien'],
                ['auth-guichet', 'Commencez maintenant', 'Votre compte se crée en trois étapes'],
            ],
            request()->routeIs('affiliate.*') => [
                ['auth-comptoir', 'Connectez-vous à votre espace', 'Suivez les achats faits avec vos liens'],
                ['auth-scan', 'Retrouvez vos liens', 'Partagez-les avec leur QR code'],
                ['auth-tickets', 'Suivez vos commissions', 'Billet par billet'],
                ['auth-guichet', 'Trouvez d’autres événements', 'Et partagez-les à votre réseau'],
            ],
            request()->routeIs('inscriptions.*') => [
                ['auth-guichet', 'Inscrivez-vous et ouvrez votre billetterie', 'Votre compte se crée en trois étapes'],
                ['auth-tickets', 'Créez vos billets', 'En ligne ou imprimés'],
                ['auth-comptoir', 'Vendez facilement', 'Vos acheteurs paient depuis leur téléphone'],
                ['auth-scan', 'Contrôlez les entrées', 'Un QR code unique sur chaque billet'],
            ],
            default => [
                ['auth-scan', 'Connectez-vous à votre espace', 'Retrouvez vos événements en quelques secondes'],
                ['auth-comptoir', 'Suivez vos ventes', 'Chaque achat apparaît dans votre tableau de bord'],
                ['auth-tickets', 'Gérez vos billets', 'En ligne ou imprimés'],
                ['auth-guichet', 'Préparez votre prochain événement', 'Ouvrez la vente quand vous êtes prêt'],
            ],
        };
    @endphp
    <div class="container py-4">
        <div class="auth-duo">
            <aside id="authIllustrations" class="auth-visuel carousel slide" data-bs-ride="carousel" data-bs-interval="6000" data-bs-pause="false" aria-label="Présentation de PaxEvent">
                <div class="carousel-inner">
                    @foreach($diapos as $i => [$image, $titre, $texte])
                        <div class="carousel-item {{ $i === 0 ? 'active' : '' }}">
                            <img src="{{ asset('images/visuels/'.$image.'.webp') }}" alt="" loading="lazy">
                            <div class="auth-visuel-texte">
                                <h2>{{ $titre }}</h2>
                                <p>{{ $texte }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
                <button class="carousel-control-prev" type="button" data-bs-target="#authIllustrations" data-bs-slide="prev" aria-label="Précédent"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
                <button class="carousel-control-next" type="button" data-bs-target="#authIllustrations" data-bs-slide="next" aria-label="Suivant"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
                <div class="carousel-indicators">
                    @foreach($diapos as $i => $diapo)
                        <button type="button" data-bs-target="#authIllustrations" data-bs-slide-to="{{ $i }}" class="{{ $i === 0 ? 'active' : '' }}" aria-label="Illustration {{ $i + 1 }}"></button>
                    @endforeach
                </div>
            </aside>
            <div class="card-register">
                <div class="auth-entete">
                    <h1 class="auth-marque">{{ $inscription ? 'Inscription' : 'Connexion' }}</h1>
                    @if($inscription)
                        <p>Remplissez le formulaire pour commencer</p>
                    @else
                        <p>{{ $affilie ? 'Accédez à votre espace affilié et suivez vos commissions facilement.' : 'Accédez à votre espace et gérez vos événements facilement.' }}</p>
                    @endif
                </div>

                @if($inscription)
                    <ol class="auth-etapes">
                        @foreach([['Email', 'Votre adresse email'], ['Vérification', 'Code reçu par email'], ['Identité', 'Vos informations']] as $i => [$nom, $precision])
                            <li class="{{ $i < $etape ? 'faite' : ($i === $etape ? 'active' : '') }}" @if($i === $etape) aria-current="step" @endif>
                                <span class="auth-pastille">@if($i < $etape)<i class="bi bi-check-lg" aria-label="Terminée"></i>@else{{ $i + 1 }}@endif</span>
                                <strong>{{ $nom }}</strong>
                                <small>{{ $precision }}</small>
                            </li>
                        @endforeach
                    </ol>
                @endif

                <div class="auth-bloc">
                    @hasSection('page-title')
                    <h2>@yield('page-title')</h2>
                    @endif
                    @hasSection('page-subtitle')
                    <p class="subtitle">@yield('page-subtitle')</p>
                    @endif
                    @yield('card-content')

                    @if($versAutre)
                        <div class="auth-separation">{{ $inscription ? 'Déjà un compte ?' : 'Nouveau sur PaxEvent ?' }}</div>
                        @if($inscription)
                            <a href="{{ route($affilie ? 'affiliate.login' : 'login') }}" class="btn-secondary auth-autre">Se connecter</a>
                        @else
                            <a href="{{ route($affilie ? 'affiliate.register' : 'inscriptions.organisateur') }}" class="btn-secondary auth-autre">Créer un compte</a>
                        @endif
                    @endif
                </div>

                <p class="auth-conditions">
                    {{ $inscription ? 'En vous inscrivant' : 'En vous connectant' }}, vous acceptez nos
                    <a href="{{ route('cgu') }}">Conditions d'utilisation</a> et notre
                    <a href="{{ route('confidentialite') }}">Politique de confidentialité</a>
                </p>
            </div>
        </div>
    </div>
@endsection