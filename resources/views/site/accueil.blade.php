@extends('layouts.public')

@push('meta')
    {{-- Polices de remplacement pour le titre PaxAgent (voir .app-titre-pax / .app-titre-agent) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Merienda:wght@800&display=swap&text=PaxAgent" rel="stylesheet" media="print" onload="this.media='all'">
@endpush

@section('title', __('PaxEvent - Billetterie en ligne au Bénin'))
@section('description', __('PaxEvent, billetterie intelligente 100% Bénin — La solution simple et rapide pour gérer vos événements, acheter et vendre vos tickets en ligne. Festival, Concert, Conférence, Soirée...'))
@section('og_title', __('PaxEvent - Billetterie en ligne au Bénin'))
@section('og_description', __('PaxEvent, billetterie intelligente 100% Bénin — La solution simple et rapide pour gérer vos événements, acheter et vendre vos tickets en ligne. Festival, Concert, Conférence, Soirée...'))
@php
    $categories = ['Festival', 'Concert', 'Conférence', 'Soirée'];
    $heroImages = [
        'Chill.jpeg' => 'Événement Chill PaxEvent',
        'Concert.jpeg' => 'Concert PaxEvent',
        'Festival.jpeg' => 'Festival PaxEvent',
        'Marketing.jpeg' => 'Marketing événementiel PaxEvent',
        'Organisateur.jpeg' => 'Devenir organisateur avec PaxEvent',
    ];
    $heroKeys = array_keys($heroImages);
    $heroFirst = $heroKeys[0];
    $heroSecond = $heroKeys[1];
    $heroLast = end($heroKeys);
@endphp

@section('og_image', asset('images/og-image.png'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('accueil') }}">{{ __("Accueil") }}</a></li>
@endsection

@section('content')
<!-- Hero -->
<section class="hero-section">
    <div class="hero-bg">
        <div class="circle c1"></div>
        <div class="circle c2"></div>
        <div class="circle c3"></div>
        <div class="circle c4"></div>
        <div class="hero-grid"></div>
    </div>
    <div class="container position-relative" style="z-index:2;">
        <div class="row g-5 align-items-center">
            <div class="col-lg-6 d-flex flex-column align-items-center justify-content-center text-center text-lg-start">
                <span class="hero-chip">{{ __("Billetterie en ligne 100% Bénin") }}</span>
                <h1 class="hero-title align-items-center justify-content-center text-center text-center">{{ __("Achetez et vendez") }} <span style="color: #542680; display: block;"> {{ __("rapidement vos tickets") }} </span></h1>
                <p class="hero-subtitle align-items-center justify-content-center text-center">{{ __("La solution simple et rapide pour gérer vos événements et vendre vos billets en ligne et en physique.") }}</p>
                <div class="hero-actions">
                    <a href="{{ route('evenements.public') }}" class="btn-hero-primary">
                        {{ __("Acheter un ticket") }} <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                    <a href="{{ route('inscriptions.organisateur') }}" class="btn-hero-outline">
                        {{ __("Devenir organisateur") }}
                    </a>
                </div>
                <div class="hero-stats">
                    <div class="hero-stat text-center">
                        <span class="hero-stat-value">500+</span>
                        <span class="hero-stat-label">{{ __("Événements") }}</span>
                    </div>
                    <div class="hero-stat text-center">
                        <span class="hero-stat-value">10k+</span>
                        <span class="hero-stat-label">{{ __("Billets vendus") }}</span>
                    </div>
                    <div class="hero-stat text-center">
                        <span class="hero-stat-value">50+</span>
                        <span class="hero-stat-label">{{ __("Organisateurs") }}</span>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 d-flex align-items-center justify-content-center">
                <div class="hero-gallery">
                    <div class="hero-gallery-track">
                        <div class="hero-gallery-item" aria-hidden="true">
                            <img src="{{ asset_v('images/heros/' . $heroLast) }}" alt="">
                        </div>
                        @foreach($heroImages as $src => $alt)
                            <div class="hero-gallery-item">
                                <img src="{{ asset_v('images/heros/' . $src) }}" alt="{{ $alt }}" loading="eager">
                            </div>
                        @endforeach
                        <div class="hero-gallery-item" aria-hidden="true">
                            <img src="{{ asset_v('images/heros/' . $heroFirst) }}" alt="">
                        </div>
                        <div class="hero-gallery-item" aria-hidden="true">
                            <img src="{{ asset_v('images/heros/' . $heroSecond) }}" alt="">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
    .hero-section {
        font-family: 'Neomatric Alt', sans-serif;
        min-height: 85vh;
        display: flex;
        align-items: center;
        padding: 0;
        position: relative;
        overflow: hidden;
        background: #f7f5f3;
    }
    .hero-section .container {
        padding-top: 2rem;
        padding-bottom: 0;
    }
    .hero-section .row {
        min-height: 80vh;
    }
    .hero-bg {
        position: absolute; inset: 0;
        pointer-events: none;
        animation: fadeInBg 1s ease forwards;
    }
    @keyframes fadeInBg { 0%{opacity:0} 100%{opacity:1} }
    .circle {
        position: absolute;
        border-radius: 50%;
        filter: blur(80px);
    }
    .c1 { width: 500px; height: 500px; background: #542680; top: -150px; right: -100px; opacity: 0.15; }
    .c2 { width: 350px; height: 350px; background: #FED514; bottom: -100px; left: -80px; opacity: 0.12; }
    .c3 { width: 200px; height: 200px; background: #9972B0; top: 40%; right: 30%; opacity: 0.08; }
    .c4 { width: 150px; height: 150px; background: #542680; bottom: 20%; left: 40%; opacity: 0.1; }
    .hero-grid {
        position: absolute;
        inset: 0;
        background-image: radial-gradient(rgba(255,255,255,0.03) 1px, transparent 1px);
        background-size: 40px 40px;
    }

    .hero-chip {
        display: inline-flex;
        align-items: center;
        padding: 0.35rem 1rem;
        background: rgba(84,38,128,0.08);
        border: 1px solid rgba(84,38,128,0.15);
        border-radius: 20px;
        color: #542680;
        font-size: 0.78rem;
        font-weight: 600;
        margin-bottom: 1.25rem;
        animation: heroFadeUp 0.6s ease forwards;
    }

    .hero-title {
        /* Même police que le « Pax » de PaxAgent */
        font-family: 'Neometric', 'Segoe UI', system-ui, -apple-system, sans-serif;
        font-weight: 800;
        font-style: normal;
        letter-spacing: -0.035em;
        align-items: center;
        font-size: 3.4rem;
        color: #211C31;
        margin: 0 0 0.9rem;
        line-height: 1.08;
        animation: heroFadeUp 0.6s ease forwards;
    }
    .hero-subtitle {
        align-items: center;
        font-size: 1.1rem;
        font-weight: 400;
        color: rgba(33,28,49,0.65);
        margin: 0 0 2rem;
        max-width: 480px;
        animation: heroFadeUp 0.6s ease 0.2s both;
    }
    .hero-actions {
        display: flex;
        align-items: center;
        gap: 1rem;
        flex-wrap: wrap;
        animation: heroFadeUp 0.6s ease 0.4s both;
    }
    @keyframes heroFadeUp {
        0% { opacity: 0; transform: translateY(20px); }
        100% { opacity: 1; transform: translateY(0); }
    }

    .btn-hero-primary,
    .btn-hero-outline {
        display: inline-flex;
        align-items: center;
        padding: 0.85rem 2.2rem;
        border-radius: 12px;
        font-size: 1rem;
        font-weight: 700;
        text-decoration: none;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        animation: heroScaleIn 0.5s ease 0.6s both;
        position: relative;
        overflow: hidden;
    }
    @keyframes heroScaleIn {
        0% { opacity: 0; transform: scale(0.95); }
        100% { opacity: 1; transform: scale(1); }
    }
    .btn-hero-primary {
        background: linear-gradient(135deg, #542680, #9972B0);
        color: #fff;
        box-shadow: 0 4px 20px rgba(84,38,128,0.4);
    }
    .btn-hero-primary::after {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(135deg, transparent 40%, rgba(255,255,255,0.1));
        pointer-events: none;
    }
    .btn-hero-primary:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 30px rgba(84,38,128,0.55);
        color: #fff;
    }
    .btn-hero-primary:active {
        transform: translateY(-1px);
    }
    .btn-hero-outline {
        border: 2px solid rgba(84,38,128,0.3);
        color: #542680;
        background: transparent;
    }
    .btn-hero-outline:hover {
        border-color: #542680;
        background: rgba(84,38,128,0.08);
        color: #542680;
        transform: translateY(-2px);
    }

    .hero-stats {
        display: flex;
        gap: 2rem;
        margin-top: 2.5rem;
        animation: heroFadeUp 0.6s ease 0.8s both;
    }
    .hero-stat {
        display: flex;
        flex-direction: column;
    }
    .hero-stat-value {
        font-size: 1.5rem;
        font-weight: 800;
        color: #542680;
        line-height: 1.2;
    }
    .hero-stat-label {
        font-size: 0.78rem;
        color: rgba(33,28,49,0.5);
        font-weight: 500;
    }

    .hero-gallery {
        width: 100%;
        max-width: 375px;
        overflow: hidden;
    }
    .hero-gallery-track {
        display: flex;
        flex-direction: column;
        gap: 12px;
        will-change: transform;
    }
    .hero-gallery-item {
        flex: 0 0 auto;
        width: 100%;
    }
    .hero-gallery-item img {
        width: 100%;
        height: auto;
        display: block;
        border-radius: 16px;
        box-shadow: 0 2px 8px rgba(33,28,49,0.1);
    }

    @media (max-width: 991.98px) {
        .hero-gallery {
            width: calc(min(60vw, 245px) + 80px);
            max-width: 325px;
            margin: 2.2rem auto 0;
        }
        .hero-gallery-track {
            flex-direction: row;
            gap: 10px;
            align-items: flex-start;
        }
        .hero-gallery-item {
            width: min(60vw, 245px);
        }
    }

    @media (max-width: 991.98px) {
        .hero-section { min-height: auto; padding: 3rem 1.5rem; }
        .hero-section .row { min-height: auto; }
        .hero-title { font-size: 2.4rem; text-align: center; }
        .hero-subtitle { text-align: center; margin-left: auto; margin-right: auto; }
        .hero-actions { justify-content: center; }
        .hero-stats { justify-content: center; }
        .hero-chip { margin-left: auto; margin-right: auto; }
    }
    @media (max-width: 767.98px) {
        .hero-title { font-size: 1.8rem; }
        .hero-subtitle { font-size: 0.95rem; }
        .hero-actions { flex-direction: row; width: 100%; gap: 0.6rem; }
        .btn-hero-primary,
        .btn-hero-outline { width: auto; justify-content: center; padding: 0.7rem 1.2rem; font-size: 0.85rem; }
        .hero-stats { gap: 1.5rem; }
        .hero-stat-value { font-size: 1.2rem; }
    }
</style>

<script>
    (function () {
        var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduced) { return; }

        var PAUSE = 2500, DUR = 1300;
        var EASE = 'cubic-bezier(.19,1,.22,1)';
        var PEEK = 40;

        function createStepper(box) {
            var track = box.querySelector('.hero-gallery-track');
            if (!track) { return { start: function () {}, resume: function () {}, stop: function () {} }; }
            var cards = track.children;
            var n = cards.length - 1;
            if (n < 1) { return { start: function () {}, resume: function () {}, stop: function () {} }; }

            var step = 0, timer = null, offsets = [], axis = 'v', ready = false;
            var N = cards.length - 3;
            var nStart = 1;
            var nLast = 1 + N;

            function measure() {
                var i, h, maxH = 0;
                for (i = 0; i < cards.length; i++) {
                    h = cards[i].offsetHeight;
                    if (h > maxH) { maxH = h; }
                }
                if (!maxH) { return false; }
                axis = window.innerWidth >= 992 ? 'v' : 'h';
                offsets = [];
                if (axis === 'v') {
                    box.style.height = (maxH + 2 * PEEK) + 'px';
                    for (i = 0; i < cards.length; i++) {
                        offsets.push(cards[i].offsetTop - PEEK);
                    }
                } else {
                    box.style.height = maxH + 'px';
                    var pitch = cards.length > 1
                        ? cards[1].offsetLeft - cards[0].offsetLeft
                        : cards[0].offsetWidth;
                    for (i = 0; i < cards.length; i++) {
                        offsets.push(i * pitch - PEEK);
                    }
                }
                ready = true;
                return true;
            }

            function translate(s, dur) {
                track.style.transition = dur ? 'transform ' + dur + 'ms ' + EASE : 'none';
                track.style.transform = axis === 'v'
                    ? 'translateY(-' + offsets[s] + 'px)'
                    : 'translateX(-' + offsets[s] + 'px)';
            }

            function go() {
                step++;
                if (step === nLast) {
                    translate(step, DUR);
                    setTimeout(function () {
                        translate(nStart, 0);
                        step = nStart;
                    }, DUR + 40);
                } else {
                    translate(step, DUR);
                }
                timer = setTimeout(go, PAUSE + DUR);
            }

            function schedule() {
                clearTimeout(timer);
                timer = setTimeout(go, PAUSE + DUR);
            }

            return {
                start: function () {
                    if (!measure()) {
                        ready = false;
                        return;
                    }
                    translate(nStart, 0);
                    step = nStart;
                    clearTimeout(timer);
                    timer = setTimeout(go, PAUSE);
                },
                resume: function () {
                    if (timer) { return; }
                    if (!ready && !measure()) { return; }
                    schedule();
                },
                stop: function () {
                    clearTimeout(timer);
                    timer = null;
                }
            };
        }

        var steppers = [];
        function refresh() {
            steppers.forEach(function (s) { s.stop(); s.start(); });
        }
        [].forEach.call(document.querySelectorAll('.hero-gallery'), function (box) {
            var s = createStepper(box);
            steppers.push(s);
            box.addEventListener('mouseenter', function () { s.stop(); });
            box.addEventListener('mouseleave', function () { s.resume(); });
            [].forEach.call(box.querySelectorAll('img'), function (img) {
                img.addEventListener('load', refresh);
            });
        });
        window.addEventListener('load', refresh);
        window.addEventListener('resize', refresh);
        refresh();
    })();
</script>

<!-- Evenements a la une (carrousel) -->
@if($evenementsUne->isNotEmpty())
<section class="section-une">
    <div class="container">
        <div class="section-header">
            <span class="section-tag">{{ __("À la une") }}</span>
            <h2>{{ __("Nos événements phares") }}</h2>
            <p>{{ __("Découvrez les événements mis en avant par PaxEvent") }}</p>
        </div>
        <div id="carouselALaUne" class="carousel slide carousel-fade" data-bs-ride="true" data-bs-interval="5000">
            <div class="carousel-inner">
                @foreach($evenementsUne as $index => $evenement)
                    @php
                        $placesRestantes = $evenement->placesRestantesTotales();
                        $estComplet = $evenement->estComplet();
                        $prixDernier = $evenement->prixAPartirDe();
                        $textes = $evenement->getTextes();
                        $venteCloturee = $evenement->etatVitrine() === 'cloturee';
                    @endphp
                    <div class="carousel-item {{ $index === 0 ? 'active' : '' }}">
                        <a href="{{ route('evenements.public.show', $evenement) }}" class="une-slide">
                            <div class="une-img">
                                @if($evenement->image)
                                    <img src="{{ asset('storage/' . $evenement->image) }}" alt="{{ $evenement->titre }}" loading="lazy" onerror="this.parentElement.innerHTML='<div class=une-placeholder><i class=bi bi-calendar-event></i></div>'">
                                @else
                                    <div class="une-placeholder">
                                        <i class="bi bi-calendar-event"></i>
                                    </div>
                                @endif
                                <div class="une-overlay"></div>
                                <div class="une-badges">
                                    @if($evenement->categorie)
                                        <span class="une-badge">{{ ucfirst($evenement->categorie) }}</span>
                                    @endif
                                    @if($evenement->etatVitrine() === 'bientot')
                                        <span class="une-badge" style="background:#6b6474;color:#fff;">{{ __("Billetterie bientôt ouverte") }}</span>
                                    @elseif($venteCloturee)
                                        <span class="une-badge une-badge-danger">{{ $textes['cloturee'] }}</span>
                                    @elseif($estComplet)
                                        <span class="une-badge une-badge-danger">{{ __("Complet") }}</span>
                                    @endif
                                </div>
                                <div class="une-content">
                                    <h3 class="une-title">{{ $evenement->titre }}</h3>
                                    <p class="une-meta">
                                        <i class="bi bi-calendar3"></i> {{ $evenement->date_event->isoFormat(__('dddd D MMMM YYYY [à] HH:mm')) }}
                                        <span class="une-sep">•</span>
                                        <i class="bi bi-geo-alt"></i> {{ $evenement->lieu }}
                                    </p>
                                    <div class="une-cta-row">
                                        @if($evenement->etatVitrine() === 'bientot')
                                            {{-- Billetterie pas encore ouverte : pas de prix affiché --}}
                                        @elseif($evenement->gratuit)
                                            <span class="une-price">{{ __('Entrée') }} <strong>{{ __('Gratuit') }}</strong></span>
                                        @elseif($prixDernier)
                                            <span class="une-price">{{ __('À partir de') }} <strong>{{ number_format($prixDernier, 0, ',', ' ') }} F</strong></span>
                                        @elseif($prixDernier !== null)
                                            <span class="une-price">{{ __('Entrée') }} <strong>{{ __('Gratuit') }}</strong></span>
                                        @else
                                            <span class="une-price text-muted">{{ __("Tarifs non configurés") }}</span>
                                        @endif
                                        @if($evenement->etatVitrine() === 'bientot')
                                            <span class="une-cta" style="background:#e6e3eb;color:#6b6474;">
                                                <i class="bi bi-clock me-1"></i> {{ __("Billetterie bientôt ouverte") }}
                                            </span>
                                        @elseif(!$venteCloturee && !$estComplet)
                                            <span class="une-cta">
                                                <i class="bi bi-{{ $evenement->gratuit ? 'check-circle' : 'ticket-perforated' }} me-1"></i>
                                                {{ $evenement->gratuit ? $textes['participer_gratuit'] : $textes['acheter'] }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
            @if($evenementsUne->count() > 1)
                <button class="carousel-control-prev" type="button" data-bs-target="#carouselALaUne" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">{{ __("Précédent") }}</span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#carouselALaUne" data-bs-slide="next">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">{{ __("Suivant") }}</span>
                </button>
                <div class="carousel-indicators">
                    @foreach($evenementsUne as $index => $evenement)
                        <button type="button" data-bs-target="#carouselALaUne" data-bs-slide-to="{{ $index }}" class="{{ $index === 0 ? 'active' : '' }}" aria-current="{{ $index === 0 ? 'true' : 'false' }}"></button>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</section>

<style>
.section-une {
    padding: 3.5rem 0;
    background: linear-gradient(180deg, #f7f5f3 0%, #fff 100%);
}
.une-slide {
    display: block;
    border-radius: 20px;
    overflow: hidden;
    text-decoration: none;
    box-shadow: 0 10px 40px rgba(33,28,49,0.12);
    transition: box-shadow 0.35s ease, transform 0.35s ease;
}
.une-slide:hover {
    box-shadow: 0 16px 50px rgba(84,38,128,0.22);
    transform: translateY(-4px);
}
.une-img {
    position: relative;
    height: 340px;
    overflow: hidden;
}
.une-img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.une-placeholder {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #542680, #9972B0);
    color: #fff;
    font-size: 4rem;
}
.une-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(33,28,49,0) 20%, rgba(33,28,49,0.6) 45%, rgba(33,28,49,0.9) 68%, rgba(33,28,49,0.97) 100%);
}
.une-badges {
    position: absolute;
    top: 14px;
    left: 14px;
    display: flex;
    gap: 0.5rem;
    z-index: 2;
}
.une-badge {
    padding: 0.3rem 0.9rem;
    background: rgba(255,255,255,0.95);
    color: #542680;
    font-size: 0.7rem;
    font-weight: 700;
    border-radius: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.12);
}
.une-badge-danger {
    background: #dc3545;
    color: #fff;
}
.une-content {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    padding: 1.5rem 2rem;
    z-index: 2;
    color: #fff;
}
.une-title {
    font-size: 1.6rem;
    font-weight: 800;
    margin: 0 0 0.35rem;
    color: #fff;
    text-shadow: 0 2px 8px rgba(0,0,0,0.4);
}
.une-meta {
    font-size: 0.9rem;
    margin: 0 0 0.9rem;
    text-shadow: 0 1px 4px rgba(0,0,0,0.6);
}
.une-meta i { margin-right: 0.3rem; }
.une-sep { margin: 0 0.6rem; opacity: 0.6; }
.une-cta-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
}
.une-price {
    font-size: 0.95rem;
}
.une-price strong {
    font-size: 1.2rem;
    color: #FED514;
}
.une-cta {
    display: inline-flex;
    align-items: center;
    padding: 0.6rem 1.4rem;
    background: linear-gradient(135deg, #FED514, #f0c40f);
    color: #211C31;
    font-weight: 800;
    font-size: 0.85rem;
    border-radius: 10px;
    box-shadow: 0 4px 16px rgba(254,213,20,0.35);
    transition: transform 0.2s;
}
.une-slide:hover .une-cta {
    transform: translateY(-2px);
}
.carousel-indicators [data-bs-target] {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background-color: #542680;
    opacity: 0.35;
}
.carousel-indicators .active {
    opacity: 1;
}
.carousel-control-prev,
.carousel-control-next {
    width: 8%;
}
@media (max-width: 767.98px) {
    .une-img { height: 300px; }
    .une-content { padding: 1.1rem 1.2rem; }
    .une-title { font-size: 1.25rem; }
    .une-meta { font-size: 0.8rem; }
    .une-cta-row { flex-wrap: nowrap; gap: 0.5rem; }
    .une-price { font-size: 0.8rem; white-space: nowrap; }
    .une-price strong { font-size: 1rem; }
    .une-cta { padding: 0.45rem 0.8rem; font-size: 0.8rem; white-space: nowrap; }
    .section-une { padding: 2.5rem 0; }
}
</style>
@endif

<!-- Evenements a venir -->
<section class="section-events">
    <div class="container">
        <!-- Barre de recherche, catégories et choix d'affichage (même style que la page Événements) -->
        <div class="outils-evenements">
        <form action="{{ route('accueil') }}#evenements" method="GET" class="filter-search" id="evenements">
            <div class="search-wrap">
                <i class="bi bi-search search-icon"></i>
                <input type="search" name="q" id="accueilSearchInput" class="search-input" placeholder="{{ __('Nom, catégorie, lieu...') }}" value="{{ $q ?? '' }}" autocomplete="off" @if($q) autofocus @endif>
                <button type="submit" class="search-go">{{ __("Rechercher") }}</button>
            </div>
            @if($selectedCategorie)
                <input type="hidden" name="categorie" value="{{ $selectedCategorie }}">
            @endif
        </form>
        <div class="filtres-barre">
            @if($categoriesFiltre->isNotEmpty())
                <nav class="cats-defile" aria-label="{{ __('Catégories') }}">
                    <a href="{{ route('accueil', array_filter(['q' => $q])) }}#evenements" class="cat-pill {{ $selectedCategorie ? '' : 'active' }}">{{ __("Toutes") }}</a>
                    @foreach($categoriesFiltre as $cat)
                        <a href="{{ route('accueil', array_filter(['categorie' => $cat, 'q' => $q])) }}#evenements" class="cat-pill {{ $selectedCategorie === $cat ? 'active' : '' }}">{{ __($cat) }}</a>
                    @endforeach
                </nav>
            @endif
            <div class="vue-choix" role="group" aria-label="{{ __('Affichage') }}">
                <button type="button" class="vue-btn active" data-vue="cartes" aria-pressed="true" title="{{ __('Afficher en cartes') }}"><i class="bi bi-grid-3x2-gap"></i></button>
                <button type="button" class="vue-btn" data-vue="liste" aria-pressed="false" title="{{ __('Afficher en liste') }}"><i class="bi bi-list-ul"></i></button>
            </div>
        </div>
        </div>
        <script>
            // Recherche automatique : envoie le formulaire après une courte pause de saisie.
            (function () {
                const input = document.getElementById('accueilSearchInput');
                if (!input) return;
                const initiale = input.value.trim();
                let minuterie;
                input.addEventListener('input', function () {
                    clearTimeout(minuterie);
                    minuterie = setTimeout(function () {
                        const valeur = input.value.trim();
                        if (valeur === initiale || (valeur.length > 0 && valeur.length < 2)) return;
                        input.form.submit();
                    }, 500);
                });
                if (document.activeElement === input) {
                    const n = input.value.length;
                    input.setSelectionRange(n, n);
                }
            })();
        </script>

        @if($evenementsVedettes->isNotEmpty())
            <div class="events-grid" id="eventsGrid">
                @foreach($evenementsVedettes as $evenement)
                    @php
                        $placesRestantes = $evenement->placesRestantesTotales();
                        $estComplet = $evenement->estComplet();
                        $remplissage = (int) round($evenement->tauxRemplissage());
                        $prixDernier = $evenement->prixAPartirDe();
                        $textes = $evenement->getTextes();
                        $venteCloturee = $evenement->etatVitrine() === 'cloturee';
                    @endphp
                    <div class="event-col">
                        <a href="{{ route('evenements.public.show', $evenement) }}" class="ev-card">
                            <div class="ev-img">
                                @if($evenement->image)
                                    <img src="{{ asset('storage/' . $evenement->image) }}" alt="{{ $evenement->titre }}" loading="lazy" onerror="this.parentElement.innerHTML='<div class=ev-img-placeholder><i class=bi bi-calendar-event></i></div>'">
                                @else
                                    <div class="ev-img-placeholder">
                                        <i class="bi bi-calendar-event"></i>
                                    </div>
                                @endif
                                @if($evenement->categorie)
                                    <span class="ev-badge">{{ ucfirst($evenement->categorie) }}</span>
                                @endif
                                @if($evenement->etatVitrine() === 'bientot')
                                    <span class="ev-badge" style="background: rgba(107,100,116,0.92); color: #fff;">{{ __("Billetterie bientôt ouverte") }}</span>
                                @elseif($venteCloturee)
                                    <span class="ev-badge" style="background: rgba(231,76,60,0.9); color: #fff;">{{ $textes['cloturee'] }}</span>
                                @elseif($estComplet)
                                    <span class="ev-badge ev-badge-complet">{{ __("Complet") }}</span>
                                @endif
                                <div class="ev-img-overlay">
                                    <span class="ev-img-btn">{{ __("Voir les détails") }} <i class="bi bi-arrow-right"></i></span>
                                </div>
                            </div>
                            <div class="ev-body">
                                <h6 class="ev-title">{{ $evenement->titre }}</h6>
                                <p class="ev-meta">
                                    <i class="bi bi-calendar3"></i> {{ $evenement->date_event->isoFormat('D MMM YYYY') }}<br>
                                    <i class="bi bi-geo-alt"></i> {{ Str::limit($evenement->lieu, 25) }}
                                </p>
                                @if($evenement->etatVitrine() === 'bientot')
                                    {{-- Billetterie pas encore ouverte : pas de prix affiché --}}
                                @elseif($evenement->gratuit)
                                    <div class="ev-price">{{ __('Entrée') }} <strong>{{ __('Gratuit') }}</strong></div>
                                @elseif($prixDernier)
                                    <div class="ev-price">{{ __('À partir de') }} <strong>{{ number_format($prixDernier, 0, ',', ' ') }} F</strong></div>
                                @elseif($prixDernier !== null)
                                    <div class="ev-price">{{ __('Entrée') }} <strong>{{ __('Gratuit') }}</strong></div>
                                @else
                                    <div class="ev-price"><span class="text-muted">{{ __("Tarifs non configurés") }}</span></div>
                                @endif
                                <div class="ev-gauge">
                                    <div class="d-flex justify-content-between" style="font-size:0.68rem;">
                                        <span>{{ $evenement->libellePlaces() }}</span>
                                        <span>{{ $remplissage }}%</span>
                                    </div>
                                    <div class="gauge-track"><div class="gauge-fill" style="width:{{ min($remplissage,100) }}%"></div></div>
                                </div>
                                @if($evenement->etatVitrine() === 'bientot')
                                    <span class="ev-btn disabled"><i class="bi bi-clock me-1"></i> {{ __("Billetterie bientôt ouverte") }}</span>
                                @elseif($venteCloturee)
                                    <span class="ev-btn disabled"><i class="bi bi-lock me-1"></i> {{ $textes['cloturee'] }}</span>
                                @elseif($estComplet)
                                    <span class="ev-btn disabled">{{ __("Complet") }}</span>
                                @else
                                    <span class="ev-btn">
                                        @if($evenement->gratuit)
                                            <i class="bi bi-check-circle me-1"></i> {{ $textes['participer_gratuit'] }}
                                        @else
                                            <i class="bi bi-ticket-perforated me-1"></i> {{ $textes['acheter'] }}
                                        @endif
                                    </span>
                                @endif
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        @else
            <div class="empty-state">
                <i class="bi bi-calendar-x"></i>
                <h5>{{ __("Aucun événement disponible") }}</h5>
                <p>{{ __("Revenez plus tard pour découvrir nos prochains événements.") }}</p>
                @if($q || $selectedCategorie || $selectedDate)
                    <a href="{{ route('accueil') }}" class="btn-outline"><i class="bi bi-arrow-left me-1"></i> {{ __("Voir tous les événements") }}</a>
                @endif
            </div>
        @endif

        @if($evenementsVedettes->isNotEmpty())
            <div class="text-center mt-5">
                <a href="{{ route('evenements.public') }}" class="btn-outline btn-outline-lg">{{ __("Voir tous les événements") }} <i class="bi bi-arrow-right ms-1"></i></a>
        
        @endif

        {{-- Événements passés : mêmes cartes, grisées, sans achat --}}
        @if($evenementsPasses->isNotEmpty())
            <div class="section-header mt-5 pt-4" id="evenements-passes">
                <span class="section-tag"><i class="bi bi-clock-history me-1"></i> {{ __("Ils ont déjà eu lieu") }}</span>
                <h2>{{ __("Événements passés") }}</h2>
                <p>{{ __("Revivez les derniers événements organisés sur PaxEvent") }}</p>
            </div>
            <div class="events-grid events-passes">
                @foreach($evenementsPasses as $evenement)
                    @php $prixDernier = $evenement->prixAPartirDe(); @endphp
                    <div class="event-col">
                        <a href="{{ route('evenements.public.show', $evenement) }}" class="ev-card">
                            <div class="ev-img">
                                @if($evenement->image)
                                    <img src="{{ asset('storage/' . $evenement->image) }}" alt="{{ $evenement->titre }}" loading="lazy" onerror="this.parentElement.innerHTML='<div class=ev-img-placeholder><i class=bi bi-calendar-event></i></div>'">
                                @else
                                    <div class="ev-img-placeholder"><i class="bi bi-calendar-event"></i></div>
                                @endif
                                @if($evenement->categorie)
                                    <span class="ev-badge">{{ ucfirst($evenement->categorie) }}</span>
                                @endif
                                <span class="ev-badge ev-badge-termine">{{ __("Terminé") }}</span>
                                <div class="ev-img-overlay">
                                    <span class="ev-img-btn">{{ __("Voir les détails") }} <i class="bi bi-arrow-right"></i></span>
                                </div>
                            </div>
                            <div class="ev-body">
                                <h6 class="ev-title">{{ $evenement->titre }}</h6>
                                <p class="ev-meta">
                                    <i class="bi bi-calendar3"></i> {{ $evenement->date_event->isoFormat('D MMM YYYY') }}<br>
                                    <i class="bi bi-geo-alt"></i> {{ Str::limit($evenement->lieu, 25) }}
                                </p>
                                @if($evenement->gratuit || $prixDernier === 0.0 || $prixDernier === 0)
                                    <div class="ev-price">{{ __('Entrée') }} <strong>{{ __('Gratuit') }}</strong></div>
                                @elseif($prixDernier)
                                    <div class="ev-price">{{ __('À partir de') }} <strong>{{ number_format($prixDernier, 0, ',', ' ') }} F</strong></div>
                                @endif
                                @if($bilan = $evenement->bilanVentes())
                                    <p class="ev-meta mb-2"><i class="bi bi-people"></i> {{ $bilan }}</p>
                                @endif
                                <span class="ev-btn disabled"><i class="bi bi-clock-history me-1"></i> {{ __("Événement passé") }}</span>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
<script>
    // Affichage en cartes (par défaut) ou en liste, choix mémorisé
    (function () {
        const grille = document.getElementById('eventsGrid');
        const boutons = document.querySelectorAll('.vue-btn');
        if (!grille) { document.querySelector('.vue-choix')?.setAttribute('hidden', ''); return; }
        function appliquer(vue) {
            grille.classList.toggle('mode-liste', vue === 'liste');
            boutons.forEach(b => {
                const actif = b.dataset.vue === vue;
                b.classList.toggle('active', actif);
                b.setAttribute('aria-pressed', actif);
            });
        }
        let vue = 'cartes';
        try { vue = localStorage.getItem('accueilVue') === 'liste' ? 'liste' : 'cartes'; } catch (e) {}
        appliquer(vue);
        boutons.forEach(b => b.addEventListener('click', function () {
            appliquer(b.dataset.vue);
            try { localStorage.setItem('accueilVue', b.dataset.vue); } catch (e) {}
        }));
    })();
</script>
</section>

<!-- Annonce de l'application PaxAgent -->
<section class="section-app">
    <div class="container">
        <div class="app-band">
            <div class="app-texte app-reveal">
                <span class="app-chip"><i class="bi bi-phone me-1"></i> {{ __("Nouveau") }}</span>
                <h2 class="app-titre"><span class="app-titre-pax">Pax</span><span class="app-titre-agent"><span class="app-titre-a">A</span>gent</span></h2>
                <p class="app-sous-titre" id="appSousTitre">{{ __("L'application mobile dédiée à vos agents de vente et de scan sur le terrain.") }}</p>
                <div class="app-acces">
                    <a href="{{ route('inscriptions.organisateur') }}" class="app-acces-btn">
                        <span class="app-acces-point"></span><span class="app-acces-texte">{{ __('Disponible dans') }} <br class="app-acces-br">{{ __('votre tableau de bord') }}</span> <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
            <div class="app-visuel app-reveal">
                <div class="app-scene" role="img" aria-label="{{ __("Deux écrans de l'application mobile PaxAgent") }}">
                    <img class="app-cercle" src="{{ asset('images/paxagent-cercle.webp') }}" alt="" width="900" height="900" loading="lazy">
                    <img class="app-tel app-tel-arriere" src="{{ asset('images/paxagent-interface2.webp') }}" alt="" width="520" height="1310" loading="lazy">
                    <img class="app-tel app-tel-avant" src="{{ asset('images/paxagent-interface1.webp') }}" alt="" width="520" height="1198" loading="lazy">
                </div>
            </div>
        </div>
    </div>
</section>
<script>
    // Lance les animations PaxAgent quand la section arrive à l'écran.
    (function () {
        const blocs = document.querySelectorAll('.section-app .app-reveal');
        if (!('IntersectionObserver' in window)) { blocs.forEach(b => b.classList.add('visible')); return; }
        const obs = new IntersectionObserver(function (entrees) {
            entrees.forEach(function (e) {
                if (e.isIntersecting) { e.target.classList.add('visible'); obs.unobserve(e.target); }
            });
        }, { threshold: 0.25 });
        blocs.forEach(b => obs.observe(b));

    })();
</script>

<style>
.section-app {
    padding: 1rem 0 5rem;
    background: #fff;
}
.app-band {
    display: grid;
    grid-template-columns: 1fr 1fr;
    align-items: center;
    gap: 2rem;
}
.app-chip {
    display: inline-flex;
    align-items: center;
    padding: 0.3rem 0.85rem;
    border-radius: 20px;
    background: #f1ebf6;
    color: #542680;
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
}
.app-titre {
    margin: 1rem 0 0.75rem;
    font-size: 5.2rem;
    line-height: 1;
    color: #211C31;
}
/* Polices de marque : Neometric Black et Asuyo Kowe une fois les licences
   commerciales obtenues ; en attendant, polices libres équivalentes. */
/* Asuyo : déposer le fichier dans public/fonts/ pour qu'il soit utilisé */
@font-face {
    font-family: 'Asuyo';
    src: url('{{ asset('fonts/Asuyo.woff2') }}') format('woff2'),
         url('{{ asset('fonts/Asuyo.ttf') }}') format('truetype'),
         url('{{ asset('fonts/Asuyo.otf') }}') format('opentype');
    font-display: swap;
}
.app-titre-pax {
    font-family: 'Neometric', 'Segoe UI', system-ui, -apple-system, sans-serif;
    font-weight: 800;
    font-style: italic;
    letter-spacing: -0.03em;
}
.app-titre-a {
    /* « A » en capitale bien marquée dans la police manuscrite */
    font-size: 1em;
    line-height: 0;
}
.app-titre-agent {
    font-family: 'Asuyo', 'Asuyo Kowe', 'Merienda', cursive;
    font-weight: 400;
    color: #542680;
    margin-left: 0.08em;
}
.app-sous-titre {
    max-width: 540px;
    min-height: 3em;
    margin: 0;
    font-size: 1.55rem;
    line-height: 1.5;
    color: #6b6474;
    transition: opacity .25s ease, transform .25s ease;
}
.app-acces { margin-top: 1.75rem; display: flex; flex-direction: column; align-items: flex-start; gap: .6rem; }
.app-acces-btn {
    display: inline-flex; align-items: center; gap: .6rem;
    padding: .8rem 1.4rem; border-radius: 999px;
    background: #542680; color: #fff; font-weight: 600; text-decoration: none;
    box-shadow: 0 10px 24px rgba(84,38,128,0.25); transition: transform .2s, box-shadow .2s;
}
.app-acces-btn:hover { color: #fff; transform: translateY(-2px); box-shadow: 0 14px 28px rgba(84,38,128,0.3); }
.app-acces-point { width: 8px; height: 8px; border-radius: 50%; background: #5fd3a5; box-shadow: 0 0 0 3px rgba(95,211,165,0.3); }
.app-acces-btn .bi { transition: transform .2s; }
.app-acces-br { display: none; }
@media (max-width: 575.98px) {
    .app-acces-br { display: inline; }
    .app-acces-texte { text-align: center; line-height: 1.3; }
}
.app-acces-btn:hover .bi { transform: translateX(4px); }
.app-texte.visible .app-acces { animation: app-monte 0.6s 0.55s both; }
.app-sous-titre.change { opacity: 0; transform: translateY(6px); }
.section-app { overflow: hidden; }
.app-visuel { position: relative; }
/* Scène 3D : cercle dégradé en fond, les trois écrans disposés en anneau */
.app-scene {
    position: relative;
    width: 100%;
    max-width: 480px;
    aspect-ratio: 1 / 1.05;
    margin: 0 auto;
    container-type: inline-size;
}
.app-cercle {
    position: absolute;
    left: 6%; top: 8%;
    width: 88%; height: auto;
    border-radius: 50%;
    /* Le cercle monte d'abord depuis le bas, puis les écrans arrivent */
    transform: translateY(60%) scale(0.85);
    opacity: 0;
    transition: transform 1s cubic-bezier(.2,.8,.2,1), opacity .7s ease;
}
/* Deux téléphones superposés, comme dans la vidéo : ils se croisent
   (l'avant descend pendant que l'arrière monte), puis reviennent. */
.app-tel {
    position: absolute;
    height: auto;
    opacity: 0;
    filter: drop-shadow(0 24px 30px rgba(33,28,49,0.28));
}
.app-tel-avant  { width: 42%; left: 18%; top: 4%;  z-index: 2; }
.app-tel-arriere { width: 36%; left: 50%; top: 14%; z-index: 1; }
.app-visuel.visible .app-cercle { transform: none; opacity: 1; }
/* Entrée (après le cercle) puis croisement en boucle */
.app-visuel.visible .app-tel-avant {
    animation: app-entree-avant 2s .9s cubic-bezier(.2,.8,.2,1) both,
               app-croise-avant 5s 2.9s ease-in-out infinite;
}
.app-visuel.visible .app-tel-arriere {
    animation: app-entree-arriere 2s .9s cubic-bezier(.2,.8,.2,1) both,
               app-croise-arriere 5s 2.9s ease-in-out infinite;
}
@keyframes app-entree-avant {
    from { opacity: 0; transform: translateY(-55%); }
    30%  { opacity: 1; }
    to   { opacity: 1; transform: none; }
}
@keyframes app-entree-arriere {
    from { opacity: 0; transform: translateY(55%); }
    30%  { opacity: 1; }
    to   { opacity: 1; transform: none; }
}
/* L'avant descend sous le niveau de l'arrière, l'arrière monte au-dessus : ils se croisent */
@keyframes app-croise-avant {
    0%, 100% { opacity: 1; transform: translate(0, 0); }
    50%      { opacity: 1; transform: translate(-3%, 14%); }
}
@keyframes app-croise-arriere {
    0%, 100% { opacity: 1; transform: translate(0, 0); }
    50%      { opacity: 1; transform: translate(4%, -16%); }
}

/* Apparition au défilement */
.app-reveal {
    opacity: 0;
    transform: translateY(30px);
    transition: opacity 0.8s ease, transform 0.8s cubic-bezier(.2,.7,.2,1);
}
.app-visuel.app-reveal { transform: translateY(40px) scale(0.92); transition-delay: 0.15s; }
.app-reveal.visible { opacity: 1; transform: none; }
.app-texte.visible .app-chip  { animation: app-monte 0.6s 0.1s both; }
.app-texte.visible .app-titre { animation: app-monte 0.6s 0.25s both; }
.app-texte.visible .app-sous-titre { animation: app-monte 0.6s 0.4s both; }
@keyframes app-monte {
    from { opacity: 0; transform: translateY(16px); }
    to   { opacity: 1; transform: none; }
}
@media (prefers-reduced-motion: reduce) {
    .app-reveal { opacity: 1; transform: none; transition: none; }
    .app-cercle, .app-tel { opacity: 1 !important; transition: none !important; transform: none !important; }
    .app-tel, .app-texte * { animation: none !important; }
}
@media (max-width: 767.98px) {
    .app-band { grid-template-columns: 1fr; text-align: center; }
    .app-sous-titre { margin: 0 auto; }
    .app-acces { align-items: center; }
    .app-titre { font-size: 3.6rem; }
    .app-sous-titre { font-size: 1.25rem; min-height: 4.5em; }
    .app-scene { max-width: 340px; }
}

/* Billets physiques et bracelets */
.section-physique { padding: 3rem 0; background: linear-gradient(180deg, #f8f6f9 0%, #fff 100%); overflow: hidden; }
.physique-grille { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 2.5rem; align-items: center; }
.physique-badges { display: flex; flex-wrap: wrap; gap: 0.5rem; margin: 0.4rem 0 1rem; }
.physique-badge { display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.4rem 0.85rem; border-radius: 999px; background: linear-gradient(135deg, #542680, #7a3fb0); color: #fff; font-weight: 700; font-size: 0.9rem; white-space: nowrap; box-shadow: 0 4px 12px rgba(84,38,128,0.25); }
.physique-badge i { color: #FED514; font-size: 1rem; }
@media (max-width: 991.98px) { .physique-badges { justify-content: center; } }
.physique-texte h2 { font-size: 2.4rem; font-weight: 800; color: #211C31; margin: 0.25rem 0 0.6rem; line-height: 1.1; }
.physique-intro { color: rgba(33,28,49,0.65); font-size: 1.05rem; line-height: 1.65; margin-bottom: 1.5rem; max-width: 30rem; }
@media (max-width: 991.98px) { .physique-intro { margin-left: auto; margin-right: auto; } }
.physique-btn { border: 0; display: inline-flex; align-items: center; background: #542680; color: #fff; font-weight: 700; padding: 0.85rem 1.6rem; border-radius: 12px; text-decoration: none; transition: transform .15s, background .15s; }
.physique-btn:hover { background: #3f1c60; color: #fff; transform: translateY(-1px); }
.physique-actions { display: flex; flex-wrap: wrap; gap: .75rem; }
.physique-btn-clair { background: #fff; color: #542680; border: 2px solid rgba(84,38,128,.25); }
.physique-btn-clair:hover { background: #fff; color: #542680; border-color: #542680; }
@media (max-width: 991.98px) { .physique-actions { justify-content: center; } .physique-visuel { margin: 0 auto; max-width: 440px; } }

/* Visuel : 2 tickets en éventail + 2 bracelets devant, chacun flotte à son rythme */
.physique-visuel { position: relative; aspect-ratio: 16 / 10; max-width: 560px; margin-left: auto; width: 100%; }
.calque { position: absolute; height: auto; will-change: transform; filter: drop-shadow(0 22px 34px rgba(33,28,49,0.22)); }
/* Deux tickets tenus en éventail, debout et inclinés (comme une photo prise en main) */
.calque-paysage { left: -10%; top: 38%; width: 58%; --r: -70deg; z-index: 2; }
.calque-portrait { left: 4%; top: 30%; width: 58%; --r: -64deg; z-index: 1; }
.calque-bracelets { left: 55%; bottom: 6%; width: 45%; --r: 0deg; z-index: 3; filter: drop-shadow(0 26px 30px rgba(33,28,49,0.25)); }
.calque { transform: rotate(var(--r)); animation: flotte 7s ease-in-out infinite; }
.calque-portrait { animation-duration: 6s; animation-delay: -2s; }
.calque-bracelets { animation-duration: 8s; animation-delay: -4s; }
@keyframes flotte { 0%, 100% { transform: translateY(0) rotate(var(--r)); } 50% { transform: translateY(-14px) rotate(calc(var(--r) + 1.2deg)); } }
/* Entrée : les calques glissent en place à l'affichage de la section */
.physique-visuel.entree .calque { opacity: 0; }
.physique-visuel.visible .calque-paysage { animation: entree-droite .9s cubic-bezier(.2,.7,.2,1) both, flotte 7s ease-in-out .9s infinite; }
.physique-visuel.visible .calque-portrait { animation: entree-droite 1s cubic-bezier(.2,.7,.2,1) .15s both, flotte 6s ease-in-out 1.15s infinite; }
.physique-visuel.visible .calque-bracelets { animation: entree-gauche 1s cubic-bezier(.2,.7,.2,1) .3s both, flotte 8s ease-in-out 1.3s infinite; }
@keyframes entree-droite { from { opacity: 0; transform: translate(60px, 30px) rotate(calc(var(--r) + 6deg)); } to { opacity: 1; transform: rotate(var(--r)); } }
@keyframes entree-gauche { from { opacity: 0; transform: translate(-60px, 40px) rotate(-6deg); } to { opacity: 1; transform: rotate(var(--r)); } }
@media (prefers-reduced-motion: reduce) {
    .calque, .physique-visuel.visible .calque { animation: none !important; opacity: 1 !important; }
}
@media (max-width: 991.98px) {
    .section-physique { padding: 3rem 0; }
    .physique-grille { grid-template-columns: 1fr; gap: 1.5rem; text-align: center; }
    .physique-visuel { order: -1; }
    .physique-texte h2 { font-size: 1.9rem; }
}
/* Téléphone : le titre tient sur 2 lignes équilibrées */
@media (max-width: 575.98px) {
    .physique-texte h2 { font-size: clamp(1.35rem, 6.8vw, 1.85rem); letter-spacing: -0.02em; }
}

.section-events {
    padding: 3rem 0 5rem;
    background: #fff;
}
/* Événements passés : cartes atténuées */
.events-passes .ev-card { opacity: 0.88; }
.events-passes .ev-img img { filter: grayscale(35%); }
.ev-badge.ev-badge-termine { right: 10px; left: auto; background: #6c757d; color: #fff; }
.section-header {
    text-align: center;
    margin-bottom: 2.5rem;
}
.section-tag {
    display: inline-block;
    padding: 0.25rem 0.9rem;
    background: linear-gradient(135deg, rgba(84,38,128,0.1), rgba(84,38,128,0.05));
    border: 1px solid rgba(84,38,128,0.15);
    border-radius: 20px;
    color: #542680;
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 0.75rem;
}
.section-header h2 {
    font-size: 2rem;
    font-weight: 800;
    color: #211C31;
    margin: 0 0 0.3rem;
}
.section-header p {
    color: #6c757d;
    font-size: 0.95rem;
    margin: 0;
}

.filter-search { margin-bottom: 1rem; scroll-margin-top: 90px; }
/* Ordinateur : recherche, catégories et affichage sur une seule ligne */
@media (min-width: 992px) {
    .outils-evenements { display: flex; align-items: center; gap: 1rem; margin-bottom: 1.75rem; }
    .outils-evenements .filter-search { flex: 0 0 380px; margin: 0; }
    .outils-evenements .search-wrap { max-width: none; margin: 0; }
    .outils-evenements .filtres-barre { flex: 1; min-width: 0; margin: 0; }
    .outils-evenements .cats-defile > :first-child { margin-left: 0; }
    .outils-evenements .cats-defile > :last-child { margin-right: 0; }
    .outils-evenements .vue-btn { height: 42px; }
}
.search-wrap { position: relative; max-width: 560px; margin: 0 auto; }
.search-input::-webkit-search-cancel-button { display: none; }
.search-icon {
    position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
    color: #542680;
}
.search-input {
    width: 100%; padding: 0.75rem 7.2rem 0.75rem 2.6rem;
    border: 1.5px solid #542680; border-radius: 12px;
    font-size: 0.9rem; background: #fff; outline: none; transition: box-shadow .2s;
}
.search-input:focus { box-shadow: 0 0 0 3px rgba(84,38,128,0.15); }
.search-go {
    position: absolute; top: 50%; right: 5px; transform: translateY(-50%);
    height: 34px; padding: 0 .9rem; border: 0; border-radius: 9px;
    background: #542680; color: #fff; font-size: .8rem; font-weight: 700;
}
.search-go:hover { background: #3f1c60; }
.search-go:focus-visible { outline: 2px solid #542680; outline-offset: 2px; }
.filtres-barre { display: flex; align-items: center; gap: .75rem; margin-bottom: 1.5rem; }
.cats-defile {
    flex: 1; min-width: 0; display: flex; gap: .5rem; overflow-x: auto; padding: .25rem 0;
    -webkit-overflow-scrolling: touch; scrollbar-width: none;
}
.cats-defile::-webkit-scrollbar { display: none; }
.cats-defile > :first-child { margin-left: auto; }
.cats-defile > :last-child { margin-right: auto; }
.cat-pill {
    flex: 0 0 auto; padding: .4rem 1rem; border-radius: 999px; border: 1px solid #e2dde8;
    color: #4a4553; background: #fff; font-size: .85rem; text-decoration: none; white-space: nowrap; transition: all .2s;
}
.cat-pill:hover { border-color: #542680; color: #542680; }
.cat-pill.active { background: #542680; border-color: #542680; color: #fff; font-weight: 600; }
.vue-choix { display: flex; flex: none; border: 1px solid #e2dde8; border-radius: 10px; overflow: hidden; background: #fff; }
.vue-btn { width: 38px; height: 34px; border: 0; background: transparent; color: #7a7482; display: grid; place-items: center; }
.vue-btn + .vue-btn { border-left: 1px solid #e2dde8; }
.vue-btn.active { background: #f1ebf6; color: #542680; }
.vue-btn:focus-visible { outline: 2px solid #542680; outline-offset: -2px; }
@media (max-width: 575.98px) {
    .search-wrap { max-width: 82%; }
    .search-input { padding: .6rem 5rem .6rem 2rem; font-size: .78rem; border-radius: 9px; }
    .search-icon { left: 10px; font-size: .78rem; }
    .search-go { height: 30px; padding: 0 .55rem; font-size: .68rem; border-radius: 6px; right: 3px; }
}

/* Affichage en liste */
.events-grid.mode-liste { grid-template-columns: 1fr !important; gap: .75rem; }
.events-grid.mode-liste .ev-card { flex-direction: row; align-items: stretch; }
.events-grid.mode-liste .ev-img { flex: 0 0 200px; height: auto; min-height: 140px; }
.events-grid.mode-liste .ev-body { flex: 1; min-width: 0; display: grid; grid-template-columns: 1fr auto; column-gap: 1.5rem; align-content: center; }
.events-grid.mode-liste .ev-title, .events-grid.mode-liste .ev-meta, .events-grid.mode-liste .ev-gauge { grid-column: 1; }
.events-grid.mode-liste .ev-price, .events-grid.mode-liste .ev-btn { grid-column: 2; justify-self: end; align-self: center; }
.events-grid.mode-liste .ev-price { grid-row: 1 / span 2; }
.events-grid.mode-liste .ev-btn { grid-row: 3; }
@media (max-width: 575.98px) {
    .events-grid.mode-liste .ev-img { flex-basis: 110px; min-height: 0; }
    .events-grid.mode-liste .ev-body { display: block; padding: .7rem .8rem; }
    .events-grid.mode-liste .ev-gauge, .events-grid.mode-liste .ev-btn, .events-grid.mode-liste .ev-img-overlay { display: none; }
    .events-grid.mode-liste .ev-title { font-size: .9rem; }
}
.btn-search {
    background: linear-gradient(135deg, #542680, #9972B0);
    color: #fff;
    border: none;
    border-radius: 12px;
    padding: 0.65rem 1.2rem;
    font-size: 0.9rem;
    transition: all 0.2s;
    box-shadow: 0 2px 8px rgba(84,38,128,0.25);
}
.btn-search:hover { transform: translateY(-1px); box-shadow: 0 4px 14px rgba(84,38,128,0.35); }
.btn-clear {
    display: inline-flex;
    align-items: center;
    padding: 0.65rem 0.9rem;
    border: 1.5px solid #e5e5e5;
    border-radius: 12px;
    color: #6c757d;
    text-decoration: none;
    font-size: 0.85rem;
    transition: all 0.2s;
    background: #fff;
}
.btn-clear:hover { border-color: #dc3545; color: #dc3545; background: rgba(220,53,69,0.03); }

.events-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1.5rem;
}
@media (max-width: 1100px) { .events-grid { grid-template-columns: repeat(3, 1fr); } }
@media (max-width: 820px) { .events-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 520px) { .events-grid { grid-template-columns: 1fr; } }

.event-col { display: flex; }
.ev-card {
    display: flex;
    flex-direction: column;
    width: 100%;
    border-radius: 16px;
    overflow: hidden;
    background: #fff;
    border: 1px solid #eee;
    text-decoration: none;
    transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
}
.ev-card:hover {
    box-shadow: 0 12px 40px rgba(0,0,0,0.1);
    transform: translateY(-6px);
    border-color: transparent;
}
.ev-img {
    position: relative;
    height: 160px;
    overflow: hidden;
    background: #f0eeec;
}
.ev-img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.5s ease;
}
.ev-card:hover .ev-img img {
    transform: scale(1.08);
}
.ev-img-placeholder {
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #542680, #542680);
    color: #fff;
    font-size: 2.5rem;
}
.ev-badge {
    position: absolute;
    top: 10px;
    left: 10px;
    background: rgba(255,255,255,0.95);
    color: #542680;
    font-size: 0.65rem;
    font-weight: 700;
    padding: 0.25rem 0.7rem;
    border-radius: 10px;
    backdrop-filter: blur(8px);
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}
.ev-badge-complet {
    left: auto;
    right: 10px;
    background: #dc3545;
    color: #fff;
}
.ev-img-overlay {
    position: absolute;
    inset: 0;
    background: rgba(0,0,0,0.35);
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.3s;
}
.ev-card:hover .ev-img-overlay {
    opacity: 1;
}
.ev-img-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.5rem 1.2rem;
    background: rgba(255,255,255,0.95);
    border-radius: 10px;
    color: #542680;
    font-weight: 700;
    font-size: 0.82rem;
    transform: translateY(10px);
    transition: transform 0.3s;
}
.ev-card:hover .ev-img-btn {
    transform: translateY(0);
}
.ev-body {
    padding: 1rem 1.1rem;
    display: flex;
    flex-direction: column;
    flex: 1;
    position: relative;
}
.ev-title {
    font-size: 0.9rem;
    font-weight: 700;
    color: #211C31;
    margin: 0 0 0.4rem;
    line-height: 1.3;
    transition: color 0.2s;
}
.ev-card:hover .ev-title {
    color: #542680;
}
.ev-meta {
    font-size: 0.78rem;
    color: #6c757d;
    margin: 0 0 0.6rem;
    line-height: 1.5;
}
.ev-meta i { margin-right: 0.3rem; color: #542680; }
.ev-price {
    font-size: 0.82rem;
    margin-bottom: 0.5rem;
}
.ev-price strong {
    font-size: 1.05rem;
    color: #542680;
}
.ev-gauge {
    margin-bottom: 0.7rem;
}
.gauge-track {
    height: 5px;
    background: #f0eeec;
    border-radius: 4px;
    margin-top: 3px;
    overflow: hidden;
}
.gauge-fill {
    height: 100%;
    border-radius: 4px;
    background: linear-gradient(90deg, #542680, #9972B0);
    transition: width 0.3s;
}
.ev-btn {
    display: block;
    width: 100%;
    padding: 0.45rem;
    border-radius: 10px;
    font-size: 0.8rem;
    font-weight: 700;
    text-align: center;
    background: linear-gradient(135deg, #542680, #9972B0);
    color: #fff;
    transition: all 0.25s;
    margin-top: auto;
    box-shadow: 0 2px 8px rgba(84,38,128,0.2);
    letter-spacing: 0.2px;
}
.ev-btn:hover { background: linear-gradient(135deg, #3d1a5c, #542680); transform: translateY(-1px); box-shadow: 0 4px 14px rgba(84,38,128,0.3); }
.ev-btn.disabled {
    background: #adb5bd;
    box-shadow: none;
    pointer-events: none;
}

.empty-state {
    text-align: center;
    padding: 4rem 0;
}
.empty-state i {
    font-size: 3.5rem;
    color: #d0d0d0;
    display: block;
    margin-bottom: 1rem;
}
.empty-state h5 { color: #6c757d; margin-bottom: 0.3rem; }
.empty-state p { color: #9a9a9a; font-size: 0.9rem; }

.btn-outline {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.6rem 1.6rem;
    border: 2px solid #542680;
    border-radius: 12px;
    color: #542680;
    font-weight: 700;
    font-size: 0.88rem;
    text-decoration: none;
    transition: all 0.25s;
}
.btn-outline:hover { background: rgba(84,38,128,0.06); transform: translateY(-2px); box-shadow: 0 4px 14px rgba(84,38,128,0.12); }
.btn-outline-lg {
    padding: 0.75rem 2rem;
    font-size: 0.95rem;
}
</style>

<!-- Comment ca marche -->
{{-- Nos types de billets : e-tickets, tickets imprimés et bracelets --}}
<section class="section-physique" id="nos-billets">
    <div class="container">
        <div class="physique-grille">
            <div class="physique-texte">
                <span class="section-tag">{{ __("Nos billets") }}</span>
                <h2><span style="white-space:nowrap;">{{ __("Tickets, Bracelets et") }}</span><br>{{ __("Terminaux POS") }}</h2>
                <div class="physique-badges">
                    <span class="physique-badge"><i class="bi bi-person-dash"></i>{{ __("Sans compte") }}</span>
                    <span class="physique-badge"><i class="bi bi-file-earmark-pdf"></i>{{ __("PDF imprimable") }}</span>
                    <span class="physique-badge"><i class="bi bi-ticket-perforated"></i>{{ __("Bracelet Tyvek") }}</span>
                    <span class="physique-badge"><i class="bi bi-printer"></i>{{ __("POS + imprimante") }}</span>
                    <span class="physique-badge"><i class="bi bi-qr-code"></i>{{ __("QR unique") }}</span>
                </div>
                <p class="physique-intro">
                    {{ __("Imprimez vos tickets ou louez nos terminaux : chaque entrée est scannée via PaxAgent.") }}
                </p>
                <div class="physique-actions">
                    <a href="{{ route('inscriptions.organisateur') }}" class="physique-btn">
                        {{ __("Créer mon événement") }} <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                    <a href="https://wa.me/22962836629?text={{ rawurlencode(__('Bonjour PaxEvent, je souhaite générer des QR codes personnalisés pour mon événement.')) }}" class="physique-btn physique-btn-clair" target="_blank" rel="noopener">
                        <i class="bi bi-qr-code me-2"></i>{{ __("Générer mes QR codes") }}
                    </a>
                </div>
            </div>
            <div class="physique-visuel" role="img" aria-label="{{ __('Deux tickets et deux bracelets PaxEvent avec QR code') }}">
                <img class="calque calque-paysage" src="{{ asset('images/visuels/ticket-standard.webp') }}" alt="" width="1000" height="366" loading="lazy">
                <img class="calque calque-portrait" src="{{ asset('images/visuels/ticket-standard.webp') }}" alt="" width="1000" height="366" loading="lazy">
                <img class="calque calque-bracelets" src="{{ asset('images/visuels/bracelets-duo.webp') }}" alt="" width="1160" height="940" loading="lazy">
            </div>
        </div>
    </div>
</section>

<script>
    // Les calques du visuel « Billets physiques » glissent en place quand la section apparaît
    (function () {
        const v = document.querySelector('.physique-visuel');
        if (!v || !('IntersectionObserver' in window) || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        v.classList.add('entree');
        const montrer = function () { v.classList.add('visible'); };
        const obs = new IntersectionObserver(function (entrees) {
            if (entrees.some(e => e.isIntersecting)) { montrer(); obs.disconnect(); }
        }, { threshold: 0.1 });
        obs.observe(v);
        // Sécurité : jamais de visuel invisible (déjà à l'écran, ou observateur muet)
        const r = v.getBoundingClientRect();
        if (r.top < innerHeight && r.bottom > 0) montrer();
        setTimeout(function () { if (!v.classList.contains('visible') && v.getBoundingClientRect().top < innerHeight) montrer(); }, 1500);
    })();
</script>


<section class="section-steps">
    <div class="container">
        <div class="section-header">
            <span class="section-tag section-tag-light">{{ __("Fonctionnement") }}</span>
            <h2 style="color: #211C31;">{{ __("Comment ça marche ?") }}</h2>
            <p style="color: rgba(33,28,49,0.6);">{{ __("4 étapes simples pour obtenir votre billet") }}</p>
        </div>
        <div class="steps-grid" id="steps-grid">
            <div class="step-item" data-step="1">
                <div class="step-icon-wrap">
                    <div class="step-num">1</div>
                    <i class="bi bi-search"></i>
                </div>
                <h6>{{ __("Choisir") }}</h6>
                <p>{{ __("Trouvez l'événement qui vous intéresse") }}</p>
            </div>
            <div class="step-item" data-step="2">
                <div class="step-icon-wrap">
                    <div class="step-num">2</div>
                    <i class="bi bi-pencil-square"></i>
                </div>
                <h6>{{ __("Remplir") }}</h6>
                <p>{{ __("Entrez vos informations et choisissez votre tarif") }}</p>
            </div>
            <div class="step-item" data-step="3">
                <div class="step-icon-wrap">
                    <div class="step-num">3</div>
                    <i class="bi bi-credit-card"></i>
                </div>
                <h6>{{ __("Payer") }}</h6>
                <p>{{ __("Paiement sécurisé via FedaPay (Mobile Money)") }}</p>
            </div>
            <div class="step-item" data-step="4">
                <div class="step-icon-wrap">
                    <div class="step-num">4</div>
                    <i class="bi bi-envelope-check"></i>
                </div>
                <h6>{{ __("Recevoir") }}</h6>
                <p>{{ __("Recevez votre ticket PDF par email") }}</p>
            </div>
        </div>
    </div>
</section>

<style>
.section-steps {
    padding: 5rem 0;
    background: #f7f5f3;
    position: relative;
    overflow: hidden;
}
.section-steps::before {
    content: '';
    position: absolute;
    inset: 0;
    background-image: radial-gradient(rgba(84,38,128,0.06) 1px, transparent 1px);
    background-size: 40px 40px;
}
.section-tag-light {
    background: rgba(84,38,128,0.08);
    border-color: rgba(84,38,128,0.15);
    color: #542680;
}
.steps-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1.5rem;
    position: relative;
    z-index: 1;
}
@media (max-width: 767px) { .steps-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 420px) { .steps-grid { grid-template-columns: 1fr; } }

.step-item {
    text-align: center;
    padding: 2.5rem 1.5rem;
    background: #fff;
    border-radius: 16px;
    border: 1px solid rgba(0,0,0,0.06);
    transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}
.step-item::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, #542680, #9972B0);
    opacity: 0;
    transition: opacity 0.3s;
}
.step-item:hover::before {
    opacity: 1;
}
.step-item:hover {
    background: #fff;
    transform: translateY(-4px);
    box-shadow: 0 12px 30px rgba(0,0,0,0.08);
    border-color: rgba(84,38,128,0.15);
}
.step-icon-wrap {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 60px;
    height: 60px;
    margin-bottom: 1rem;
}
.step-icon-wrap i {
    font-size: 1.5rem;
    color: #542680;
    z-index: 1;
}
.step-num {
    position: absolute;
    top: -6px;
    right: -6px;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: linear-gradient(135deg, #542680, #9972B0);
    color: #fff;
    font-size: 0.7rem;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 8px rgba(84,38,128,0.3);
}
.step-item h6 {
    font-size: 1.05rem;
    font-weight: 700;
    color: #211C31;
    margin: 0 0 0.4rem;
}
.step-item p {
    font-size: 0.82rem;
    color: rgba(33,28,49,0.55);
    margin: 0;
    line-height: 1.5;
}
</style>

<!-- CTA Recuperation -->
{{-- Programme d'affiliation : lien visible depuis l'accueil --}}
<section class="section-affil" id="affiliation">
    <div class="container">
        <div class="affil-carte">
            <div class="affil-texte">
                <span class="affil-chip"><i class="bi bi-cash-coin me-1"></i>{{ __("Programme d'affiliation") }}</span>
                <h2>{{ __('Gagnez') }} <span>{{ __("de l’argent") }}</span> {{ __('grâce au') }} <span class="text-nowrap">{{ __('co-parrainage') }}</span></h2>
                <ul>
                    <li><i class="bi bi-check-circle-fill"></i>{{ __('100 % gratuit') }}</li>
                    <li><i class="bi bi-check-circle-fill"></i>{{ __('Sans plafond') }}</li>
                    <li><i class="bi bi-check-circle-fill"></i>{{ __('Retraits Mobile Money') }}</li>
                </ul>
                <div class="affil-actions">
                    <a href="{{ route('affiliation') }}" class="affil-btn">{{ __('Découvrir le programme') }} <i class="bi bi-arrow-right ms-1"></i></a>
                    <a href="{{ route('affiliate.register') }}" class="affil-lien">{{ __('Devenir affilié') }}</a>
                </div>
            </div>
            <div class="affil-visuel">
                <img src="{{ asset('images/visuels/affiliation-tel.webp') }}" width="1100" height="1278" loading="lazy"
                     alt="{{ __('Tableau de bord affilié PaxEvent sur un téléphone : commissions, billets vendus et lien de parrainage') }}">
            </div>
        </div>
    </div>
</section>
<style>
.section-affil { padding: 4rem 0; }
.affil-carte { display: grid; grid-template-columns: 1.15fr .85fr; align-items: center; gap: 2rem; background: #111; color: #fff; border-radius: 28px; padding: 2.5rem 3rem; overflow: hidden; position: relative; }
.affil-texte, .affil-visuel { position: relative; }
.affil-texte { padding-bottom: 2.5rem; }
.affil-chip { display: inline-block; background: rgba(254,213,20,.14); color: #FED514; font-weight: 700; font-size: .8rem; padding: .35rem .85rem; border-radius: 99px; margin-bottom: 1rem; }
.affil-texte h2 { font-size: clamp(1.7rem, 3.2vw, 2.5rem); font-weight: 800; line-height: 1.12; letter-spacing: -.02em; margin-bottom: .8rem; color: #fff; }
.affil-texte h2 span { color: #FED514; }
.affil-texte h2 .text-nowrap { color: inherit; }
.affil-texte p { color: rgba(255,255,255,.72); font-size: 1.02rem; max-width: 480px; }
.affil-texte ul { list-style: none; padding: 0; margin: 1rem 0 1.6rem; display: flex; flex-wrap: wrap; gap: .4rem 1.2rem; font-weight: 600; font-size: .9rem; }
.affil-texte li i { color: #FED514; margin-right: .35rem; }
.affil-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 1.2rem; }
.affil-btn { display: inline-flex; align-items: center; background: #FED514; color: #211C31; font-weight: 800; padding: .85rem 1.5rem; border-radius: 12px; text-decoration: none; transition: transform .15s; }
.affil-btn:hover { color: #211C31; transform: translateY(-2px); }
.affil-lien { color: #fff; font-weight: 600; text-decoration: underline; text-underline-offset: 4px; }
.affil-lien:hover { color: #FED514; }
.affil-visuel { align-self: center; }
.affil-visuel img { width: 100%; max-width: 360px; height: auto; display: block; margin: 0 auto; }
@media (max-width: 991.98px) {
    .affil-carte { grid-template-columns: 1fr; padding: 2rem 1.5rem; text-align: center; }
    .affil-texte p { margin-left: auto; margin-right: auto; }
    .affil-texte ul, .affil-actions { justify-content: center; }
    .affil-visuel img { max-width: 300px; }
}
</style>

<section class="section-cta">
    <div class="container">
        <div class="cta-card">
            <div class="cta-content">
                <span class="cta-tag">{{ __("Vous avez perdu votre ticket ?") }}</span>
                <h3>{{ __("Pas de panique !") }}</h3>
                <p>{{ __("Rendez-vous sur la page de récupération avec vos informations pour retrouver votre billet en un clin d'œil.") }}</p>
                <a href="{{ route('tickets.recuperer') }}" class="btn-cta">
                    <i class="bi bi-ticket-perforated me-1"></i> {{ __("Récupérer mon ticket") }}
                </a>
            </div>
            <div class="cta-graphic">
                <i class="bi bi-ticket-detailed"></i>
            </div>
        </div>
    </div>
</section>

<style>
.section-cta {
    padding: 5rem 0;
    background: #fff;
}
.cta-card {
    max-width: 800px;
    margin: 0 auto;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 2rem;
    background: linear-gradient(135deg, #fff 0%, #faf8fb 100%);
    border: 1px solid #ede5f0;
    padding: 3rem 3rem;
    border-radius: 20px;
    box-shadow: 0 8px 30px rgba(84,38,128,0.06);
    position: relative;
    overflow: hidden;
}
.cta-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #542680, #9972B0);
}
.cta-content { flex: 1; }
.cta-graphic {
    flex-shrink: 0;
    font-size: 5rem;
    color: rgba(84,38,128,0.08);
    line-height: 1;
}
.cta-tag {
    display: inline-block;
    padding: 0.25rem 0.8rem;
    background: rgba(84,38,128,0.08);
    border-radius: 20px;
    color: #542680;
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 0.75rem;
}
.cta-card h3 {
    font-size: 1.6rem;
    font-weight: 800;
    color: #211C31;
    margin: 0 0 0.5rem;
}
.cta-card p {
    font-size: 0.92rem;
    color: #6c757d;
    margin: 0 0 1.5rem;
    max-width: 400px;
}
.btn-cta {
    display: inline-flex;
    align-items: center;
    padding: 0.8rem 2rem;
    border-radius: 12px;
    background: linear-gradient(135deg, #542680, #9972B0);
    color: #fff;
    font-weight: 700;
    font-size: 0.92rem;
    text-decoration: none;
    transition: all 0.3s;
    box-shadow: 0 4px 16px rgba(84,38,128,0.3);
}
.btn-cta:hover { transform: translateY(-3px); box-shadow: 0 8px 28px rgba(84,38,128,0.45); color: #fff; }
@media (max-width: 640px) {
    .cta-card { flex-direction: column; text-align: center; padding: 2rem 1.5rem; }
    .cta-card p { max-width: 100%; }
    .cta-graphic { display: none; }
}
</style>

<!-- Steps animation -->
<style>
.step-item { opacity: 0; transform: translateY(30px); transition: opacity 0.6s ease, transform 0.6s ease; }
.step-item.visible { opacity: 1; transform: translateY(0); }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const grid = document.getElementById('steps-grid');
    if (!grid) return;
    const steps = grid.querySelectorAll('.step-item');
    const observer = new IntersectionObserver(function(entries) {
        if (entries[0].isIntersecting) {
            steps.forEach(function(el, i) {
                setTimeout(function() {
                    el.classList.add('visible');
                }, i * 200);
            });
            observer.disconnect();
        }
    }, { threshold: 0.2 });
    observer.observe(grid);
});
</script>
@endsection