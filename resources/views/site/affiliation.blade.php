@extends('layouts.public')

@section('title', __("Programme d'affiliation PaxEvent — Co-parrainage d'événements"))
@section('description', __("Recommandez des événements sur PaxEvent et touchez une commission sur chaque ticket vendu via votre lien. 100 % gratuit, sans plafond, paiements sécurisés."))

@section('styles')
<style>
    .aff { --encre: #211C31; --doux: #625b6c; color: var(--encre); }
    .aff h2 { font-size: clamp(1.7rem, 3vw, 2.4rem); font-weight: 800; letter-spacing: -.025em; line-height: 1.15; }
    .aff-tag { display: inline-block; font-size: .78rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--violet); margin-bottom: .6rem; }
    .aff-sous { color: var(--doux); font-size: 1.05rem; line-height: 1.6; max-width: 560px; }
    .aff-bloc { padding: clamp(3rem, 6vw, 4.5rem) 0; }
    .aff-btn { display: inline-flex; align-items: center; gap: .5rem; font-weight: 700; padding: .9rem 1.5rem; border-radius: 12px; text-decoration: none; transition: transform .15s, background .15s, box-shadow .15s; }
    .aff-btn:hover { transform: translateY(-2px); }
    .aff-btn-violet { background: var(--violet); color: #fff; box-shadow: 0 10px 24px rgba(84,38,128,.25); }
    .aff-btn-violet:hover { background: #431e66; color: #fff; }
    .aff-btn-clair { background: #fff; color: var(--violet); border: 2px solid rgba(84,38,128,.2); }
    .aff-btn-clair:hover { border-color: var(--violet); color: var(--violet); }
    .aff-btn-jaune { background: var(--accent); color: var(--encre); }
    .aff-btn-jaune:hover { color: var(--encre); box-shadow: 0 10px 24px rgba(254,213,20,.35); }

    /* En-tête */
    .aff-tete { background: #f6f1fb; padding: clamp(2.5rem, 5vw, 4rem) 0; overflow: hidden; }
    .aff-tete-grille { display: grid; grid-template-columns: 1.45fr .55fr; gap: 2rem; align-items: center; }
    .aff-chip { display: inline-flex; align-items: center; gap: .45rem; background: #fff; border: 1px solid rgba(84,38,128,.15); color: var(--violet); font-weight: 700; font-size: .82rem; padding: .4rem .9rem; border-radius: 99px; margin-bottom: 1.2rem; }
    .aff-chip i { color: #1a9b5b; }
    /* Titre sur 2 lignes exactement (ordinateur) */
    .aff-tete h1 .ligne { display: block; white-space: nowrap; }
    .aff-tete h1 { font-size: clamp(1.8rem, 2.75vw, 2.9rem); font-weight: 800; letter-spacing: -.012em; word-spacing: .06em; line-height: 1.18; margin-bottom: 1.1rem; }
    .aff-tete h1 mark { background: none; color: var(--violet); padding: 0; position: relative; white-space: nowrap; }
    .aff-tete h1 mark::after { content: ''; position: absolute; left: 0; right: 0; bottom: .06em; height: .22em; background: var(--accent); z-index: -1; border-radius: 4px; }
    .aff-tete h1 mark { z-index: 0; }
    .aff-actions { display: flex; flex-wrap: wrap; gap: .75rem; margin: 1.6rem 0 1.4rem; }
    .aff-atouts { display: flex; flex-wrap: wrap; gap: .5rem 1.4rem; list-style: none; padding: 0; margin: 0 0 2.5rem; font-weight: 600; font-size: .92rem; }
    .aff-atouts i { color: var(--violet); margin-right: .35rem; }
    .aff-visuel { align-self: center; display: flex; justify-content: center; }
    /* Plus large que sa colonne : les étiquettes flottantes débordent dans la marge */
    .aff-visuel img { width: 135%; max-width: 480px; flex: none; height: auto; display: block; margin: 0; animation: affFlotte 6s ease-in-out infinite; }
    @keyframes affFlotte { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-12px); } }


    /* Simulateur */
    .aff-simu { display: grid; grid-template-columns: .9fr 1.1fr; gap: 2.5rem; align-items: center; }
    /* Simulateur sur fond sombre, comme la 3e étape */
    .aff-simu-carte { background: var(--encre); color: #fff; border-radius: 22px; padding: 1.75rem; box-shadow: 0 24px 60px rgba(33,28,49,.25); }
    .aff-curseur { margin-bottom: 1.3rem; }
    .aff-curseur label { display: flex; justify-content: space-between; font-weight: 600; font-size: .92rem; margin-bottom: .45rem; }
    .aff-curseur output { color: var(--accent); font-weight: 800; }
    .aff-curseur input { width: 100%; accent-color: var(--accent); }
    .aff-resultat { background: rgba(255,255,255,.06); border: 1px solid rgba(255,255,255,.12); color: #fff; border-radius: 16px; padding: 1.2rem 1.4rem; display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; }
    .aff-resultat small { color: rgba(255,255,255,.75); display: block; font-size: .82rem; }
    .aff-resultat strong { font-size: 2rem; color: var(--accent); letter-spacing: -.02em; line-height: 1.1; }
    .aff-note { font-size: .78rem; color: rgba(255,255,255,.6); margin: .8rem 0 0; }

    /* Le co-parrainage */
    .aff-fond { background: #faf8fc; }
    .aff-cartes { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.25rem; margin-top: 2.25rem; }
    .aff-carte { background: #fff; border-radius: 20px; padding: 1.6rem; border: 1px solid #ece6f2; transition: transform .2s, box-shadow .2s; }
    .aff-carte:hover { transform: translateY(-4px); box-shadow: 0 16px 36px rgba(84,38,128,.1); }
    .aff-carte .ic { width: 52px; height: 52px; border-radius: 16px; display: grid; place-items: center; font-size: 1.4rem; font-weight: 800; margin-bottom: 1rem; }
    .aff-carte h3 { font-size: 1.1rem; font-weight: 800; margin-bottom: .35rem; }
    .aff-carte p { color: var(--doux); margin: 0; font-size: .95rem; line-height: 1.55; }
    .ic-violet { background: rgba(84,38,128,.1); color: var(--violet); }
    .ic-jaune { background: #fff6cc; color: #8a6d00; }
    .ic-vert { background: #e6f6ec; color: #1a9b5b; }

    /* Étapes */
    .aff-etapes { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.25rem; margin-top: 2.25rem; position: relative; }
    .aff-etape { position: relative; padding: 1.6rem; border-radius: 20px; background: #f6f1fb; }
    .aff-etape-num { width: 44px; height: 44px; border-radius: 50%; background: var(--violet); color: #fff; font-weight: 800; display: grid; place-items: center; margin-bottom: 1rem; }
    .aff-etape:last-child { background: var(--encre); color: #fff; }
    .aff-etape:last-child .aff-etape-num { background: var(--accent); color: var(--encre); }
    .aff-etape:last-child p { color: rgba(255,255,255,.75); }
    .aff-etape h3 { font-size: 1.1rem; font-weight: 800; margin-bottom: .35rem; }
    .aff-etape p { color: var(--doux); margin: 0; font-size: .95rem; line-height: 1.55; }

    /* Public */
    .aff-profil { display: flex; gap: 1rem; align-items: flex-start; }
    .aff-profil .aff-etape-num { flex: 0 0 44px; margin-bottom: 0; }

    /* Fin */
    .aff-fin { background: linear-gradient(135deg, #542680, #3d1a5c); color: #fff; border-radius: 26px; padding: clamp(2rem, 5vw, 3rem); display: flex; flex-wrap: wrap; gap: 1.5rem; align-items: center; justify-content: space-between; }
    .aff-fin h2 { color: #fff; margin: 0 0 .3rem; }
    .aff-fin p { color: rgba(255,255,255,.8); margin: 0; }

    @media (prefers-reduced-motion: reduce) { .aff-visuel img { animation: none; } }
    @media (max-width: 991.98px) {
        .aff-tete h1 .ligne { white-space: normal; display: inline; }
        .aff-tete-grille, .aff-simu { grid-template-columns: 1fr; }
        .aff-visuel img { width: 100%; max-width: 420px; }
        .aff-cartes, .aff-etapes { grid-template-columns: 1fr 1fr; }
    }
    @media (max-width: 575.98px) {
        .aff-cartes, .aff-etapes { grid-template-columns: 1fr; }
        /* Boutons l'un sous l'autre, pleine largeur */
        .aff-actions { flex-direction: column; align-items: center; }
        .aff-actions .aff-btn { width: 100%; max-width: 270px; justify-content: center; }
        .aff-tete h1.aff-titre-mobile { font-size: 1.7rem; line-height: 1.2; }
        /* En-tête et titres de section centrés */
        .aff-tete-grille > div:first-child, .aff-simu > div:first-child { text-align: center; }
        .aff-bloc > .container > .aff-tag { display: block; }
        .aff-bloc > .container > .aff-tag, .aff-bloc > .container > h2, .aff-bloc > .container > .aff-sous { text-align: center; }
        .aff-curseur output { white-space: nowrap; }
        .aff-sous { margin-left: auto; margin-right: auto; }
        .aff-atouts { justify-content: center; }
        .aff-etape, .aff-carte:not(.aff-profil) { text-align: center; }
        .aff-etape .aff-etape-num, .aff-carte:not(.aff-profil) .ic { margin-left: auto; margin-right: auto; }
        .aff-fin { flex-direction: column; text-align: center; }
        .aff-fin .aff-btn { width: 100%; max-width: 270px; justify-content: center; }
    }
</style>
@endsection

@section('content')
<div class="aff">

    {{-- En-tête --}}
    <section class="aff-tete">
        <div class="container">
            <div class="aff-tete-grille">
                <div>
                    <span class="aff-chip"><i class="bi bi-patch-check-fill"></i> {{ __("Programme d'affiliation") }}</span>
                    <h1 class="d-none d-sm-block"><span class="ligne">{{ __('Partagez des événements,') }}</span> <span class="ligne"><mark>{{ __('encaissez') }}</mark> {{ __('sur chaque ticket vendu.') }}</span></h1>
                    {{-- Téléphone : version courte, 2 lignes au plus --}}
                    <h1 class="d-sm-none aff-titre-mobile">{{ __('Partagez et') }} <mark>{{ __('encaissez') }}</mark><br>{{ __('sur chaque ticket.') }}</h1>
                    <p class="aff-sous">{{ __('Recommandez des événements et touchez une commission sur chaque ticket vendu via votre lien sur PaxEvent.') }}</p>
                    <div class="aff-actions">
                        <a href="{{ route('affiliate.register') }}" class="aff-btn aff-btn-violet">{{ __('Rejoindre le programme') }} <i class="bi bi-arrow-right"></i></a>
                        <a href="#simulateur" class="aff-btn aff-btn-clair"><i class="bi bi-calculator"></i> {{ __('Simuler mes gains') }}</a>
                    </div>
                    <ul class="aff-atouts">
                        <li><i class="bi bi-gift-fill"></i>{{ __('100 % gratuit') }}</li>
                        <li><i class="bi bi-infinity"></i>{{ __('Sans plafond') }}</li>
                        <li><i class="bi bi-shield-lock-fill"></i>{{ __('Paiements sécurisés') }}</li>
                    </ul>
                </div>
                <div class="aff-visuel">
                    <img src="{{ asset('images/visuels/affiliation-tel.webp') }}" width="1100" height="1278" fetchpriority="high"
                         alt="{{ __('Tableau de bord affilié PaxEvent sur un téléphone : commissions, billets vendus et lien de parrainage') }}">
                </div>
            </div>
        </div>
    </section>

    {{-- Simulateur --}}
    <section class="aff-bloc" id="simulateur">
        <div class="container">
            <div class="aff-simu">
                <div>
                    <span class="aff-tag">{{ __('Simulateur') }}</span>
                    <h2 class="mb-3">{{ __('Combien pouvez-vous gagner ?') }}</h2>
                    <p class="aff-sous">{{ __("Chaque organisateur fixe son propre taux de commission. Faites varier les curseurs pour voir ce qu'un seul événement peut vous rapporter.") }}</p>
                </div>
                <div class="aff-simu-carte">
                    <div class="aff-curseur">
                        <label for="simPrix">{{ __('Prix du ticket') }} <output id="simPrixVal"></output></label>
                        <input type="range" id="simPrix" min="1000" max="50000" step="500" value="5000">
                    </div>
                    <div class="aff-curseur">
                        <label for="simBillets">{{ __('Tickets vendus via votre lien') }} <output id="simBilletsVal"></output></label>
                        <input type="range" id="simBillets" min="1" max="500" step="1" value="50">
                    </div>
                    <div class="aff-curseur">
                        <label for="simTaux">{{ __('Commission offerte par l’organisateur') }} <output id="simTauxVal"></output></label>
                        <input type="range" id="simTaux" min="1" max="20" step="1" value="10">
                    </div>
                    <div class="aff-resultat" aria-live="polite">
                        <div><small>{{ __('Vos gains estimés') }}</small><strong id="simTotal">25 000 F</strong></div>
                        <a href="{{ route('affiliate.register') }}" class="aff-btn aff-btn-jaune">{{ __('Je commence') }}</a>
                    </div>
                    <p class="aff-note">{{ __('Estimation indicative, sur les billets payants confirmés uniquement.') }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Le co-parrainage --}}
    <section class="aff-bloc aff-fond">
        <div class="container">
            <span class="aff-tag">{{ __('Le concept') }}</span>
            <h2>{{ __("Le co-parrainage, c'est quoi ?") }}</h2>
            <p class="aff-sous mt-2">{{ __('Les organisateurs ouvrent leurs événements au co-parrainage et fixent eux-mêmes le pourcentage de commission offert aux affiliés.') }}</p>
            <div class="aff-cartes">
                <div class="aff-carte">
                    <div class="ic ic-violet">%</div>
                    <h3>{{ __("Fixé par l'organisateur") }}</h3>
                    <p>{{ __("Chaque événement propose un taux de commission défini par l'organisateur (intégralement à sa charge).") }}</p>
                </div>
                <div class="aff-carte">
                    <div class="ic ic-jaune"><i class="bi bi-graph-up-arrow"></i></div>
                    <h3>{{ __('Suivi en temps réel') }}</h3>
                    <p>{{ __('Un lien unique et traçable pour suivre vos ventes depuis votre tableau de bord.') }}</p>
                </div>
                <div class="aff-carte">
                    <div class="ic ic-vert"><i class="bi bi-shield-check"></i></div>
                    <h3>{{ __('Zéro risque') }}</h3>
                    <p>{{ __('Valable uniquement sur les billets payants confirmés.') }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Étapes --}}
    <section class="aff-bloc">
        <div class="container">
            <span class="aff-tag">{{ __('En 3 étapes') }}</span>
            <h2>{{ __("Comment ça marche ?") }}</h2>
            <div class="aff-etapes">
                <div class="aff-etape">
                    <div class="aff-etape-num">1</div>
                    <h3>{{ __('Créez votre compte') }}</h3>
                    <p>{{ __('Inscrivez-vous en quelques clics sur la plateforme pour accéder à votre espace affilié dédié.') }}</p>
                </div>
                <div class="aff-etape">
                    <div class="aff-etape-num">2</div>
                    <h3>{{ __('Générez votre lien') }}</h3>
                    <p>{{ __("Récupérez votre lien de co-parrainage personnalisé dès qu'un organisateur active le programme.") }}</p>
                </div>
                <div class="aff-etape">
                    <div class="aff-etape-num">3</div>
                    <h3>{{ __('Partagez et gagnez') }}</h3>
                    <p>{{ __("Diffusez votre lien auprès de votre audience et touchez votre commission dès la fin de l'événement.") }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Public --}}
    <section class="aff-bloc aff-fond">
        <div class="container">
            <span class="aff-tag">{{ __('Pour qui') }}</span>
            <h2>{{ __("À qui s'adresse le programme ?") }}</h2>
            <div class="aff-cartes">
                <div class="aff-carte aff-profil">
                    <div class="aff-etape-num">1</div>
                    <div><h3>{{ __('Agences & Event Planners') }}</h3><p>{{ __('Faites la promotion des événements de vos clients et générez des revenus additionnels.') }}</p></div>
                </div>
                <div class="aff-carte aff-profil">
                    <div class="aff-etape-num">2</div>
                    <div><h3>{{ __('Créateurs & Influenceurs') }}</h3><p>{{ __('Recommandez les meilleurs événements à votre communauté.') }}</p></div>
                </div>
                <div class="aff-carte aff-profil">
                    <div class="aff-etape-num">3</div>
                    <div><h3>{{ __('Revendeurs & Médias') }}</h3><p>{{ __('Valorisez votre trafic en co-parrainant des billetteries locales.') }}</p></div>
                </div>
            </div>

            <div class="aff-fin mt-5">
                <div>
                    <h2>{{ __('Prêt à co-parrainer ?') }}</h2>
                    <p>{{ __('Inscription gratuite, commission sur chaque ticket vendu.') }}</p>
                </div>
                <a href="{{ route('affiliate.register') }}" class="aff-btn aff-btn-jaune">{{ __('Rejoindre le programme') }} <i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
    </section>
</div>
@endsection

@section('scripts')
<script>
    (function () {
        const prix = document.getElementById('simPrix'), billets = document.getElementById('simBillets'), taux = document.getElementById('simTaux');
        if (!prix) return;
        const fmt = (n) => Math.round(n).toLocaleString('fr-FR').replace(/ | /g, ' ') + ' F';
        function calculer() {
            document.getElementById('simPrixVal').textContent = fmt(prix.value);
            document.getElementById('simBilletsVal').textContent = billets.value;
            document.getElementById('simTauxVal').textContent = taux.value + ' %';
            document.getElementById('simTotal').textContent = fmt(prix.value * billets.value * taux.value / 100);
        }
        [prix, billets, taux].forEach((el) => el.addEventListener('input', calculer));
        calculer();
    })();
</script>
@endsection
