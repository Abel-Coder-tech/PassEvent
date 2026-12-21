<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset_v('images/logo_paxevent.png') }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Super Admin - PaxEvent')</title>
    <link href="/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/bootstrap-icons.min.css">
    <script src="/assets/js/chart.umd.min.js">
    </script>
    <style>
        :root {
            --sa-bg: #f4f5f7;
            --sa-sidebar: #1a1d23;
            --sa-sidebar-hover: #262a33;
            --sa-sidebar-active: #2d313a;
            --sa-primary: #6B3FA0;
            --sa-success: #27ae60;
            --sa-danger: #e74c3c;
            --sa-warning: #f39c12;
            --sa-text: #2c3e50;
            --sa-text-muted: #8898aa;
            --sa-card-bg: #ffffff;
            --sa-border: #e9ecef;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: var(--sa-bg);
            color: var(--sa-text);
            font-size: 0.875rem;
            line-height: 1.6;
        }

        .sa-wrapper { display: flex; min-height: 100vh; }

        .sa-sidebar {
            width: 250px;
            background: var(--sa-sidebar);
            color: rgba(255,255,255,0.7);
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0; left: 0; bottom: 0;
            z-index: 100;
            transition: transform 0.3s;
        }

        .sa-sidebar-brand {
            padding: 1.2rem 1.25rem;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .sa-sidebar-brand .brand-icon {
            width: 36px; height: 36px;
            background: var(--sa-primary);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem;
            color: #fff;
            flex-shrink: 0;
        }
        .sa-sidebar-brand .brand-text {
            font-weight: 700;
            font-size: 1rem;
            color: #fff;
            line-height: 1.2;
        }
        .sa-sidebar-brand .brand-sub {
            font-size: 0.65rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.5;
            font-weight: 600;
        }

        .sa-sidebar-nav {
            flex: 1;
            overflow-y: auto;
            padding: 0.75rem 0;
        }
        .sa-sidebar-nav::-webkit-scrollbar { width: 4px; }
        .sa-sidebar-nav::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 4px; }

        .sa-nav-section {
            padding: 0.5rem 1.25rem 0.3rem;
            font-size: 0.6rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.4;
            font-weight: 700;
        }

        .sa-nav-link {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.6rem 1.25rem;
            color: rgba(255,255,255,0.65);
            text-decoration: none;
            font-size: 0.82rem;
            transition: all 0.15s;
            border-left: 3px solid transparent;
        }
        .sa-nav-link:hover {
            background: var(--sa-sidebar-hover);
            color: #fff;
        }
        .sa-nav-link.active {
            background: var(--sa-sidebar-active);
            color: #fff;
            border-left-color: var(--sa-primary);
        }
        .sa-nav-link i { font-size: 1rem; width: 20px; text-align: center; }

        .sa-nav-badge {
            background: #e74c3c;
            color: #fff;
            font-size: 0.6rem;
            padding: 0.15rem 0.45rem;
            border-radius: 20px;
            margin-left: auto;
            font-weight: 700;
            line-height: 1.4;
        }
        .sa-nav-badge.amber {
            background: #f59e0b;
        }

        .sa-notif-btn {
            position: relative;
            background: none;
            border: none;
            font-size: 1.2rem;
            color: var(--sa-text-muted);
            cursor: pointer;
            padding: 0.3rem;
            line-height: 1;
        }
        .sa-notif-btn:hover { color: var(--sa-text); }
        .sa-notif-dot {
            position: absolute;
            top: -2px;
            right: -4px;
            width: 18px; height: 18px;
            background: #e74c3c;
            color: #fff;
            font-size: 0.55rem;
            font-weight: 700;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .sa-sidebar-footer {
            padding: 1rem 1.25rem;
            border-top: 1px solid rgba(255,255,255,0.06);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .sa-sidebar-footer .avatar {
            width: 32px; height: 32px;
            border-radius: 50%;
            background: var(--sa-primary);
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-size: 0.75rem; font-weight: 700;
            flex-shrink: 0;
        }
        .sa-sidebar-footer .user-info { flex: 1; min-width: 0; }
        .sa-sidebar-footer .user-name { font-size: 0.8rem; color: #fff; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sa-sidebar-footer .user-role { font-size: 0.65rem; opacity: 0.5; }
        .sa-sidebar-footer a { color: rgba(255,255,255,0.5); font-size: 0.9rem; }
        .sa-sidebar-footer a:hover { color: #fff; }
        .sa-sidebar-footer button.sa-logout-btn {
            border: 0; background: none; padding: 0;
            color: rgba(255,255,255,0.5); font-size: 0.9rem; cursor: pointer;
        }
        .sa-sidebar-footer button.sa-logout-btn:hover { color: #fff; }

        .sa-main {
            margin-left: 250px;
            flex: 1;
            min-height: 100vh;
            min-width: 0;
        }

        .sa-topbar {
            background: #fff;
            border-bottom: 1px solid var(--sa-border);
            padding: 0.75rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: -webkit-sticky;
            position: sticky;
            top: 0;
            z-index: 999;
            flex-shrink: 0;
        }
        .sa-topbar-left { display: flex; align-items: center; gap: 0.75rem; flex: 1; min-width: 0; }
        .sa-topbar-title { font-size: 1.1rem; font-weight: 700; color: var(--sa-text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sa-topbar-right { display: flex; align-items: center; gap: 0.75rem; flex-shrink: 0; }
        .sa-topbar-badge {
            display: inline-flex; align-items: center; gap: 0.35rem;
            padding: 0.3rem 0.75rem;
            background: rgba(107,63,160,0.08);
            color: var(--sa-primary);
            border-radius: 20px;
            font-size: 0.72rem;
            font-weight: 600;
        }
        .sa-topbar-date { font-size: 0.8rem; color: var(--sa-text-muted); }

        .sa-content { padding: 2.5rem 2.5rem; }

        .sa-card-body.p-0 { overflow-x: auto; -webkit-overflow-scrolling: touch; }

        .d-flex > *, .row > * { min-width: 0; }
        .kpi-value, .sa-info-value { overflow-wrap: anywhere; word-break: break-word; }
        .sa-card-header { flex-wrap: wrap; gap: 0.5rem; }

        .sa-card {
            background: var(--sa-card-bg);
            border-radius: 12px;
            border: 1px solid var(--sa-border);
            overflow: hidden;
        }
        .sa-card-body { padding: 1.25rem; }
        .sa-card-header {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid var(--sa-border);
            font-weight: 600;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .sa-info-box {
            background: #f8f7fb;
            border: 1px solid var(--sa-border);
            border-radius: 10px;
            padding: 0.6rem 0.75rem;
            height: 100%;
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }
        .sa-info-icon {
            width: 34px; height: 34px;
            flex-shrink: 0;
            border-radius: 8px;
            background: rgba(107,63,160,0.1);
            color: var(--sa-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
        }
        .sa-info-label { font-size: 0.68rem; color: var(--sa-text-muted); font-weight: 500; }
        .sa-info-value { font-size: 0.82rem; font-weight: 700; color: var(--sa-text); line-height: 1.25; overflow-wrap: anywhere; }

        .kpi-card {
            background: var(--sa-card-bg);
            border-radius: 12px;
            border: 1px solid var(--sa-border);
            padding: 1.25rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: box-shadow 0.2s;
        }
        .kpi-card:hover { box-shadow: 0 4px 20px rgba(0,0,0,0.04); }
        .kpi-icon {
            width: 48px; height: 48px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.3rem;
            flex-shrink: 0;
        }
        .kpi-info { flex: 1; }
        .kpi-value { font-size: 1.5rem; font-weight: 800; line-height: 1.2; }
        .kpi-label { font-size: 0.75rem; color: var(--sa-text-muted); text-transform: uppercase; letter-spacing: 0.3px; font-weight: 600; }

        .sa-table {
            width: 100%;
            border-collapse: collapse;
        }
        .sa-table th {
            padding: 0.7rem 0.75rem;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--sa-text-muted);
            font-weight: 700;
            border-bottom: 2px solid var(--sa-border);
            text-align: left;
        }
        .sa-table td {
            padding: 0.7rem 0.75rem;
            border-bottom: 1px solid var(--sa-border);
            font-size: 0.82rem;
            vertical-align: middle;
        }
        .sa-table tr:hover td { background: rgba(0,0,0,0.01); }

        .sa-badge {
            display: inline-block;
            padding: 0.2rem 0.6rem;
            border-radius: 6px;
            font-size: 0.68rem;
            font-weight: 600;
        }
        .sa-badge-success { background: rgba(39,174,96,0.1); color: var(--sa-success); }
        .sa-badge-danger { background: rgba(231,76,60,0.1); color: var(--sa-danger); }
        .sa-badge-warning { background: rgba(243,156,18,0.1); color: var(--sa-warning); }
        .sa-badge-info { background: rgba(107,63,160,0.1); color: var(--sa-primary); }
        .sa-badge-secondary { background: rgba(136,152,168,0.1); color: var(--sa-text-muted); }
        .sa-badge-passed { background: rgba(52,73,94,0.12); color: #2c3e50; }

        .sa-activity-item {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            padding: 0.7rem 0;
            border-bottom: 1px solid var(--sa-border);
        }
        .sa-activity-item:last-child { border-bottom: none; }
        .sa-activity-dot {
            width: 8px; height: 8px;
            border-radius: 50%;
            margin-top: 6px;
            flex-shrink: 0;
        }
        .sa-activity-content { flex: 1; min-width: 0; }
        .sa-activity-text { font-size: 0.82rem; }
        .sa-activity-time { font-size: 0.7rem; color: var(--sa-text-muted); }

        .sa-btn {
            display: inline-flex; align-items: center; gap: 0.4rem;
            padding: 0.4rem 0.9rem;
            border-radius: 8px;
            font-size: 0.78rem;
            font-weight: 600;
            border: 1px solid transparent;
            cursor: pointer;
            transition: all 0.15s;
            text-decoration: none;
        }
        .sa-btn-primary { background: var(--sa-primary); color: #fff; border-color: var(--sa-primary); }
        .sa-btn-primary:hover { background: #5a35a0; color: #fff; }
        .sa-btn-outline { background: transparent; color: var(--sa-text-muted); border-color: var(--sa-border); }
        .sa-btn-outline:hover { background: #f5f5f5; color: var(--sa-text); }
        .sa-btn-danger { background: var(--sa-danger); color: #fff; border-color: var(--sa-danger); }
        .sa-btn-danger:hover { background: #c0392b; color: #fff; }
        .sa-btn-sm { padding: 0.25rem 0.6rem; font-size: 0.72rem; }

        .sa-form-control {
            border: 1px solid var(--sa-border);
            border-radius: 8px;
            padding: 0.5rem 0.75rem;
            font-size: 0.82rem;
            width: 100%;
            transition: border-color 0.15s;
        }
        .sa-form-control:focus { border-color: var(--sa-primary); outline: none; box-shadow: 0 0 0 3px rgba(107,63,160,0.1); }

        /* Listes déroulantes avec recherche (public/assets/js/select-recherche.js) */
        .sr-conteneur { position: relative; display: block; width: 100%; }
        .sr-natif { position: absolute !important; inset: 0; width: 100% !important; height: 100% !important; opacity: 0; pointer-events: none; }
        .sr-bouton {
            display: block; width: 100%; text-align: left; background-color: #fff; cursor: pointer;
            padding-right: 2rem !important; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23625c6b' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m2 5 6 6 6-6'/%3e%3c/svg%3e");
            background-repeat: no-repeat; background-position: right 0.65rem center; background-size: 12px 10px;
        }
        .sr-bouton:disabled { background-color: #f4f3f6; color: #9a94a3; cursor: not-allowed; }
        .sr-ouvert .sr-bouton { border-color: var(--sa-primary); box-shadow: 0 0 0 3px rgba(107,63,160,0.1); }
        .sr-panneau {
            position: absolute; z-index: 1080; top: calc(100% + 4px); left: 0; min-width: 100%; width: max-content; max-width: min(420px, 90vw);
            background: #fff; border: 1px solid var(--sa-border); border-radius: 10px; box-shadow: 0 12px 32px rgba(33,28,49,0.14); padding: 6px;
        }
        .sr-champ {
            width: 100%; border: 1px solid var(--sa-border); border-radius: 7px; padding: 0.42rem 0.65rem; font-size: 0.82rem; margin-bottom: 4px;
        }
        .sr-champ:focus { outline: none; border-color: var(--sa-primary); box-shadow: 0 0 0 3px rgba(107,63,160,0.1); }
        .sr-liste { list-style: none; margin: 0; padding: 0; max-height: 260px; overflow-y: auto; }
        .sr-option { padding: 0.42rem 0.65rem; font-size: 0.82rem; border-radius: 6px; cursor: pointer; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sr-option.sr-actif { background: rgba(107,63,160,0.09); }
        .sr-option.sr-choisi { font-weight: 700; color: var(--sa-primary); }
        .sr-option.sr-desactive { color: #b3adbb; cursor: not-allowed; }
        .sr-vide { padding: 0.5rem 0.65rem; font-size: 0.8rem; color: #9a94a3; }

        .chart-container { position: relative; height: 280px; min-height: 0; width: 100%; }
        .chart-container canvas { display: block; max-width: 100%; }

        @media (max-width: 575.98px) {
            .chart-container { height: 220px; }
        }

        .toggle-sidebar {
            display: none;
            background: none;
            border: none;
            font-size: 1.3rem;
            color: var(--sa-text);
            cursor: pointer;
            padding: 0.25rem;
        }

        .sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.4);
            z-index: 99;
        }

        @media (max-width: 991.98px) {
            .sa-sidebar { transform: translateX(-100%); }
            .sa-sidebar.open { transform: translateX(0); }
            .sa-main { margin-left: 0; }
            .toggle-sidebar { display: block; }
            .sidebar-overlay.active { display: block; }
            .sa-topbar {
                position: sticky;
                top: 0;
                z-index: 99;
            }
        }

        @media (max-width: 767.98px) {
            .sa-card-body.p-0 .sa-table { min-width: 640px; white-space: nowrap; }
            .sa-topbar-badge { padding: 0.25rem 0.6rem; font-size: 0.68rem; }
        }

        @media (max-width: 575.98px) {
            .sa-content { padding: 1.25rem 1rem; }
            .sa-topbar { padding: 0.6rem 1rem; gap: 0.5rem; }
            .sa-topbar-date { display: none; }
            .sa-topbar-badge { font-size: 0.65rem; padding: 0.2rem 0.5rem; white-space: nowrap; }
            .sa-card-body.p-0 .sa-table { min-width: 560px; }
            .sa-sidebar-brand img { height: 48px; }
            .toast-container { top: 10px; right: 10px; left: 10px; }
            .toast-item { min-width: 0; width: 100%; max-width: none; }
        }

        .activity-pulse {
            width: 8px; height: 8px;
            background: var(--sa-success);
            border-radius: 50%;
            display: inline-block;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.4; transform: scale(1.3); }
            100% { opacity: 1; transform: scale(1); }
        }

        .pagination {
            display: flex;
            flex-wrap: wrap;
            justify-content: center !important;
            align-items: center;
            list-style: none;
            margin: 0;
            padding: 0;
            gap: 0.25rem;
        }
        .pagination .page-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 1.7rem;
            height: 1.7rem;
            padding: 0 0.4rem;
            border-radius: 8px !important;
            border: 1px solid var(--sa-border);
            color: var(--sa-text);
            font-size: 0.72rem;
            line-height: 1;
            white-space: nowrap;
        }
        .pagination .page-item.disabled .page-link { opacity: 0.45; }
        .pagination .page-item.active .page-link {
            background: var(--sa-primary);
            border-color: var(--sa-primary);
            color: #fff;
        }

        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 10000;
            display: flex;
            flex-direction: column;
            gap: 10px;
            pointer-events: none;
        }
        .toast-item {
            pointer-events: auto;
            min-width: 320px;
            max-width: 420px;
            padding: 16px 20px;
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 8px 32px rgba(0,0,0,0.12);
            display: flex;
            align-items: center;
            gap: 12px;
            animation: toastIn 0.3s ease;
            font-size: 14px;
            border-left: 4px solid #ddd;
        }
        .toast-item.toast-success { border-left-color: #27ae60; }
        .toast-item.toast-error { border-left-color: #e74c3c; }
        .toast-item .toast-msg { flex: 1; }
        .toast-item .toast-actions {
            display: flex;
            gap: 8px;
            flex-shrink: 0;
        }
        .toast-item .toast-btn {
            padding: 6px 14px;
            border-radius: 8px;
            border: none;
            font-size: 13px;
            cursor: pointer;
            font-weight: 500;
            transition: opacity 0.2s;
        }
        .toast-item .toast-btn:hover { opacity: 0.85; }
        .toast-item .toast-btn-retry { background: #e74c3c; color: #fff; }
        .toast-item .toast-btn-cancel { background: #f0f0f0; color: #666; }
        .toast-item .toast-close {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            color: #999;
            padding: 0 4px;
            line-height: 1;
        }
        .toast-item .toast-close:hover { color: #666; }
        @keyframes toastIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes toastOut {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
    </style>
    @stack('styles')
    @include('partials.accordeon-plus-moins')
</head>
<body>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<div class="sa-wrapper">
    <aside class="sa-sidebar" id="saSidebar">
        <div class="sa-sidebar-brand">
            <div class="brand-icon"><i class="bi bi-shield-fill-check"></i></div>
            <div>
                <img src="{{ asset_v('images/logo_paxevent.png') }}" alt="PaxEvent" height="64" class="mb-1">
                <div class="brand-sub">{{ ($saUser = auth('superadmin')->user()) && $saUser->estEquipe() ? 'Espace Equipe' : 'Super Admin' }}</div>
            </div>
        </div>

        <nav class="sa-sidebar-nav">
            @php $saUser = auth('superadmin')->user(); $estEquipe = $saUser->estEquipe(); $saPref = $estEquipe ? 'equipe.' : 'superadmin.'; @endphp
            <div class="sa-nav-section">Supervision</div>
            <a href="{{ route($saPref.'dashboard') }}" class="sa-nav-link {{ request()->routeIs($saPref.'dashboard') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2-fill"></i> Tableau de bord
            </a>
            @if(!$estEquipe)
            <a href="{{ route('superadmin.statistiques') }}" class="sa-nav-link {{ request()->routeIs('superadmin.statistiques') ? 'active' : '' }}">
                <i class="bi bi-bar-chart-fill"></i> Statistiques
            </a>
            <a href="{{ route('superadmin.securite') }}" class="sa-nav-link {{ request()->routeIs('superadmin.securite') ? 'active' : '' }}">
                <i class="bi bi-shield-fill"></i> Sécurité
            </a>
            <a href="{{ route('superadmin.journal-securite') }}" class="sa-nav-link {{ request()->routeIs('superadmin.journal-securite') ? 'active' : '' }}">
                <i class="bi bi-shield-exclamation"></i> Journal de sécurité
            </a>
            <a href="{{ route('superadmin.consentements') }}" class="sa-nav-link {{ request()->routeIs('superadmin.consentements') ? 'active' : '' }}">
                <i class="bi bi-shield-check"></i> Consentements cookies
            </a>

            <div class="sa-nav-section">Gestion</div>
            <a href="{{ route('superadmin.utilisateurs') }}" class="sa-nav-link {{ request()->routeIs('superadmin.utilisateurs') ? 'active' : '' }}">
                <i class="bi bi-people-fill"></i> Utilisateurs
            </a>
            @endif
            @if($saUser->peut('organisateurs.consulter'))
            <a href="{{ route($saPref.'organisateurs') }}" class="sa-nav-link {{ request()->routeIs($saPref.'organisateurs*') ? 'active' : '' }}">
                <i class="bi bi-person-badge-fill"></i> Organisateurs
                @php $pendingOrgs = \App\Models\User::where('role','admin')->whereIn('statut', ['en_attente', 'corrections_apportees'])->count(); @endphp
                @if($pendingOrgs > 0)<span class="sa-nav-badge amber">{{ $pendingOrgs }}</span>@endif
            </a>
            @endif
            @if(!$estEquipe)
            <a href="{{ route('superadmin.evenements') }}" class="sa-nav-link {{ request()->routeIs('superadmin.evenements', 'superadmin.evenements.*') ? 'active' : '' }}">
                <i class="bi bi-calendar-event-fill"></i> Événements
            </a>
            <a href="{{ route('superadmin.tickets-physiques') }}" class="sa-nav-link {{ request()->routeIs('superadmin.tickets-physiques*') ? 'active' : '' }}">
                <i class="bi bi-ticket-perforated-fill"></i> Tickets physiques
            </a>
            <a href="{{ route('superadmin.evenements-internes') }}" class="sa-nav-link {{ request()->routeIs('superadmin.evenements-internes*') ? 'active' : '' }}">
                <i class="bi bi-calendar-plus-fill"></i> Événements internes
            </a>
            <a href="{{ route('superadmin.qr-externes') }}" class="sa-nav-link {{ request()->routeIs('superadmin.qr-externes*') ? 'active' : '' }}">
                <i class="bi bi-qr-code"></i> QR hors plateforme
            </a>
            <a href="{{ route('superadmin.moderation') }}" class="sa-nav-link {{ request()->routeIs('superadmin.moderation') ? 'active' : '' }}">
                <i class="bi bi-shield-exclamation"></i> Moderation
            </a>
            @endif

            @if($saUser->peut('retraits.consulter', 'remboursements.consulter'))
            <div class="sa-nav-section">Finances</div>
            @endif
            @if($saUser->peut('retraits.consulter'))
            <a href="{{ route($saPref.'retraits') }}" class="sa-nav-link {{ request()->routeIs($saPref.'retraits*') ? 'active' : '' }}">
                <i class="bi bi-cash-coin"></i> Retraits
                @php $pendingRetraits = \App\Models\Withdrawal::where('status','en_attente')->count(); @endphp
                @if($pendingRetraits > 0)<span class="sa-nav-badge">{{ $pendingRetraits }}</span>@endif
            </a>
            <a href="{{ route($saPref.'demandes-modification-tarifs') }}" class="sa-nav-link {{ request()->routeIs($saPref.'demandes-modification-tarifs*') ? 'active' : '' }}">
                <i class="bi bi-tags"></i> Demandes de modif. tarifs
                @php $pendingDemandes = \App\Models\DemandeModificationTarif::where('statut','en_attente')->count(); @endphp
                @if($pendingDemandes > 0)<span class="sa-nav-badge">{{ $pendingDemandes }}</span>@endif
            </a>
            @endif
            @if(!$estEquipe)
            <div class="sa-nav-section">Affiliation</div>
            <a href="{{ route('superadmin.affiliations.dashboard') }}" class="sa-nav-link {{ request()->routeIs('superadmin.affiliations.dashboard') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i> Tableau de bord affiliation
            </a>
            <a href="{{ route('superadmin.affiliations.index') }}" class="sa-nav-link {{ request()->routeIs('superadmin.affiliations.index') || request()->routeIs('superadmin.affiliations.show') ? 'active' : '' }}">
                <i class="bi bi-people-fill"></i> Affiliés
            </a>
            <a href="{{ route('superadmin.affiliations.commissions') }}" class="sa-nav-link {{ request()->routeIs('superadmin.affiliations.commissions*') ? 'active' : '' }}">
                <i class="bi bi-cash-stack"></i> Commissions affiliation
            </a>
            <a href="{{ route('superadmin.affiliations.reversements') }}" class="sa-nav-link {{ request()->routeIs('superadmin.affiliations.reversements*') ? 'active' : '' }}">
                <i class="bi bi-cash-coin"></i> Reversements affiliation
                @php $pendingPayouts = \App\Models\AffiliatePayout::whereIn('statut', ['demande','en_cours'])->count(); @endphp
                @if($pendingPayouts > 0)<span class="sa-nav-badge">{{ $pendingPayouts }}</span>@endif
            </a>
            @endif
            @if($saUser->peut('remboursements.consulter'))
            <a href="{{ route($saPref.'remboursements.demandes') }}" class="sa-nav-link {{ request()->routeIs($saPref.'remboursements*') ? 'active' : '' }}">
                <i class="bi bi-arrow-return-left"></i> Remboursements
                @php $pendingRemb = \App\Models\DemandeRemboursement::where('statut','en_attente')->count(); @endphp
                @if($pendingRemb > 0)<span class="sa-nav-badge">{{ $pendingRemb }}</span>@endif
            </a>
            @endif

            @if($saUser->peut('support.consulter'))
            <a href="{{ route($saPref.'support') }}" class="sa-nav-link {{ request()->routeIs($saPref.'support*') ? 'active' : '' }}">
                <i class="bi bi-tools"></i> Support technique
                @php $incidentsSupport = \App\Models\Ticket::where('statut_paiement','en_attente')->whereNotNull('fedapay_transaction_id')->count(); @endphp
                @if($incidentsSupport > 0)<span class="sa-nav-badge" style="background:#e74c3c;">{{ $incidentsSupport }}</span>@endif
            </a>
            @endif

            @if(!$estEquipe)
            <a href="{{ route('superadmin.transactions') }}" class="sa-nav-link {{ request()->routeIs('superadmin.transactions') ? 'active' : '' }}">
                <i class="bi bi-cash-stack"></i> Transactions
            </a>
            <a href="{{ route('superadmin.tickets') }}" class="sa-nav-link {{ request()->routeIs('superadmin.tickets') ? 'active' : '' }}">
                <i class="bi bi-ticket-perforated-fill"></i> Tickets
            </a>
            <a href="{{ route('superadmin.acheteurs') }}" class="sa-nav-link {{ request()->routeIs('superadmin.acheteurs') ? 'active' : '' }}">
                <i class="bi bi-person-lines-fill"></i> Acheteurs
            </a>
            <a href="{{ route('superadmin.scans') }}" class="sa-nav-link {{ request()->routeIs('superadmin.scans') ? 'active' : '' }}">
                <i class="bi bi-qr-code"></i> Scans
            </a>

            <div class="sa-nav-section">Systeme</div>
            @endif

            @if($saUser->peut('notifications.consulter'))
            <a href="{{ route($saPref.'notifications') }}" class="sa-nav-link {{ request()->routeIs($saPref.'notifications*') ? 'active' : '' }}">
                <i class="bi bi-bell-fill"></i> Notifications
                @php $unreadMsgs = \App\Models\Message::where('lu',false)->whereNull('user_id')->where('objet','!=',\App\Http\Controllers\Admin\DemandeSuperAdminController::OBJET_CAMPAGNE)->count(); @endphp
                @if($unreadMsgs > 0)<span class="sa-nav-badge">{{ $unreadMsgs }}</span>@endif
            </a>
            @endif
            @if(!$estEquipe)
            <a href="{{ route('superadmin.campagnes-marketing') }}" class="sa-nav-link {{ request()->routeIs('superadmin.campagnes-marketing') ? 'active' : '' }}">
                <i class="bi bi-megaphone-fill"></i> Campagnes marketing
                @php $unreadCampagnes = \App\Models\Message::where('lu',false)->whereNull('user_id')->where('objet',\App\Http\Controllers\Admin\DemandeSuperAdminController::OBJET_CAMPAGNE)->count(); @endphp
                @if($unreadCampagnes > 0)<span class="sa-nav-badge">{{ $unreadCampagnes }}</span>@endif
            </a>
            @endif
            @if(!$estEquipe)
            <a href="{{ route('superadmin.logs') }}" class="sa-nav-link {{ request()->routeIs('superadmin.logs') ? 'active' : '' }}">
                <i class="bi bi-journal-text"></i> Logs système
            </a>
            <a href="{{ route('superadmin.newsletter') }}" class="sa-nav-link {{ request()->routeIs('superadmin.newsletter*') ? 'active' : '' }}">
                <i class="bi bi-envelope-fill"></i> Newsletter
            </a>
            @endif
            @if(!$estEquipe)
            <a href="{{ route('superadmin.parametres') }}" class="sa-nav-link {{ request()->routeIs('superadmin.parametres') ? 'active' : '' }}">
                <i class="bi bi-gear-fill"></i> Paramètres
            </a>
            @endif
        </nav>

        <div class="sa-sidebar-footer">
            <div class="avatar">{{ substr($saUser->prenom ?: $saUser->nom, 0, 1) }}</div>
            <div class="user-info">
                <div class="user-name">{{ trim(($saUser->prenom ?? '') . ' ' . $saUser->nom) }}</div>
                <div class="user-role">{{ $saUser->estSuperAdmin() ? 'Super Admin' : $saUser->libelleRoleEquipe() }}</div>
            </div>
            <button type="button" class="sa-logout-btn" data-bs-toggle="modal" data-bs-target="#saLogoutConfirmModal" title="Déconnexion" aria-label="Déconnexion">
                <i class="bi bi-box-arrow-right"></i>
            </button>
        </div>
    </aside>

    <main class="sa-main">
        <div class="sa-topbar">
            <div class="sa-topbar-left">
                <button class="toggle-sidebar" onclick="toggleSidebar()"><i class="bi bi-list"></i></button>
                <span class="sa-topbar-title">@yield('page-title', 'Tableau de bord')</span>
            </div>
            <div class="sa-topbar-right">
                <a href="{{ route($saPref.'notifications') }}" class="sa-notif-btn" title="Notifications">
                    <i class="bi bi-bell-fill"></i>
                    @php $headerUnread = \App\Models\Message::where('lu',false)->whereNull('user_id')->where('objet','!=',\App\Http\Controllers\Admin\DemandeSuperAdminController::OBJET_CAMPAGNE)->count(); @endphp
                    @if($headerUnread > 0)<span class="sa-notif-dot">{{ $headerUnread > 99 ? '99+' : $headerUnread }}</span>@endif
                </a>
                <span class="sa-topbar-badge"><i class="bi bi-shield-fill-check"></i> {{ $estEquipe ? 'Equipe PaxEvent' : 'Super Admin' }}</span>
                <span class="sa-topbar-date">{{ now()->format('d M Y') }}</span>
            </div>
        </div>

        <div class="sa-content">
            @if(session('success'))
                <script>document.addEventListener('DOMContentLoaded',function(){showToast('success',{!! Js::from(session('success')) !!});});</script>
            @endif
            @if(session('error'))
                <script>document.addEventListener('DOMContentLoaded',function(){showToast('error',{!! Js::from(session('error')) !!});});</script>
            @endif
            @yield('content')
        </div>
    </main>
</div>

<script src="/assets/js/bootstrap.bundle.min.js">
</script>
<script>
    function toggleSidebar() {
        document.getElementById('saSidebar').classList.toggle('open');
        document.getElementById('sidebarOverlay').classList.toggle('active');
    }

    document.addEventListener('click', function (e) {
        const sidebar = document.getElementById('saSidebar');
        const overlay = document.getElementById('sidebarOverlay');
        if (window.innerWidth <= 991 && sidebar.classList.contains('open') && !sidebar.contains(e.target) && e.target !== overlay) {
            // allow clicks on toggle button
        }
    });
</script>
<div id="toast-container" class="toast-container"></div>
<script>
function escapeHtml(str){if(!str)return'';var d=document.createElement('div');d.textContent=str;return d.innerHTML;}
function showToast(type,message){var c=document.getElementById('toast-container');if(!c||!message)return;var i=type==='success'?'bi-check-circle-fill':'bi-x-circle-fill';var cl=type==='success'?'#27ae60':'#e74c3c';var t=document.createElement('div');t.className='toast-item toast-'+type;var msg=document.createElement('span');msg.className='toast-msg';msg.textContent=message;t.innerHTML='<i class="bi '+i+'" style="color:'+cl+';font-size:1.3rem"></i>';t.appendChild(msg);if(type==='error'){var a=document.createElement('div');a.className='toast-actions';a.innerHTML='<button class="toast-btn toast-btn-retry" onclick="location.reload()">Réessayer</button><button class="toast-btn toast-btn-cancel" onclick="this.closest(\'.toast-item\').remove()">Annuler</button>';t.appendChild(a)}else{var b=document.createElement('button');b.className='toast-close';b.innerHTML='&times;';b.onclick=function(){t.remove()};t.appendChild(b)}c.appendChild(t);if(type!=='error'){setTimeout(function(){t.style.animation='toastOut 0.3s ease forwards';setTimeout(function(){t.remove()},300)},4000)}}
</script>
<script src="/assets/js/select-recherche.js?v={{ filemtime(public_path('assets/js/select-recherche.js')) }}"></script>
@stack('scripts')

{{-- Confirmation de déconnexion (espace superadmin) --}}
<div class="modal fade" id="saLogoutConfirmModal" tabindex="-1" aria-labelledby="saLogoutConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg" style="border-radius:16px;overflow:hidden;">
            <div class="modal-header border-0 pb-0 pt-3 px-3">
                <h5 class="modal-title d-flex align-items-center gap-2" id="saLogoutConfirmModalLabel" style="font-weight:800;color:#211c31;font-size:1rem;">
                    <i class="bi bi-box-arrow-right" style="color:#e74c3c;"></i> Se déconnecter
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body px-3 py-2">
                <p class="mb-0" style="color:#625c6b;font-size:.85rem;">Souhaitez-vous vraiment vous déconnecter ?</p>
            </div>
            <div class="modal-footer border-0 pt-0 px-3 pb-3 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal" style="color:#211c31;border-radius:8px;font-weight:600;">Non</button>
                <form action="{{ route('superadmin.logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-danger" style="border-radius:8px;font-weight:700;">Oui</button>
                </form>
            </div>
        </div>
    </div>
</div>
    @include('partials.loading-boutons')
</body>
</html>
