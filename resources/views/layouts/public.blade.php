<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset_v('images/logo-header.png') }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        $paxSuivi = \App\Models\ParametreSite::suivi();
        // Consentement lisible côté serveur : googletagmanager=true dans le cookie tarteaucitron
        $paxGtmConsenti = ! empty($paxSuivi['gtm_id'])
            && str_contains((string) request()->cookie($paxSuivi['consentement_cookie']), 'googletagmanager=true');
    @endphp
    @if(!empty($paxSuivi['gtm_id']))
    @once
    <script>window.dataLayer = window.dataLayer || [];</script>
    @endonce
    @endif
    {{-- Chargé sans bloquer l'affichage : un CDN lent ne doit plus figer la page --}}
    <script defer src="https://cdnjs.cloudflare.com/ajax/libs/tarteaucitronjs/1.34.0/tarteaucitron.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
    if (typeof window.tarteaucitron === 'undefined') { return; }
    tarteaucitron.init({
        "privacyUrl": @js(route('confidentialite')),
        "hashtag": "#tarteaucitron",
        "cookieName": @js($paxSuivi['consentement_cookie']),
        "orientation": "bottom",
        "groupServices": false,
        "showIcon": false,
        "iconPosition": "BottomRight",
        "showAlertSmall": false,
        "acceptAllCta": true,
        "highPrivacy": true,
        "handleBrowserDNTRequest": false,
        "removeCredit": false,
        "readMoreLink": @js(route('confidentialite'))
    });
    @if(!empty($paxSuivi['gtm_id']))
    tarteaucitron.user.googletagmanagerId = @js($paxSuivi['gtm_id']);
    (tarteaucitron.job = tarteaucitron.job || []).push('googletagmanager');
    @endif
    });
    </script>
    <script>
    (function () {
        var consigneAuChargement = false;

        function statutDecision() {
            var t = window.tarteaucitron || {};
            var jobs = t.job || [];
            var acceptes = [];
            var tousAcceptes = true, tousRefuses = true;
            for (var i = 0; i < jobs.length; i++) {
                var ok = t.state && t.state[jobs[i]] === true;
                if (ok) { acceptes.push(jobs[i]); } else { tousAcceptes = false; }
                if (ok) { tousRefuses = false; }
            }
            if (jobs.length === 0) { return null; }
            return {
                statut: tousRefuses ? 'refuse' : (tousAcceptes ? 'accepte' : 'personnalise'),
                services: acceptes
            };
        }

        function enregistrer() {
            consigneAuChargement = true;
            var decision = statutDecision();
            if (!decision) { return; }
            fetch(@js(route('consentement.inscrire')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    statut: decision.statut,
                    services: decision.services,
                    version: @js($paxSuivi['consentement_version'])
                })
            });
        }

        document.addEventListener('tac.consent_updated', enregistrer);
        window.addEventListener('load', function () {
            setTimeout(function () {
                if (consigneAuChargement) { return; }
                var t = window.tarteaucitron || {};
                if (!t.job || !t.state || t.job.length === 0) { return; }
                for (var i = 0; i < t.job.length; i++) {
                    if (t.state[t.job[i]] === undefined) { return; }
                }
                consigneAuChargement = true;
                enregistrer();
            }, 1500);
        });
    })();
    </script>
    <title>@yield('title', 'PaxEvent — Billetterie en ligne 100% Bénin')</title>
    <meta name="description" content="@yield('description', 'PaxEvent, Billeterie Intélligente 100% Bénin — La solution simple et rapide pour gérer vos événements, acheter et vendre vos tickets en ligne. Festival, Concert, Conférence, Soirée...')">
    
    @php
    $categories = ['Festival', 'Concert', 'Conférence', 'Soirée'];
    @endphp
    <meta property="og:title" content="@yield('og_title', 'PaxEvent — Billetterie en ligne 100% Bénin')">
    <meta property="og:description" content="@yield('og_description','Billeterie Intélligente 100% Bénin — La solution simple et rapide pour gérer vos événements, acheter et vendre vos tickets en ligne. Festival, Concert, Conférence, Soirée...')">
    <meta property="og:type" content="website">
    <meta property="og:url" content="@yield('og_url', url()->current())">
    <meta property="og:image" content="@yield('og_image', asset('images/og-image.png'))">
    <meta property="og:image:secure_url" content="@yield('og_image', asset('images/og-image.png'))">
    <meta property="og:image:alt" content="@yield('og_image_alt', 'PaxEvent')">

    <link rel="canonical" href="@yield('canonical', url()->current())">
    <meta property="og:site_name" content="PaxEvent">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('og_title', 'PaxEvent — Billetterie en ligne 100% Bénin')">
    <meta name="twitter:description" content="@yield('og_description','Billeterie Intélligente 100% Bénin — La solution simple et rapide pour gérer vos événements, acheter et vendre vos tickets en ligne. Festival, Concert, Conférence, Soirée...')">
    <meta name="twitter:image" content="@yield('og_image', asset('images/og-image.png'))">
    <meta name="twitter:image:alt" content="@yield('og_image_alt', 'PaxEvent')">

    @stack('meta')
    <style>
        .hero-title, .ev-hero-title, .aide-hero-title, .contact-hero-title, .aff-tete h1 {
            font-family: 'Neometric', 'Segoe UI', system-ui, -apple-system, sans-serif !important;
            font-weight: 800 !important;
            font-style: normal;
            letter-spacing: -0.03em;
        }
    </style>
    <script>document.documentElement.classList.add('fouc');</script>
    <style>html.fouc body{visibility:hidden!important}</style>
    <link rel="preload" href="/assets/css/bootstrap.min.css" as="style">
    @if(request()->boolean('capture'))
    <style>#tarteaucitronRoot,#tarteaucitron,#tarteaucitronBack,#paxConsentBanner{display:none!important}body.tarteaucitron-modal-open{overflow:auto!important}</style>
    <script>setTimeout(function(){['tarteaucitronRoot','tarteaucitron','tarteaucitronBack','paxConsentBanner'].forEach(function(id){var e=document.getElementById(id);if(e)e.remove();});document.body.classList.remove('tarteaucitron-modal-open');},800);</script>
    @endif
    <link href="/assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="/assets/css/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        html { overflow-x: hidden; }

        :root {
            --violet:        #542680;
            --violet-clair:  #9972B0;
            --accent:        #FED514;
            --sombre:        #211C31;
            --blanc:         #ffffff;
            --blanc-casse:   #edecf0;
            --gris:          #98919b;
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: var(--blanc-casse);
            color: var(--sombre);
            margin: 0;
            padding-top: 64px;
            overflow-x: hidden;
        }

        /* ========== STICKY HEADER ========== */
        .public-header {
            background: rgba(255,255,255,0.92);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(0,0,0,0.06);
            padding: 0;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1050;
        }

        /* Bandeau démo (accueil) : il défile avec la page, l'en-tête reste collé en haut */
        /* !important : les fenêtres (cookies…) posent overflow:hidden sur body, ce qui décollerait l'en-tête */
        body.avec-bandeau-demo { padding-top: 0; overflow-x: clip !important; overflow-y: visible !important; }
        .avec-bandeau-demo .public-header { position: sticky; }
        .bandeau-demo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: .4rem .9rem;
            min-height: 44px;
            padding: .5rem 1rem;
            background: #fff;
            border-bottom: 1px solid rgba(0,0,0,0.08);
            color: var(--sombre);
            font-size: .9rem;
            line-height: 1.3;
            text-decoration: none;
        }
        .bandeau-demo strong { color: var(--violet); white-space: nowrap; }
        .bandeau-demo:hover { color: var(--sombre); }
        .bandeau-demo:hover strong { text-decoration: underline; }
        .bandeau-demo:focus-visible { outline: 3px solid var(--violet); outline-offset: -3px; }
        @media (max-width: 575.98px) {
            .bandeau-demo { gap: .5rem; }
            .bandeau-demo-suite { display: none; }
        }

        .header-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 64px;
        }

        .public-header .brand {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--sombre);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.35rem;
            flex-shrink: 0;
        }

        .public-header .brand span:first-child { color: var(--violet); }
        .public-header .brand span:last-child { color: var(--sombre); }

        .public-nav {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            gap: 0.15rem;
            align-items: center;
        }

        .public-nav a {
            color: var(--sombre);
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 500;
            padding: 0.45rem 0.85rem;
            border-radius: 8px;
            transition: all 0.15s;
            white-space: nowrap;
        }

        .public-nav a:hover {
            background: rgba(84,38,128,0.06);
            color: var(--violet);
        }

        .public-nav a.active {
            background: transparent;
            color: var(--violet);
            font-weight: 700;
            border-top: 3px solid var(--violet);
            border-radius: 4px 4px 0 0;
            padding-top: calc(0.45rem - 3px);
        }

        .public-nav a.active:hover {
            background: transparent;
            color: var(--violet);
        }

        .public-nav .nav-recuperer {
            background: linear-gradient(135deg, var(--violet), var(--violet));
            color: #fff;
            font-weight: 700;
            margin-left: 0.25rem;
            box-shadow: 0 2px 8px rgba(84,38,128,0.25);
            transition: all 0.25s ease;
        }

        .public-nav .nav-recuperer:hover {
            background: linear-gradient(135deg, var(--violet), #542680);
            color: #fff;
            box-shadow: 0 4px 14px rgba(84,38,128,0.4);
            transform: translateY(-1px);
        }

        .public-nav .nav-recuperer.active {
            background: linear-gradient(135deg, var(--violet), #542680);
            color: #fff;
            box-shadow: 0 2px 8px rgba(84,38,128,0.3);
        }

        /* Breadcrumb bar */

        
        .breadcrumb-bar .breadcrumb {
            margin: 0;
            padding: 0;
            background: transparent;
            font-size: 0.78rem;
        }

        .breadcrumb-bar .breadcrumb-item a {
            color: var(--gris);
            text-decoration: none;
            font-weight: 500;
        }

        .breadcrumb-bar .breadcrumb-item a:hover {
            color: var(--violet);
        }

        .breadcrumb-bar .breadcrumb-item.active {
            color: var(--violet);
            font-weight: 700;
        }

        .breadcrumb-bar .breadcrumb-item + .breadcrumb-item::before {
            content: '\F285';
            font-family: 'bootstrap-icons';
            font-size: 0.65rem;
            color: var(--gris);
        }

        /* Mobile menu */
        .mobile-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--sombre);
            padding: 0.25rem 0.5rem;
        }

        .mobile-actions { display: none; }
        .mobile-login {
            font-size: .8rem; font-weight: 700; color: #fff; background: var(--violet);
            border-radius: 4px; padding: 6px 12px;
            box-shadow: 0 2px 8px rgba(84,38,128,0.25);
            text-decoration: none; white-space: nowrap;
        }
        .mobile-login:hover { color: #fff; box-shadow: 0 4px 14px rgba(84,38,128,0.4); }

        @media (max-width: 991.98px) {
            .mobile-actions { display: flex; align-items: center; gap: .4rem; margin-left: auto; }
            .mobile-toggle { display: block; }
            .public-nav .nav-login { display: none; }

            .public-nav {
                display: none;
                position: absolute;
                top: 64px;
                left: 0;
                right: 0;
                background: var(--blanc);
                border-bottom: 1px solid #e5e5e5;
                flex-direction: column;
                padding: 0.75rem 1rem;
                gap: 0.25rem;
                box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            }

            .public-nav.show { display: flex; }

            .public-nav li { border-bottom: none; }

            .public-nav a {
                display: block;
                padding: 0.65rem 0.75rem;
                font-size: 0.92rem;
                border-radius: 8px;
            }

            .public-nav .nav-recuperer {
                margin-left: 0;
                border: 1.5px solid var(--violet);
                text-align: center;
                margin-top: 0.25rem;
            }
        }

        /* ========== EVENT CARDS ========== */
        .event-card-link {
            display: block;
            color: inherit;
        }

        .event-card-link:hover {
            text-decoration: none;
            color: inherit;
        }

        .event-card {
            background: var(--blanc);
            border: 1px solid #e5e5e5;
            border-radius: 12px;
            overflow: hidden;
            transition: transform 0.2s, box-shadow 0.2s;
            cursor: pointer;
        }

        .event-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.08);
        }

        .event-card img {
            height: 180px;
            object-fit: cover;
            width: 100%;
        }

        @media (max-width: 767.98px) {
            .event-card img { height: 140px; }
        }

        /* Gauge / progress bar */
        .gauge-bar {
            height: 4px;
            border-radius: 2px;
            background: #f0f0f0;
            overflow: hidden;
        }

        .gauge-fill {
            height: 100%;
            border-radius: 2px;
            transition: width 0.4s ease;
        }

        .gauge-low { background: var(--violet); }
        .gauge-mid { background: #f59e0b; }
        .gauge-high { background: var(--danger); }
        .gauge-full { background: var(--danger); }

        /* ========== BUTTONS ========== */
        .btn-accent {
            background: var(--violet);
            border-color: var(--violet);
            color: #fff;
            font-weight: 600;
        }

        .btn-accent:hover { background: #3d1a5c; border-color: #3d1a5c; color: #fff; }

        .btn-violet {
            background: var(--violet);
            border-color: var(--violet);
            color: #fff;
            font-weight: 600;
        }

        .btn-violet:hover { background: var(--violet); border-color: var(--violet); color: #fff; }

        .btn-outline-violet {
            background: transparent;
            border: 1px solid var(--violet);
            color: var(--violet);
            font-weight: 600;
        }

        .btn-outline-violet:hover { background: var(--violet); color: #fff; }

        .form-control:focus, .form-select:focus {
            border-color: var(--violet);
            box-shadow: 0 0 0 0.15rem rgba(84, 38, 128, 0.15);
        }

        /* ========== STEPS ========== */
        .step-card { text-align: center; padding: 1.5rem 1rem; }

        .step-icon {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: rgba(84,38,128,0.08);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.3rem;
            color: var(--violet);
        }

        /* ========== PAYMENT LOGOS ========== */
        .payment-logo {
            width: 80px;
            height: 50px;
            border-radius: 8px;
            background: #f5f5f5;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.7rem;
            color: var(--sombre);
            margin: 0 auto;
        }

        /* ========== FOOTER ========== */
        .public-footer {
            background: linear-gradient(180deg, #1a1430 0%, #211C31 50%, #2a1f3a 100%);
            color: #fff;
            padding: 0;
            position: relative;
            overflow: hidden;
        }
        .public-footer::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--violet), var(--violet-clair), var(--accent));
        }

        .public-footer a { color: rgba(255,255,255,0.65); text-decoration: none; font-size: 0.85rem; transition: color 0.2s; }
        .public-footer a:hover { color: var(--accent); }

        .public-footer h6 {
            color: #fff;
            font-weight: 700;
            font-size: 0.82rem;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-bottom: 1.1rem;
        }

        .footer-links { list-style: none; padding: 0; margin: 0; }
        .footer-links li { margin-bottom: 0.6rem; }
        .footer-api-label {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            min-height: 44px;
            color: rgba(255,255,255,0.65);
            font-size: 0.85rem;
        }
        .footer-api-soon {
            color: #ffc107;
            font-size: 0.72rem;
            font-weight: 700;
            margin-left: 0.50rem;
        }

        .footer-newsletter {
            background: rgba(255,255,255,0.05);
            border-bottom: 1px solid rgba(255,255,255,0.06);
            padding: 2rem 0;
        }
        .footer-newsletter .form-control {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.15);
            color: #fff;
            border-radius: 8px;
        }
        .footer-newsletter .form-control::placeholder { color: rgba(255,255,255,0.4); }
        .footer-newsletter .form-control:focus {
            background: rgba(255,255,255,0.15);
            border-color: var(--violet-clair);
            box-shadow: none;
        }
        .footer-newsletter .btn-subscribe {
            background: var(--violet-clair);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            padding: 0.5rem 1.5rem;
            white-space: nowrap;
            transition: background 0.2s;
        }
        .footer-newsletter .btn-subscribe:hover { background: var(--violet); }

        .footer-social a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: rgba(255,255,255,0.08);
            color: rgba(255,255,255,0.6);
            font-size: 0.9rem;
            transition: all 0.2s;
        }
        .footer-social a:hover {
            background: var(--violet-clair);
            color: #fff;
            transform: translateY(-2px);
        }

        .footer-divider {
            border: none;
            border-top: 1px solid rgba(255,255,255,0.08);
            margin: 0;
        }

        .footer-bottom {
            border-top: 1px solid rgba(255,255,255,0.1);
            padding-top: 1.5rem;
            margin-top: 2rem;
        }

        /* ========== ALERTS ========== */
        .alert { border-radius: 8px; border: none; font-size: 0.88rem; }
        .alert-success { background: rgba(84,38,128,0.08); color: var(--violet); }
        .alert-danger { background: rgba(231,76,60,0.08); color: #e74c3c; }

        /* ========== BADGES ========== */
        .badge-publie { background: rgba(84,38,128,0.12); color: var(--violet); font-size: 0.75rem; padding: 0.25rem 0.6rem; border-radius: 20px; font-weight: 600; }
        .badge-complet { background: rgba(231,76,60,0.12); color: #e74c3c; font-size: 0.75rem; padding: 0.25rem 0.6rem; border-radius: 20px; font-weight: 600; }

        /* ========== TARIFF OPTION ========== */
        .tarif-option {
            border: 2px solid #e5e5e5;
            border-radius: 10px;
            padding: 1rem;
            cursor: pointer;
            transition: all 0.2s;
        }

        .tarif-option:hover { border-color: var(--violet-clair); }
        .tarif-option.selected { border-color: var(--violet); background: rgba(84,38,128,0.04); }

        /* ========== MOBILE MONEY ========== */
        .mm-logo {
            border: 2px solid #e5e5e5;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
            background: var(--blanc);
        }

        .mm-logo:hover { border-color: var(--violet-clair); }
        .mm-logo.selected { border-color: var(--violet); background: rgba(84,38,128,0.04); }

        .mm-logo .mm-name { font-weight: 700; font-size: 0.82rem; color: var(--sombre); }

        /* ========== HERO ========== */
        .hero-section {
            background: linear-gradient(135deg, var(--violet) 0%, var(--violet) 100%);
            color: #fff;
            padding: 4rem 0;
        }

        @media (max-width: 767.98px) {
            .hero-section { padding: 2.5rem 0; }
            .hero-section h1 { font-size: 1.75rem !important; }
        }

        @media (max-width: 575.98px) {
            .public-footer .container { padding-left: 24px; padding-right: 24px; }
            .public-footer .row.g-4 { --bs-gutter-y: 1.5rem; }
            .public-footer .brand { justify-content: flex-start; }
            .public-footer .brand img { height: 70px; }
            .footer-social { justify-content: flex-start; }
            .footer-api-soon { margin-left: 0.35rem; }
        }

        /* ========== PANNEAU COOKIES (modal Tarteaucitron) ========== */
        html body #tarteaucitronRoot div#tarteaucitron {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            width: 560px !important;
            max-width: 94vw !important;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 24px 60px rgba(33, 28, 49, 0.35);
            font-size: 13px;
        }

        /* Fond sombre derriere la modale */
        html body.tarteaucitron-modal-open div#tarteaucitronRoot::before {
            background: rgba(33, 28, 49, 0.55) !important;
        }

        /* En-tete violet */
        html body #tarteaucitronRoot #tarteaucitron div#tarteaucitronMainLineOffset {
            background: linear-gradient(135deg, #542680 0%, #3d1a5c 100%) !important;
            color: #fff;
            border-radius: 0;
        }
        #tarteaucitronMainLineOffset .tarteaucitronH1,
        #tarteaucitronMainLineOffset .tarteaucitronH2,
        #tarteaucitronMainLineOffset #tarteaucitronInfo,
        #tarteaucitronMainLineOffset #tarteaucitronInfo * {
            color: #fff !important;
        }
        #tarteaucitronInfo #tarteaucitronPrivacyUrlDialog {
            color: #FED514 !important;
            font-weight: 600;
        }
        #tarteaucitronClosePanel {
            color: #211C31 !important;
            background: rgba(255, 255, 255, 0.92);
            border-radius: 8px;
        }

        /* Boutons Tout accepter / Tout refuser du panneau */
        #tarteaucitronMainLineOffset .tarteaucitronAsk #tarteaucitronAllAllowed {
            background: #fff;
            color: #542680;
            border-radius: 8px;
        }
        #tarteaucitronMainLineOffset .tarteaucitronAsk #tarteaucitronAllDenied {
            background: rgba(255, 255, 255, 0.18);
            color: #fff;
            border-radius: 8px;
        }

        /* Categorias */
        html body #tarteaucitronRoot #tarteaucitron #tarteaucitronServices .tarteaucitronTitle {
            background: #f4effb !important;
            border-left: 4px solid #542680 !important;
            color: #542680 !important;
            font-weight: 700;
        }
        #tarteaucitronServices #tarteaucitronServicesTitle_mandatory .tarteaucitronTitle {
            background: #f4effb !important;
            border-left: 4px solid #FED514 !important;
            color: #542680 !important;
        }

        /* Lignes de services */
        #tarteaucitronServices .tarteaucitronLine .tarteaucitronName .tarteaucitronH3 {
            color: #211C31;
        }

        /* Texte "Cookies obligatoires" : cellule en pleine largeur, va jusqu'au bout */
        #tarteaucitronServices #tarteaucitronServices_mandatory .tarteaucitronLine .tarteaucitronName {
            width: 100% !important;
            max-width: 100% !important;
            float: none !important;
            display: block !important;
            margin-left: 0 !important;
            box-sizing: border-box;
        }
        #tarteaucitronServices #tarteaucitronServices_mandatory .tarteaucitronLine .tarteaucitronName .tarteaucitronH3 {
            color: #211C31;
        }

        /* Boutons Autoriser / Interdire + Enregistrer */
        html body #tarteaucitronRoot #tarteaucitron .tarteaucitronAsk button {
            border-radius: 8px;
            font-weight: 600;
        }
        #tarteaucitronRoot #tarteaucitron #tarteaucitronSaveButton {
            background: linear-gradient(135deg, #542680, #3d1a5c);
            color: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(84, 38, 128, 0.35);
        }

        /* ========== BANDEAU CONSENTEMENT (carte centree) ========== */
        /* Le bandeau TAC horizontal est remplace par notre carte centree */
        html body #tarteaucitronRoot #tarteaucitronAlertBig {
            display: none !important;
        }
        #paxConsentBanner {
            position: fixed;
            inset: 0;
            z-index: 2147482900;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: rgba(11, 16, 32, 0.35);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            box-sizing: border-box;
        }
        #paxConsentBanner.pax-hidden {
            display: none !important;
        }
        .pax-banner-card {
            background: #ffffff;
            width: 440px;
            max-width: 100%;
            max-height: calc(100vh - 40px);
            overflow: auto;
            border-radius: 16px;
            padding: 26px 28px 24px;
            box-shadow: 0 20px 50px rgba(8, 12, 24, 0.25);
            box-sizing: border-box;
        }
        .pax-banner-head {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
        }
        .pax-banner-cookie-icon {
            font-size: 32px;
            line-height: 1;
            color: #542680;
        }
        .pax-banner-card h2 {
            margin: 0;
            font-size: 21px;
            font-weight: 800;
            color: #1E293B;
            line-height: 1.3;
        }
        .pax-banner-text {
            margin: 0 0 10px;
            font-size: 14px;
            line-height: 1.6;
            color: #475569;
            text-align: justify;
        }
        .pax-banner-actions {
            display: flex;
            gap: 12px;
            margin-top: 22px;
        }
        .pax-banner-btn {
            flex: 1;
            padding: 13px 16px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: filter 0.15s ease, background 0.15s ease;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        .pax-banner-btn-primary {
            background: #542680;
            color: #ffffff;
            border: none;
            box-shadow: 0 4px 14px rgba(84, 38, 128, 0.25);
        }
        .pax-banner-btn-primary:hover {
            filter: brightness(1.1);
        }
        .pax-banner-btn-secondary {
            background: #ffffff;
            color: #111827;
            border: 1px solid #D1D5DB;
        }
        .pax-banner-btn-secondary:hover {
            background: #F8FAFC;
        }
        @media (max-width: 480px) {
            #paxConsentBanner {
                padding: 12px;
            }
            .pax-banner-card {
                padding: 22px 18px 20px;
            }
            .pax-banner-actions {
                flex-direction: column;
            }
        }

        /* ========== MODALE REGLAGES COOKIES (carte centree) ========== */
        #paxConsentOverlay {
            position: fixed;
            inset: 0;
            z-index: 2147483000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: rgba(11, 16, 32, 0.6);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            box-sizing: border-box;
        }
        #paxConsentOverlay.pax-hidden {
            display: none;
        }
        .pax-consent-card {
            background: #ffffff;
            width: 430px;
            max-width: 100%;
            border-radius: 18px;
            padding: 24px 28px 22px;
            box-shadow: 0 24px 60px rgba(8, 12, 24, 0.35);
            box-sizing: border-box;
        }
        .pax-consent-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 8px;
        }
        .pax-continuer {
            font-size: 11px;
            font-weight: 600;
            color: #542680;
            text-decoration: underline;
            white-space: nowrap;
        }
        .pax-consent-card h2 {
            margin: 0;
            font-size: 20px;
            font-weight: 800;
            color: #0F1B3D;
            line-height: 1.3;
        }
        .pax-consent-sub {
            margin: 0 0 8px;
            font-size: 13px;
            line-height: 1.5;
            color: #475569;
        }
        .pax-learn-more {
            color: #542680;
            font-weight: 600;
            text-decoration: underline;
        }
        .pax-btn {
            display: block;
            width: 100%;
            box-sizing: border-box;
            padding: 14px 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 800;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            cursor: pointer;
            transition: filter 0.15s ease, background 0.15s ease;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        .pax-btn-primary {
            background: #542680;
            color: #ffffff;
            border: none;
            margin-top: 18px;
        }
        .pax-btn-primary:hover {
            filter: brightness(1.1);
        }
        .pax-btn-secondary {
            background: #ffffff;
            color: #542680;
            border: 1px solid #542680;
            margin-top: 10px;
        }
        .pax-btn-secondary:hover {
            background: #F1F5F9;
        }
        .pax-consent-section {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 14px 0;
            border-bottom: 1px solid #F0F3F7;
        }
        .pax-consent-section-text {
            min-width: 0;
        }
        .pax-consent-section-title {
            font-size: 14px;
            font-weight: 700;
            color: #1E293B;
        }
        .pax-consent-section-desc {
            font-size: 12.5px;
            line-height: 1.45;
            color: #64748B;
            margin-top: 2px;
        }
        .pax-consent-icon-lock {
            flex: 0 0 auto;
            color: #B0B8C4;
            font-size: 16px;
        }

        /* Interrupteur */
        .pax-toggle {
            position: relative;
            display: inline-block;
            flex: 0 0 auto;
            width: 72px;
            height: 28px;
        }
        .pax-toggle input {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            margin: 0;
            cursor: pointer;
            z-index: 1;
        }
        .pax-toggle-track {
            position: absolute;
            inset: 0;
            background: #D3DAE3;
            border-radius: 999px;
            transition: background 0.2s ease;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        .pax-toggle-track::after {
            content: "";
            position: absolute;
            top: 3px;
            left: 3px;
            width: 22px;
            height: 22px;
            background: #fff;
            border-radius: 50%;
            transition: transform 0.2s ease;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25);
        }
        .pax-toggle-track::before {
            content: "Non";
            position: absolute;
            top: 50%;
            right: 11px;
            transform: translateY(-50%);
            font-size: 11px;
            font-weight: 700;
            color: #64748B;
        }
        .pax-toggle input:checked + .pax-toggle-track {
            background: #542680;
        }
        .pax-toggle input:checked + .pax-toggle-track::before {
            content: "Oui";
            right: auto;
            left: 11px;
            color: #ffffff;
        }
        :lang(en) .pax-toggle-track::before { content: "No"; }
        :lang(en) .pax-toggle input:checked + .pax-toggle-track::before { content: "Yes"; }
        .pax-toggle input:checked + .pax-toggle-track::after {
            transform: translateX(44px);
        }

        @media (max-width: 480px) {
            #paxConsentOverlay {
                padding: 12px;
            }
            .pax-consent-card {
                padding: 20px 18px 18px;
            }
        }
    </style>
    <style>
        .footer-langues { display: inline-flex; gap: .5rem; }
        .footer-langues a { display: inline-flex; padding: 3px; border: 2px solid transparent; border-radius: 6px; opacity: .6; transition: opacity .15s, border-color .15s; }
        .footer-langues a:hover { opacity: 1; }
        .footer-langues a.active { opacity: 1; border-color: #e74c3c; }
        .footer-langues svg { width: 28px; height: 19px; display: block; border-radius: 2px; }
    </style>
    @yield('styles')
    @include('partials.accordeon-plus-moins')
    {{-- Charte commune du site public : un seul bouton principal (violet plein),
         un seul bouton secondaire (contour violet), une seule pastille de section --}}
    <style>
        :is(.btn-hero-primary, .btn-cta, .btn-search, .ev-btn, .ev-card-btn, .ev-cta-btn-primary,
            .aide-btn-primary, .contact-submit, .share-native, .pax-btn-principal) {
            background: #542680 !important;
            background-image: none !important;
            color: #fff !important;
            border: 0 !important;
            box-shadow: 0 6px 16px rgba(84, 38, 128, .22) !important;
            transition: background-color .2s, transform .2s, box-shadow .2s !important;
        }
        :is(.btn-hero-primary, .btn-cta, .btn-search, .ev-btn, .ev-card-btn, .ev-cta-btn-primary,
            .aide-btn-primary, .contact-submit, .share-native, .pax-btn-principal):hover {
            background: #3d1a5c !important;
            color: #fff !important;
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(84, 38, 128, .3) !important;
        }
        :is(.btn-hero-primary, .btn-cta, .btn-search, .ev-btn, .ev-card-btn, .ev-cta-btn-primary,
            .aide-btn-primary, .contact-submit, .pax-btn-principal)::before,
        :is(.btn-hero-primary, .btn-cta, .ev-btn, .ev-card-btn, .aide-btn-primary, .contact-submit)::after { display: none !important; }
        :is(.btn-hero-outline, .aide-btn-outline:not(.aide-org-btn-clair)) {
            background: transparent !important;
            color: #542680 !important;
            border: 1.5px solid #542680 !important;
            box-shadow: none !important;
        }
        :is(.btn-hero-outline, .aide-btn-outline:not(.aide-org-btn-clair)):hover {
            background: rgba(84, 38, 128, .06) !important;
            color: #3d1a5c !important;
        }
        /* Pastille au-dessus des titres de section : même forme partout */
        :is(.pax-pastille, .hero-chip, .aide-faq-chip, .section-tag, .affil-chip, .aff-chip, .ev-section-chip, .aff-tag,
            .aide-hero-chip, .contact-hero-chip, .section-tag-light) {
            display: inline-flex !important; align-items: center; gap: .4rem;
            padding: .3rem .85rem !important; border-radius: 999px !important;
            background: rgba(84, 38, 128, .08) !important; border: 1px solid rgba(84, 38, 128, .18) !important;
            color: #542680 !important; font-size: .72rem !important; font-weight: 700 !important;
            letter-spacing: .08em !important; text-transform: uppercase !important; line-height: 1.4 !important;
            box-shadow: none !important;
        }
        :is(.pax-pastille-sombre, .aide-hero-chip, .contact-hero-chip, .section-tag-light) {
            background: rgba(255, 255, 255, .1) !important; border-color: rgba(255, 255, 255, .22) !important; color: #fff !important;
        }
        .pax-pastille {
            display: inline-flex; align-items: center; gap: .4rem;
            padding: .3rem .85rem; border-radius: 999px;
            background: rgba(84, 38, 128, .08); border: 1px solid rgba(84, 38, 128, .18);
            color: #542680; font-size: .72rem; font-weight: 700;
            letter-spacing: .08em; text-transform: uppercase; line-height: 1.4;
        }
        .pax-pastille-sombre { background: rgba(255, 255, 255, .1); border-color: rgba(255, 255, 255, .22); color: #fff; }
    </style>
</head>
<body @class(['avec-bandeau-demo' => request()->routeIs('accueil')])>
    @include('partials.chargement-logo')
    @if(!empty($paxSuivi['gtm_id']) && $paxGtmConsenti)
    @once
    <noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $paxSuivi['gtm_id'] }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    @endonce
    @endif
    @if(request()->routeIs('accueil'))
    <a href="{{ route('demo') }}" class="bandeau-demo">
        <span>{{ __("Organisateur ?") }} <span class="bandeau-demo-suite">{{ __("Testez PaxEvent sans créer de compte.") }}</span></span>
        <strong>{{ __("Essayer la démo") }} <i class="bi bi-arrow-right" aria-hidden="true"></i></strong>
    </a>
    @endif

    <!-- Sticky Header -->
    <header class="public-header">
        <div class="container header-inner position-relative">
            <a href="{{ route('accueil') }}" class="brand">
                <img src="{{ asset_v('images/logo_paxevent.png') }}" alt="PaxEvent" height="52">
            </a>

            {{-- Sur mobile : « Se connecter » reste visible à côté du menu --}}
            <div class="mobile-actions">
                <a href="{{ route('login') }}" class="mobile-login">{{ __("Se connecter") }}</a>
                <button class="mobile-toggle" id="navToggle" aria-label="{{ __('Menu') }}">
                    <i class="bi bi-list"></i>
                </button>
            </div>

            <ul class="public-nav" id="publicNav">
                <li><a href="{{ route('accueil') }}" class="{{ request()->routeIs('accueil') ? 'active' : '' }}">{{ __("Accueil") }}</a></li>
                <li><a href="{{ route('evenements.public') }}" class="{{ request()->routeIs('evenements.public*') ? 'active' : '' }}">{{ __("Evenements") }}</a></li>
                <li><a href="{{ route('aide') }}" class="{{ request()->routeIs('aide') ? 'active' : '' }}">{{ __("Comment ça marche") }}</a></li>
                <li><a href="{{ route('contact') }}" class="{{ request()->routeIs('contact') ? 'active' : '' }}">{{ __("Contact") }}</a></li>
                <li><a href="{{ route('tickets.recuperer') }}" class="nav-recuperer {{ request()->routeIs('tickets.recuperer', 'tickets.rechercher') ? 'active' : '' }}">{{ __("Récupérer un ticket") }}</a></li>
                <li class="nav-login"><a href="{{ route('login') }}" style="display:inline-block;font-size:0.85rem;font-weight:600;margin-left:0.25rem;border:2px solid var(--violet);color:var(--violet);background-color:white;border-radius:6px;padding:6px 16px;text-decoration:none;">{{ __("Se connecter") }}</a></li>
            </ul>
        </div>
    </header>

    <script>
        document.getElementById('navToggle').addEventListener('click', function() {
            document.getElementById('publicNav').classList.toggle('show');
        });
        document.addEventListener('click', function(e) {
            var nav = document.getElementById('publicNav');
            var btn = document.getElementById('navToggle');
            if (!nav.contains(e.target) && !btn.contains(e.target)) {
                nav.classList.remove('show');
            }
        });
    </script>

    <!-- Alerts -->
    @if(session('success'))
        <div class="container mt-3">
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="container mt-3">
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-circle me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="container mt-3">
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-circle me-2"></i>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    @endif

    <!-- Content -->
    @yield('content')

    <!-- Footer -->
    <footer class="public-footer">
        {{-- Newsletter --}}
        <div class="footer-newsletter">
            <div class="container">
                <div class="row align-items-center g-3">
                    <div class="col-lg-4">
                        <h6 class="mb-0" style="text-transform: none; letter-spacing: 0; font-size: 0.95rem;">
                            <i class="bi bi-envelope-open me-2"></i>{{ __("Restez informés !") }}
                        </h6>
                        <p class="mb-0" style="color: rgba(255,255,255,0.5); font-size: 0.82rem;">
                            {{ __("Recevez les actualités et offres exclusives") }}
                        </p>
                    </div>
                    <div class="col-lg-5">
                        <form id="newsletter-form" class="d-flex gap-2">
                            @csrf
                            <input type="email" name="email" class="form-control" placeholder="{{ __('Votre adresse email') }}" required>
                            <button type="submit" class="btn-subscribe">{{ __("S'abonner") }}</button>
                        </form>
                        <div id="newsletter-msg" style="font-size:0.78rem; margin-top:4px;"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Corps du footer --}}
        <div class="container py-5">
            <div class="row g-4">
                {{-- Colonne 1 : Logo + Réseaux sociaux --}}
                <div class="col-12 col-md-3">
                    <a href="{{ route('accueil') }}" class="brand" style="display:flex; align-items:center; gap:0.5rem;">
                        <img src="{{ asset_v('images/logo_paxevent.png') }}" alt="PaxEvent" height="64" style="filter:brightness(0) invert(1);">
                    </a>
                    <p style="color: rgba(255,255,255,0.5); font-size: 0.85rem; margin: 0.25rem 0 0;">
                        {{ __("Billetterie simple et rapide pour vos événements") }}
                    </p>
                    <div class="footer-social d-flex gap-2 mt-3">
                        <a href="https://facebook.com/paxevent" target="_blank" title="Facebook"><i class="bi bi-facebook"></i></a>
                        <a href="https://instagram.com/paxevent" target="_blank" title="Instagram"><i class="bi bi-instagram"></i></a>
                        <a href="https://wa.me/22962836629" target="_blank" title="WhatsApp"><i class="bi bi-whatsapp"></i></a>
                        <a href="https://youtube.com/@paxevent" target="_blank" title="YouTube"><i class="bi bi-youtube"></i></a>
                        <a href="https://linkedin.com/company/paxevent" target="_blank" title="LinkedIn"><i class="bi bi-linkedin"></i></a>
                    </div>
                    
                </div>

                {{-- Colonne 2 : Liens utiles --}}
                <div class="col-6 col-md-3">
                    <h6>{{ __("Liens utiles") }}</h6>
                    <ul class="footer-links">
                        <li><a href="{{ route('evenements.public') }}"><i class="bi bi-chevron-right me-1" style="font-size:0.65rem;"></i>{{ __("Événements") }}</a></li>
                        <li><a href="{{ route('aide') }}"><i class="bi bi-chevron-right me-1" style="font-size:0.65rem;"></i>{{ __("Comment ça marche") }}</a></li>
                        <li><a href="{{ route('demo') }}"><i class="bi bi-chevron-right me-1" style="font-size:0.65rem;"></i>{{ __("Démo organisateur") }}</a></li>
                        <li><a href="{{ route('contact') }}"><i class="bi bi-chevron-right me-1" style="font-size:0.65rem;"></i>{{ __("Contact") }}</a></li>
                        <li><a href="{{ route('tickets.recuperer') }}"><i class="bi bi-chevron-right me-1" style="font-size:0.65rem;"></i>{{ __("Mon ticket") }}</a></li>
                        <li><a href="{{ route('inscriptions.organisateur') }}"><i class="bi bi-chevron-right me-1" style="font-size:0.65rem;"></i>{{ __("Devenir organisateur") }}</a></li>
                    </ul>
                </div>

                {{-- Colonne 3 : Support --}}
                <div class="col-6 col-md-3">
                    <h6>{{ __("Support") }}</h6>
                    <ul class="footer-links">
                        <li><a href="{{ route('cgv') }}"><i class="bi bi-chevron-right me-1" style="font-size:0.65rem;"></i>{{ __("Conditions générales de vente") }}</a></li>
                        <li><a href="{{ route('aide') }}"><i class="bi bi-chevron-right me-1" style="font-size:0.65rem;"></i>{{ __("Aide / Comment ça marche") }}</a></li>
                        <li><a href="{{ route('politique-remboursement') }}"><i class="bi bi-chevron-right me-1" style="font-size:0.65rem;"></i>{{ __("Politique de remboursement") }}</a></li>
                        <li><a href="{{ route('affiliation') }}"><i class="bi bi-chevron-right me-1" style="font-size:0.65rem;"></i>{{ __("Affiliation") }}</a></li>
                        <li>
                            <span class="footer-api-label">
                                <i class="bi bi-chevron-right" style="font-size:0.65rem;" aria-hidden="true"></i>
                                <span>API<sup class="footer-api-soon">{{ __('Bientôt') }}</sup></span>
                            </span>
                        </li>
                    </ul>
                </div>

                {{-- Colonne 4 : Société --}}
                <div class="col-6 col-md-3">
                    <h6>{{ __("La société") }}</h6>
                    <ul class="footer-links">
                        <li><a href="{{ route('cgu') }}"><i class="bi bi-chevron-right me-1" style="font-size:0.65rem;"></i>{{ __("Conditions générales d'utilisation") }}</a></li>
                        <li><a href="{{ route('confidentialite') }}"><i class="bi bi-chevron-right me-1" style="font-size:0.65rem;"></i>{{ __("Politique de confidentialité") }}</a></li>
                        <li><a href="{{ route('mentions-legales') }}"><i class="bi bi-chevron-right me-1" style="font-size:0.65rem;"></i>{{ __("Mentions légales") }}</a></li>
                    </ul>
                </div>
            </div>
        </div>

        <hr class="footer-divider">

        {{-- Bas de page --}}
        <div class="container py-3">
            <div class="row align-items-center">
                <div class="col-md-6 text-center text-md-start">
                    <p class="mb-0" style="color: rgba(255,255,255,0.4); font-size: 0.78rem;">
                        &copy; {{ date('Y') }} PaxEvent . {{ __('Billetterie en ligne – Tous droits réservés.') }}
                    </p>
                </div>
                <div class="col-md-6 text-center text-md-end mt-2 mt-md-0 d-flex flex-wrap justify-content-center justify-content-md-end align-items-center gap-3">
                    <nav class="footer-langues" aria-label="{{ __('Langue') }}">
                        <a href="{{ route('langue.changer', 'en') }}" class="{{ app()->getLocale() === 'en' ? 'active' : '' }}" hreflang="en" lang="en" title="English" aria-label="English" @if(app()->getLocale() === 'en') aria-current="true" @endif>
                            <svg viewBox="0 0 60 30" aria-hidden="true"><clipPath id="drapeauUk"><path d="M30,15 h30 v15 z v15 h-30 z h-30 v-15 z v-15 h30 z"/></clipPath><path d="M0,0 v30 h60 v-30 z" fill="#012169"/><path d="M0,0 L60,30 M60,0 L0,30" stroke="#fff" stroke-width="6"/><path d="M0,0 L60,30 M60,0 L0,30" clip-path="url(#drapeauUk)" stroke="#C8102E" stroke-width="4"/><path d="M30,0 v30 M0,15 h60" stroke="#fff" stroke-width="10"/><path d="M30,0 v30 M0,15 h60" stroke="#C8102E" stroke-width="6"/></svg>
                        </a>
                        <a href="{{ route('langue.changer', 'fr') }}" class="{{ app()->getLocale() === 'fr' ? 'active' : '' }}" hreflang="fr" lang="fr" title="Français" aria-label="Français" @if(app()->getLocale() === 'fr') aria-current="true" @endif>
                            <svg viewBox="0 0 3 2" aria-hidden="true"><rect width="1" height="2" fill="#002395"/><rect x="1" width="1" height="2" fill="#fff"/><rect x="2" width="1" height="2" fill="#ED2939"/></svg>
                        </a>
                    </nav>
                    <span style="color: rgba(255,255,255,0.3); font-size: 0.75rem;">
                        {{ __('Propulsé par') }} <a class="text-decoration-none" href="https://noctamcommunication.com" target="_blank" style="color: rgba(255,255,255,0.5); text-decoration:none; hover:text-decoration:underline; hover:color: rgba(255,255,255,0.7);">Noctam Communication</a>
                    </span>
                </div>
            </div>
        </div>
    </footer>

    <script src="/assets/js/bootstrap.bundle.min.js"></script>
    <script>
    document.getElementById('newsletter-form')?.addEventListener('submit', function(e) {
        e.preventDefault();
        const btn = this.querySelector('button');
        const msg = document.getElementById('newsletter-msg');
        const formData = new FormData(this);
        btn.disabled = true;
        btn.textContent = '...';
        fetch('{{ route("newsletter.subscribe") }}', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(d => {
            msg.innerHTML = '<span style="color:var(--violet-clair);">' + escapeHtml(d.message) + '</span>';
            if (d.success) this.querySelector('input').value = '';
        })
        .catch(() => msg.innerHTML = '<span style="color:#e74c3c;">{{ __('Erreur. Réessayez.') }}</span>')
        .finally(() => { btn.disabled = false; btn.textContent = 'OK'; });
    });
    </script>
    <script>function escapeHtml(str){if(!str)return'';var d=document.createElement('div');d.textContent=str;return d.innerHTML;}</script>
    @yield('scripts')

    {{-- Bandeau consentement cookies (carte centree) --}}
    <div id="paxConsentBanner" class="pax-hidden" role="dialog" aria-modal="true" aria-labelledby="paxBannerTitle">
        <div class="pax-banner-card">
            <div class="pax-banner-head">
                <i class="bi bi-cookie pax-banner-cookie-icon" aria-hidden="true"></i>
                <h2 id="paxBannerTitle">{{ __("Cookies") }}</h2>
            </div>
            <p class="pax-banner-text">{{ __("Ce site utilise des cookies et vous donne le contrôle sur ceux que vous souhaitez activer.") }}</p>
            <div class="pax-banner-actions">
                <button type="button" id="paxBannerAccept" class="pax-banner-btn pax-banner-btn-primary">{{ __("Tout accepter") }}</button>
                <button type="button" id="paxBannerCustomize" class="pax-banner-btn pax-banner-btn-secondary">{{ __("Personnaliser") }}</button>
            </div>
        </div>
    </div>

    {{-- Modale reglages cookies (carte centree) --}}
    <div id="paxConsentOverlay" class="pax-hidden" role="dialog" aria-modal="true" aria-labelledby="paxConsentTitle">
        <div class="pax-consent-card">
            <div class="pax-consent-head">
                <h2 id="paxConsentTitle">{{ __("Réglages cookies") }}</h2>
                <a href="#" id="paxContinuerSansAccepter" class="pax-continuer">{{ __("Continuer sans accepter") }}</a>
            </div>
            <p class="pax-consent-sub">{{ __('Nous utilisons des cookies, certains sont essentiels, d’autres facultatifs.') }} <a class="pax-learn-more" href="{{ route('confidentialite') }}">{{ __('En savoir plus') }}</a></p>
            <div class="pax-consent-section">
                <div class="pax-consent-section-text">
                    <div class="pax-consent-section-title">{{ __("Strictement nécessaires") }}</div>
                    <div class="pax-consent-section-desc">{{ __("Ces cookies sont nécessaires au fonctionnement du site et ne peuvent pas être désactivés.") }}</div>
                </div>
                <i class="bi bi-lock pax-consent-icon-lock"></i>
            </div>
            <div class="pax-consent-section">
                <div class="pax-consent-section-text">
                    <div class="pax-consent-section-title">Marketing</div>
                    <div class="pax-consent-section-desc">{{ __("Ces cookies peuvent être déposés par nos partenaires publicitaires via notre site.") }}</div>
                </div>
                <label class="pax-toggle">
                    <input type="checkbox" id="paxToggleMarketing" checked>
                    <span class="pax-toggle-track"></span>
                </label>
            </div>
            <div class="pax-consent-section">
                <div class="pax-consent-section-text">
                    <div class="pax-consent-section-title">{{ __("Préférences & analyse") }}</div>
                    <div class="pax-consent-section-desc">{{ __("Pour personnaliser votre contenu, nous utilisons des outils qui adaptent votre expérience.") }}</div>
                </div>
                <label class="pax-toggle">
                    <input type="checkbox" id="paxTogglePrefs">
                    <span class="pax-toggle-track"></span>
                </label>
            </div>
            <button type="button" id="paxConsentAccept" class="pax-btn pax-btn-primary">{{ __("Tout accepter") }}</button>
            <button type="button" id="paxConsentSave" class="pax-btn pax-btn-secondary">{{ __("Enregistrer mes choix") }}</button>
        </div>
    </div>

    <script>
    (function () {
        var overlay = document.getElementById('paxConsentOverlay');
        var banner = document.getElementById('paxConsentBanner');
        if (!overlay || !banner) { return; }

        function aucunElementTarte() { return typeof window.tarteaucitron === 'undefined' || !tarteaucitron.job || tarteaucitron.job.length === 0; }

        function decisionFaite() {
            var t = window.tarteaucitron || {};
            var jobs = t.job || [];
            if (jobs.length === 0) { return true; }
            var cookie = (t.cookie && t.cookie.read) ? t.cookie.read() : '';
            for (var i = 0; i < jobs.length; i++) {
                var k = jobs[i];
                if (cookie.indexOf(k + '=true') === -1 && cookie.indexOf(k + '=false') === -1) {
                    return false;
                }
            }
            return true;
        }

        function cacher() {
            overlay.classList.add('pax-hidden');
            document.body.style.overflow = '';
        }

        function cacherBanniere() {
            if (!banner.classList.contains('pax-hidden')) {
                banner.classList.add('pax-hidden');
                document.body.style.overflow = '';
            }
        }

        function montrerBanniere() {
            if (!banner.classList.contains('pax-hidden')) { return; }
            banner.classList.remove('pax-hidden');
            document.body.style.overflow = 'hidden';
        }

        function montrer() {
            if (!overlay.classList.contains('pax-hidden')) { return; }
            cacherBanniere();
            synchroniserToggles();
            overlay.classList.remove('pax-hidden');
            document.body.style.overflow = 'hidden';
        }

        function appliquerStats(autorise) {
            if (typeof window.tarteaucitron === 'undefined' || !tarteaucitron.userInterface || !tarteaucitron.userInterface.respondAll) { return; }
            try {
                tarteaucitron.userInterface.respondAll(autorise);
            } catch (e) {}
        }

        function synchroniserToggles() {
            var marketing = document.getElementById('paxToggleMarketing');
            var prefs = document.getElementById('paxTogglePrefs');
            if (typeof window.tarteaucitron !== 'undefined' && tarteaucitron.state) {
                var cles = Object.keys(tarteaucitron.state).filter(function (k) { return k !== 'privacy' && k !== 'refuse'; });
                var vrai = 0, faux = 0;
                cles.forEach(function (k) {
                    if (tarteaucitron.state[k] === true) { vrai++; }
                    if (tarteaucitron.state[k] === false) { faux++; }
                });
                if (vrai === 0 && faux === 0) { marketing.checked = true; }
                else { marketing.checked = vrai >= faux; }
            }
            try {
                var p = localStorage.getItem('pax_prefs_cookies');
                prefs.checked = p === null ? true : p === '1';
            } catch (e) {}
        }

        document.getElementById('paxConsentAccept').addEventListener('click', function () {
            if (typeof window.tarteaucitron !== 'undefined' && tarteaucitron.userInterface) {
                try {
                    tarteaucitron.userInterface.respondAll(true);
                    tarteaucitron.userInterface.closeAlert();
                } catch (e) {}
            }
            cacher();
        });

        document.getElementById('paxContinuerSansAccepter').addEventListener('click', function (e) {
            e.preventDefault();
            if (typeof window.tarteaucitron !== 'undefined' && tarteaucitron.userInterface) {
                try {
                    tarteaucitron.userInterface.respondAll(false);
                    tarteaucitron.userInterface.closeAlert();
                } catch (e) {}
            }
            cacher();
        });

        document.getElementById('paxConsentSave').addEventListener('click', function () {
            var marketing = document.getElementById('paxToggleMarketing').checked;
            var prefs = document.getElementById('paxTogglePrefs').checked;
            appliquerStats(marketing);
            try { localStorage.setItem('pax_prefs_cookies', prefs ? '1' : '0'); } catch (e) {}
            cacher();
        });

        document.getElementById('paxBannerAccept').addEventListener('click', function () {
            if (typeof window.tarteaucitron !== 'undefined' && tarteaucitron.userInterface) {
                try {
                    tarteaucitron.userInterface.respondAll(true);
                    tarteaucitron.userInterface.closeAlert();
                } catch (e) {}
            }
            cacherBanniere();
        });

        document.getElementById('paxBannerCustomize').addEventListener('click', function () {
            cacherBanniere();
            montrer();
        });

        document.addEventListener('tac.consent_updated', function () {
            if (aucunElementTarte() || decisionFaite()) { cacherBanniere(); cacher(); }
        });

        function attendreEtDecider(retries) {
            if (aucunElementTarte()) { return; }
            if (decisionFaite()) { cacherBanniere(); return; }
            montrerBanniere();
            if (retries > 0) { setTimeout(function () { attendreEtDecider(retries - 1); }, 300); }
        }

        window.addEventListener('load', function () {
            setTimeout(function () { attendreEtDecider(60); }, 300);
        });
    })();
    </script>

    <script>document.documentElement.classList.remove('fouc');</script>
    {{-- Bouton flottant WhatsApp --}}
    <a href="https://wa.me/22962836629?text={{ rawurlencode(__('Bonjour PaxEvent, ')) }}" class="pax-whatsapp" target="_blank" rel="noopener" aria-label="{{ __('Discuter avec nous sur WhatsApp') }}" title="{{ __('Discuter avec nous sur WhatsApp') }}">
        <i class="bi bi-whatsapp"></i>
    </a>
    <style>
        .pax-whatsapp {
            position: fixed; right: 20px; bottom: 20px; z-index: 1040;
            width: 58px; height: 58px; border-radius: 50%;
            display: grid; place-items: center;
            background: #25D366; color: #fff; font-size: 1.85rem; text-decoration: none;
            box-shadow: 0 6px 20px rgba(37, 211, 102, .45);
            transition: transform .2s, box-shadow .2s;
        }
        .pax-whatsapp:hover { color: #fff; transform: scale(1.07); box-shadow: 0 8px 26px rgba(37, 211, 102, .6); }
        @media (max-width: 575.98px) { .pax-whatsapp { right: 14px; bottom: 14px; width: 52px; height: 52px; font-size: 1.6rem; } }
    </style>
    @include('partials.loading-boutons')
</body>
</html>
