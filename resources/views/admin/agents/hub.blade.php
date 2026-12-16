@extends('layouts.app')

@section('title', 'Agents - PaxEvent')
@section('page-title', 'Agents')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Tableau de bord</a></li>
    <li class="breadcrumb-item active" aria-current="page">Agents</li>
@endsection

@section('styles')
<style>
    .agent-hero-card {
        position: relative; overflow: hidden; cursor: pointer; border: 1px solid #ede7f3; border-radius: 16px;
        background: linear-gradient(180deg, rgba(123,63,160,.05), #fff 42%);
        transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
    }
    .agent-hero-card::before {
        content:""; position:absolute; inset:0 0 auto; height:4px;
        background: linear-gradient(90deg, var(--violet), var(--violet-clair));
    }
    .agent-hero-card:hover { transform: translateY(-3px); box-shadow: 0 16px 34px rgba(48,25,52,.10); border-color: var(--violet-clair); }
    .agent-hero-icon {
        width:54px; height:54px; border-radius:14px; display:grid; place-items:center;
        background: rgba(123,63,160,.1); color: var(--violet); font-size:1.5rem; flex-shrink:0;
    }
    .agent-stat { display:flex; align-items:center; gap:.45rem; font-size:.8rem; }
    .agent-stat i { color: var(--violet); }
    .agent-stat b { color: var(--sombre); font-variant-numeric: tabular-nums; }
    .agent-glyph { position:absolute; right:-6px; bottom:-14px; font-size:7rem; color:rgba(123,63,160,.045); pointer-events:none; }
</style>
@endsection

@section('content')
<div class="page-content">
    <x-hero chip="Agents" icone="bi-people"
        titre="Vos agents"
        texte="Le scan et la vente, au même endroit."
        :etapes="[
            ['val' => $scanTotal, 'lib' => 'Scan'],
            ['val' => $venteTotal, 'lib' => 'Vente'],
            ['val' => $scanActifs + $venteActifs, 'lib' => 'Actifs', 'accent' => true],
        ]" />

    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
        <p class="text-muted mb-0 small">Choisissez l'équipe à gérer.</p>
        <div class="d-flex gap-2 flex-wrap">
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="openDemande('augmentation_agents')">
                <i class="bi bi-plus-circle me-1"></i>Demander plus d'agents
            </button>
            <a href="{{ route('admin.agents.create') }}" class="btn btn-sm text-white fw-semibold" style="background: var(--violet-clair); border-radius:10px;">
                <i class="bi bi-person-plus me-1"></i>Créer un agent
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success py-2 small">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger py-2 small">{{ session('error') }}</div>
    @endif

    <div class="row g-3">
        <div class="col-12 col-lg-6">
            <div class="agent-hero-card h-100 p-4" role="link" tabindex="0" onclick="window.location.href='{{ route('admin.agents.scan') }}'" onkeydown="if(event.key==='Enter')window.location.href='{{ route('admin.agents.scan') }}'">
                <i class="bi bi-qr-code-scan agent-glyph"></i>
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="agent-hero-icon"><i class="bi bi-qr-code-scan"></i></div>
                    <div>
                        <h5 class="mb-1 fw-bold" style="color:var(--sombre);">Agents de scan</h5>
                        <div class="text-muted" style="font-size:.82rem;">Contrôle des billets à l'entrée.</div>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-3 gap-md-4 mb-4">
                    <div class="agent-stat"><i class="bi bi-people"></i><span><b>{{ $scanTotal }}</b> <span class="text-muted">agents</span></span></div>
                    <div class="agent-stat"><i class="bi bi-check-circle"></i><span><b>{{ $scanActifs }}</b> <span class="text-muted">actifs</span></span></div>
                    <div class="agent-stat"><i class="bi bi-clock-history"></i><span><b>{{ $dernierScan ? $dernierScan->format('d/m/Y H:i') : 'Jamais' }}</b></span></div>
                </div>

                <div class="d-flex gap-2 flex-wrap">
                    <a href="{{ route('admin.agents.scan') }}" class="btn btn-sm text-white px-3" style="background:var(--violet-clair);" onclick="event.stopPropagation();">
                        Gérer les agents <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                    <a href="{{ route('admin.agents.create', ['type' => 'scan']) }}" class="btn btn-sm btn-outline-secondary" onclick="event.stopPropagation();">
                        <i class="bi bi-plus-lg me-1"></i>Ajouter
                    </a>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="agent-hero-card h-100 p-4" role="link" tabindex="0" onclick="window.location.href='{{ route('admin.agents-vente.index') }}'" onkeydown="if(event.key==='Enter')window.location.href='{{ route('admin.agents-vente.index') }}'">
                <i class="bi bi-cart-check agent-glyph"></i>
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="agent-hero-icon"><i class="bi bi-cart-check"></i></div>
                    <div>
                        <h5 class="mb-1 fw-bold" style="color:var(--sombre);">Agents de vente</h5>
                        <div class="text-muted" style="font-size:.82rem;">Vente de billets sur place.</div>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-3 gap-md-4 mb-4">
                    <div class="agent-stat"><i class="bi bi-people"></i><span><b>{{ $venteTotal }}</b> <span class="text-muted">agents</span></span></div>
                    <div class="agent-stat"><i class="bi bi-check-circle"></i><span><b>{{ $venteActifs }}</b> <span class="text-muted">actifs</span></span></div>
                    <div class="agent-stat"><i class="bi bi-ticket-perforated"></i><span><b>{{ number_format($venteTickets, 0, ',', ' ') }}</b> <span class="text-muted">tickets · {{ number_format($venteMontant, 0, ',', ' ') }} F</span></span></div>
                </div>

                <div class="d-flex gap-2 flex-wrap">
                    <a href="{{ route('admin.agents-vente.index') }}" class="btn btn-sm text-white px-3" style="background:var(--violet-clair);" onclick="event.stopPropagation();">
                        Gérer les agents <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                    <a href="{{ route('admin.agents.create', ['type' => 'vente']) }}" class="btn btn-sm btn-outline-secondary" onclick="event.stopPropagation();">
                        <i class="bi bi-plus-lg me-1"></i>Ajouter
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
