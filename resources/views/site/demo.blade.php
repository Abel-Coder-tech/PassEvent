@extends('layouts.public')

@section('title', __('Démo organisateur').' — PaxEvent')
@section('description', __('Essayez PaxEvent sans créer de compte : événement, vente manuelle, retrait et tickets physiques.'))

@section('styles')
<style>
    .demo { display: grid; gap: 1.5rem; padding: 1.5rem 0 3rem; }
    .demo h1 { font-size: 1.9rem; font-weight: 800; letter-spacing: -.02em; color: #211c31; margin: 0 0 .5rem; text-wrap: balance; }
    .demo-intro { color: #625c6b; margin: 0; max-width: 46ch; }
    .demo-actions { display: grid; grid-template-columns: 1fr 1fr; gap: .6rem; margin: 1.25rem 0 0; }
    .demo-actions button { display: flex; align-items: center; gap: .85rem; width: 100%; padding: .8rem .9rem; border: 1.5px solid #e6e1ec; border-radius: 12px; background: #fff; text-align: left; color: #211c31; transition: border-color .15s, background .15s; }
    .demo-actions button:hover { border-color: #b79bd3; }
    .demo-actions button.actif { border-color: #542680; background: #f5f0fa; }
    .demo-actions .bi { font-size: 1.25rem; color: #542680; }
    .demo-actions strong { display: block; font-size: .95rem; }
    .demo-actions small { display: none; color: #625c6b; }
    .demo-pied { font-size: .88rem; color: #625c6b; }
    .demo-pied button { border: 0; background: none; padding: 0; color: #542680; font-weight: 600; text-decoration: underline; }
    .demo-compte { display: inline-block; margin-top: 1.25rem; padding: .75rem 1.4rem; border-radius: 10px; background: #542680; color: #fff; font-weight: 700; text-decoration: none; }
    .demo-compte:hover { background: #3f1c60; color: #fff; }

    /* Téléphone */
    .dt { scroll-margin-top: 76px; position: relative; width: 100%; max-width: 370px; height: clamp(560px, calc(100vh - 110px), 720px); margin: 0 auto; padding: 11px; border-radius: 46px; background: #211c31; box-shadow: 0 24px 60px rgba(33,28,49,.22); }
    .dt-dalle { position: relative; display: flex; flex-direction: column; height: 100%; border-radius: 36px; overflow: hidden; background: #f4f3f7; color: #211c31; font-size: .88rem; }
    .dt-statut { display: flex; justify-content: space-between; align-items: center; padding: .55rem 1.4rem .3rem; background: #fff; font-size: .75rem; font-weight: 700; }
    .dt-statut::after { content: ''; position: absolute; top: 9px; left: 50%; width: 84px; height: 20px; margin-left: -42px; border-radius: 12px; background: #211c31; }
    .dt-barre { display: flex; align-items: center; gap: .7rem; padding: .55rem 1rem .7rem; background: #fff; border-bottom: 1px solid #e9e5ef; }
    .dt-barre button { border: 0; background: none; padding: .2rem .35rem; font-size: 1.35rem; line-height: 1; color: #211c31; }
    .dt-barre strong { flex: 1; font-size: 1rem; }
    .dt-barre span { display: grid; place-items: center; width: 32px; height: 32px; border-radius: 50%; background: #542680; color: #fff; font-size: .72rem; font-weight: 700; }
    .dt-menu { position: absolute; z-index: 5; top: 88px; left: 0; right: 0; bottom: 0; padding: .75rem; background: #fff; }
    .dt-menu[hidden] { display: none; }
    .dt-menu button { display: flex; gap: .8rem; width: 100%; padding: .85rem .75rem; border: 0; border-radius: 10px; background: none; font-weight: 600; text-align: left; color: #211c31; }
    .dt-menu button:hover { background: #f5f0fa; }
    .dt-menu .bi { color: #542680; }
    .dt-ecran { flex: 1; overflow-y: auto; overscroll-behavior: contain; padding: 1rem; scrollbar-width: thin; }
    .dt-ecran h3 { font-size: 1.1rem; font-weight: 800; margin: 0 0 .9rem; outline: 0; }
    .dt-ecran small { font-size: .76rem; color: #625c6b; }
    .dt-avance { margin-bottom: 1rem; }
    .dt-avance div { height: 5px; border-radius: 3px; background: #e6e1ec; overflow: hidden; margin-bottom: .4rem; }
    .dt-avance span { display: block; height: 100%; background: #542680; }
    .dt-champ { display: block; margin-bottom: .85rem; }
    .dt-champ span, .dt-libelle { display: block; margin: 0 0 .35rem; font-size: .8rem; font-weight: 700; }
    .dt-champ em { font-style: normal; font-weight: 400; color: #625c6b; }
    .dt-libelle { margin-top: 1rem; }
    .dt-ecran input, .dt-ecran textarea { width: 100%; padding: .65rem .8rem; border: 1.5px solid #ddd7e4; border-radius: 10px; background: #fff; font-size: 16px; color: #211c31; }
    .dt-ecran input:focus, .dt-ecran textarea:focus { border-color: #542680; outline: 3px solid rgba(84,38,128,.14); }
    .dt-ecran button:focus-visible, .demo button:focus-visible { outline: 3px solid rgba(84,38,128,.35); outline-offset: 2px; }
    .dt-grille { display: grid; gap: .6rem; }
    .dt-choix { display: flex; align-items: center; gap: .8rem; width: 100%; margin-bottom: .6rem; padding: .8rem; border: 1.5px solid #ddd7e4; border-radius: 12px; background: #fff; text-align: left; color: inherit; }
    .dt-grille .dt-choix { margin: 0; }
    .dt-choix strong, .dt-choix small { display: block; }
    .dt-choix .bi { font-size: 1.2rem; color: #542680; }
    .dt-choix.actif { border-color: #542680; background: #f5f0fa; }
    .dt-pastilles { display: flex; flex-wrap: wrap; gap: .45rem; margin-bottom: .9rem; }
    .dt-pastille { padding: .45rem .85rem; border: 1.5px solid #ddd7e4; border-radius: 999px; background: #fff; font-size: .82rem; color: inherit; }
    .dt-pastille.actif { border-color: #542680; background: #542680; color: #fff; }
    .dt-images { display: grid; grid-template-columns: repeat(4, 1fr); gap: .5rem; }
    .dt-images button, .dt-photo { aspect-ratio: 1; padding: 0; border: 2px solid transparent; border-radius: 10px; overflow: hidden; background: none; }
    .dt-images button.actif { border-color: #542680; }
    .dt-images img { width: 100%; height: 100%; object-fit: cover; }
    .dt-photo { display: grid; place-content: center; justify-items: center; border: 1.5px dashed #b79bd3; color: #542680; cursor: pointer; }
    .dt-tarif { display: grid; grid-template-columns: 1.3fr 1fr .8fr; gap: .4rem; margin-bottom: .45rem; }
    .dt-tarif.tete { font-size: .76rem; font-weight: 700; margin-bottom: .25rem; }
    .dt-tarif input { padding: .55rem .5rem; }
    .dt-lien { border: 0; background: none; padding: .3rem 0; font-weight: 700; color: #542680; }
    .dt-ligne { display: flex; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: .55rem; padding: .7rem .8rem; border-radius: 12px; background: #fff; font-weight: 600; }
    .dt-ligne small { display: block; font-weight: 400; }
    .dt-ligne.fort { background: #f0e9f7; }
    .dt-compteur { display: flex; align-items: center; gap: .3rem; }
    .dt-compteur button { width: 34px; height: 34px; border: 0; border-radius: 9px; background: #f0e9f7; color: #542680; font-size: 1.1rem; font-weight: 700; line-height: 1; }
    .dt-compteur input { width: 56px; padding: .35rem .2rem; text-align: center; appearance: textfield; -moz-appearance: textfield; }
    .dt-compteur input::-webkit-inner-spin-button { display: none; }
    .dt-recap { margin: 0 0 1rem; padding: .3rem .9rem; border-radius: 12px; background: #fff; text-align: left; }
    .dt-recap div { display: flex; justify-content: space-between; gap: 1rem; padding: .55rem 0; border-bottom: 1px solid #efecf3; }
    .dt-recap div:last-child { border: 0; }
    .dt-recap dt { font-weight: 400; color: #625c6b; }
    .dt-recap dd { margin: 0; font-weight: 700; text-align: right; overflow-wrap: anywhere; }
    .dt-recap .fort dt, .dt-recap .fort dd { color: #542680; font-weight: 800; }
    .dt-couverture { display: block; width: 100%; height: 130px; object-fit: cover; border-radius: 12px; margin-bottom: .75rem; }
    .dt-solde { padding: 1.1rem; border-radius: 16px; background: #542680; color: #fff; margin-bottom: 1rem; }
    .dt-solde small, .dt-solde span { display: block; color: #e2d5ef; font-size: .78rem; }
    .dt-solde strong { display: block; margin: .1rem 0 .2rem; font-size: 1.7rem; font-weight: 800; letter-spacing: -.02em; }
    .dt-raccourcis { display: grid; grid-template-columns: repeat(4, 1fr); gap: .5rem; }
    .dt-raccourcis button { display: grid; justify-items: center; gap: .3rem; padding: .7rem .2rem; border: 0; border-radius: 12px; background: #fff; font-size: .74rem; font-weight: 600; color: #211c31; }
    .dt-raccourcis .bi { font-size: 1.2rem; color: #542680; }
    .dt-evenement { display: flex; align-items: center; gap: .75rem; margin-bottom: .6rem; padding: .6rem; border-radius: 12px; background: #fff; text-align: left; }
    .dt-evenement img { width: 56px; height: 56px; border-radius: 9px; object-fit: cover; }
    .dt-evenement strong, .dt-evenement small { display: block; overflow-wrap: anywhere; }
    .dt-billet { display: flex; margin-bottom: 1rem; border-radius: 12px; overflow: hidden; background: #542680; color: #fff; text-align: left; }
    .dt-billet > div:first-child { flex: 1; padding: .9rem; min-width: 0; }
    .dt-billet strong { display: block; font-size: 1.02rem; overflow-wrap: anywhere; }
    .dt-billet > div:first-child small { color: #fed514; font-weight: 700; }
    .dt-billet span { font-size: .78rem; color: #e2d5ef; }
    .dt-billet-code { display: grid; place-content: center; justify-items: center; width: 104px; background: #fff; border-left: 2px dashed #c9b6dd; }
    .dt-billet-code .bi { font-size: 3.4rem; line-height: 1; color: #211c31; }
    .dt-note { font-size: .8rem; color: #625c6b; }
    .dt-erreur { margin: .75rem 0 0; padding: .6rem .8rem; border-radius: 10px; background: #fdeceb; color: #a32018; font-size: .82rem; }
    .dt-actions { display: flex; gap: .6rem; margin-top: 1.1rem; }
    .dt-principal, .dt-second { flex: 1; padding: .75rem 1rem; border-radius: 10px; font-weight: 700; border: 1.5px solid #542680; }
    .dt-principal { background: #542680; color: #fff; }
    .dt-second { flex: 0 1 auto; background: #fff; color: #542680; }
    .dt-fini { text-align: center; padding-top: 1rem; }
    .dt-fini > .bi { font-size: 3.2rem; color: #12976e; }
    .dt-fini h3 { margin: .5rem 0 .3rem; }
    .dt-fini > p { color: #625c6b; }
    .dt-fini > button { width: 100%; margin-bottom: .6rem; }
    @media (min-width: 992px) {
        .demo { grid-template-columns: 1fr 1fr; gap: 3rem; align-items: center; padding: 1.25rem 0 3rem; }
        .demo h1 { font-size: 2.5rem; }
        .demo-actions { grid-template-columns: 1fr; margin: 1.75rem 0 1.25rem; max-width: 460px; }
        .demo-actions small { display: block; }
        .demo-bas { max-width: 460px; }
    }
</style>
@endsection

@section('content')
@php
    $actions = [
        ['creer', 'bi-calendar-plus', __('Créer un événement'), __('De l’affiche aux tarifs, jusqu’à la publication')],
        ['vente', 'bi-bag-check', __('Vente manuelle'), __('Un client paie sur place, son billet est prêt')],
        ['retrait', 'bi-cash-stack', __('Retrait'), __('Votre argent sur Mobile Money')],
        ['physique', 'bi-ticket-perforated', __('Ticket physique'), __('Des tickets à imprimer, avec QR code')],
    ];
@endphp
<div class="container">
    <div class="demo">
        <div>
            <h1>{{ __('Essayez PaxEvent comme un organisateur') }}</h1>
            <p class="demo-intro">{{ __('Choisissez une action, puis utilisez le téléphone comme le vôtre. Rien n’est enregistré.') }}</p>
            <div class="demo-actions">
                @foreach($actions as [$cle, $icone, $titre, $texte])
                    <button type="button" data-demo-action="{{ $cle }}" aria-pressed="false" aria-controls="demoTelephone">
                        <i class="bi {{ $icone }}" aria-hidden="true"></i>
                        <span><strong>{{ $titre }}</strong><small>{{ $texte }}</small></span>
                    </button>
                @endforeach
            </div>
            <div class="demo-bas">
                <div class="demo-pied mt-3">{{ __('Les noms et les montants sont fictifs.') }} <button type="button" data-demo-zero>{{ __('Remettre la démo à zéro') }}</button></div>
                @guest
                    <a href="{{ route('inscriptions.organisateur') }}" class="demo-compte">{{ __('Créer mon vrai compte') }}</a>
                @endguest
            </div>
        </div>

        <div id="demoTelephone" class="dt" role="region" aria-label="{{ __('Téléphone de démonstration') }}"
             data-images="{{ json_encode([asset('images/visuels/demo-festival.webp'), asset('images/visuels/demo-concert.webp'), asset('images/visuels/demo-marketing.webp')]) }}"
             data-taux="{{ \App\Services\CommissionAcheteur::taux() }}"
             data-physique="{{ json_encode(['taux' => \App\Models\LotPhysique::TAUX_FIXE]) }}">
            <div class="dt-dalle">
                <div class="dt-statut" aria-hidden="true"><span>{{ now()->format('H:i') }}</span><span><i class="bi bi-wifi"></i> <i class="bi bi-battery-full"></i></span></div>
                <div class="dt-barre">
                    <button type="button" data-ouvrir-menu aria-label="{{ __('Menu') }}"><i class="bi bi-list" aria-hidden="true"></i></button>
                    <strong data-titre></strong>
                    <span aria-hidden="true">OR</span>
                </div>
                <div class="dt-menu" data-menu hidden>
                    <button type="button" data-vue="accueil"><i class="bi bi-grid" aria-hidden="true"></i> Tableau de bord</button>
                    <button type="button" data-vue="creer"><i class="bi bi-calendar-plus" aria-hidden="true"></i> Créer un événement</button>
                    <button type="button" data-vue="vente"><i class="bi bi-bag-check" aria-hidden="true"></i> Vente manuelle</button>
                    <button type="button" data-vue="retrait"><i class="bi bi-cash-stack" aria-hidden="true"></i> Retraits</button>
                    <button type="button" data-vue="physique"><i class="bi bi-ticket-perforated" aria-hidden="true"></i> Ticket physique</button>
                </div>
                <div class="dt-ecran" data-ecran></div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ asset_v('js/demo-organisateur.js') }}"></script>
@endsection
