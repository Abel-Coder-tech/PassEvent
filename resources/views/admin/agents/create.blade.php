@extends('layouts.app')

@section('title', 'Créer un agent - PaxEvent')
@section('page-title', 'Créer un agent')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Tableau de bord</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.agents.index') }}">Agents</a></li>
    <li class="breadcrumb-item active" aria-current="page">Créer</li>
@endsection

@section('styles')
<style>
    .step-indicator { display:flex; align-items:center; gap:.6rem; margin-bottom:1.5rem; }
    .step-dot { width:26px; height:26px; border-radius:50%; display:grid; place-items:center; font-size:.75rem; font-weight:800; background:rgba(123,63,160,.12); color:var(--violet); }
    .step-dot.active { background:var(--violet); color:#fff; }
    .step-line { width:54px; height:3px; border-radius:3px; background:rgba(123,63,160,.12); }
    .step-line.done { background:var(--violet); }

    .type-card-wrap { position:relative; display:block; cursor:pointer; }
    .type-card-wrap input { position:absolute; opacity:0; pointer-events:none; }
    .type-card {
        position:relative; overflow:hidden; border:2px solid #eee7f4; border-radius:18px; padding:1.6rem;
        background:#fff; transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
        height:100%;
    }
    .type-card::after { content:""; position:absolute; right:-28px; bottom:-28px; width:130px; height:130px; border-radius:50%; background:radial-gradient(circle, rgba(123,63,160,.08), transparent 70%); }
    .type-card:hover { transform:translateY(-4px); box-shadow:0 16px 32px rgba(48,25,52,.10); border-color:var(--violet-clair); }
    .type-card-wrap input:checked + .type-card { border-color:var(--violet); box-shadow:0 0 0 3px rgba(123,63,160,.15), 0 16px 32px rgba(48,25,52,.10); background:linear-gradient(180deg, rgba(123,63,160,.04), #fff 50%); }
    .type-card-wrap input:focus-visible + .type-card { outline:2px solid var(--violet-clair); outline-offset:2px; }
    .type-icon { width:64px; height:64px; border-radius:16px; display:grid; place-items:center; font-size:1.8rem; background:rgba(123,63,160,.1); color:var(--violet); margin-bottom:1.1rem; }
    .type-check { position:absolute; top:1rem; right:1rem; width:26px; height:26px; border-radius:50%; display:grid; place-items:center; background:var(--violet); color:#fff; font-size:.8rem; opacity:0; transform:scale(.6); transition:.18s ease; }
    .type-card-wrap input:checked + .type-card .type-check { opacity:1; transform:scale(1); }
    .type-feature { display:flex; align-items:center; gap:.5rem; font-size:.8rem; color:var(--gris-fonce); margin-top:.9rem; }
    .type-feature i { color:var(--violet); }
    .type-title { font-size:1.15rem; font-weight:800; color:var(--sombre); margin-bottom:.4rem; }
    .type-desc { font-size:.85rem; color:var(--gris); margin:0; line-height:1.5; }
    .type-go { display:inline-flex; align-items:center; gap:.4rem; margin-top:1.2rem; font-size:.85rem; font-weight:700; color:var(--violet); }
</style>
@endsection

@section('content')
<div class="page-content">
    <div class="row justify-content-center">
        <div class="col-md-10 col-lg-9">
            @if (session('error'))
                <div class="alert alert-danger py-2 small">{{ session('error') }}</div>
            @endif

            @if(($etape ?? 1) === 1)
            <div class="text-center mb-4">
                <div class="step-indicator d-inline-flex">
                    <span class="step-dot active">1</span>
                    <span class="step-line"></span>
                    <span class="step-dot">2</span>
                </div>
                <h4 class="fw-bold mb-1" style="color:var(--sombre);">Quel agent voulez-vous créer ?</h4>
                <p class="text-muted mb-0" style="font-size:.9rem;">Choisissez le rôle, puis renseignez ses informations.</p>
            </div>

            <form method="GET" action="{{ route('admin.agents.create') }}" id="formTypeAgent">
                <div class="row g-4">
                    <div class="col-12 col-md-6">
                        <label class="type-card-wrap h-100">
                            <input type="radio" name="type" value="scan" required>
                            <div class="type-card h-100">
                                <span class="type-check"><i class="bi bi-check-lg"></i></span>
                                <div class="type-icon"><i class="bi bi-qr-code-scan"></i></div>
                                <div class="type-title">Agent de scan</div>
                                <p class="type-desc">Contrôle les billets à l'entrée de vos événements avec l'application PaxAgent.</p>
                                <div class="type-feature"><i class="bi bi-check2"></i> Scan QR code des billets</div>
                                <div class="type-feature"><i class="bi bi-check2"></i> Code d'accès dédié</div>
                                <span class="type-go">Choisir <i class="bi bi-arrow-right"></i></span>
                            </div>
                        </label>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="type-card-wrap h-100">
                            <input type="radio" name="type" value="vente" required>
                            <div class="type-card h-100">
                                <span class="type-check"><i class="bi bi-check-lg"></i></span>
                                <div class="type-icon"><i class="bi bi-cart-check"></i></div>
                                <div class="type-title">Agent de vente</div>
                                <p class="type-desc">Vend des billets sur place et encaisse les paiements Mobile Money.</p>
                                <div class="type-feature"><i class="bi bi-check2"></i> Vente de billets physiques</div>
                                <div class="type-feature"><i class="bi bi-check2"></i> Suivi de ses ventes</div>
                                <span class="type-go">Choisir <i class="bi bi-arrow-right"></i></span>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="d-flex justify-content-end mt-4">
                    <button type="submit" class="btn text-white fw-semibold px-4 py-2" style="background:var(--violet-clair);border-radius:10px;">
                        Suivant <i class="bi bi-arrow-right ms-1"></i>
                    </button>
                </div>
            </form>
            @else
            @php $estVente = ($type ?? '') === 'vente'; @endphp
            <div class="text-center mb-4">
                <div class="step-indicator d-inline-flex">
                    <span class="step-dot done"><i class="bi bi-check-lg"></i></span>
                    <span class="step-line done"></span>
                    <span class="step-dot active">2</span>
                </div>
            </div>
            <div class="mb-3">
                <a href="{{ route('admin.agents.create') }}" class="text-decoration-none small text-muted">
                    <i class="bi bi-arrow-left me-1"></i>Changer le type d'agent
                </a>
            </div>
            <div class="panel-card">
                <div class="panel-card-header">
                    <h5>
                        <i class="bi {{ $estVente ? 'bi-cart-check' : 'bi-qr-code-scan' }} me-2" style="color: var(--violet);"></i>
                        {{ $estVente ? 'Nouvel agent de vente' : 'Nouvel agent de scan' }}
                    </h5>
                </div>
                <div class="panel-card-body">
                    <div class="d-inline-flex align-items-center gap-2 rounded-pill px-3 py-2 mb-4 small" style="background:rgba(123,63,160,.08);color:var(--violet);">
                        <i class="bi {{ $estVente ? 'bi-cart-check' : 'bi-qr-code-scan' }}"></i>
                        {{ $estVente ? 'Agent de vente' : 'Agent de scan' }}
                    </div>

                    <form method="POST" action="{{ route('admin.agents.store') }}">
                        @csrf
                        <input type="hidden" name="type" value="{{ $type }}">

                        <div class="mb-3">
                            <label class="form-label">Nom complet</label>
                            <input type="text" name="nom" class="form-control @error('nom') is-invalid @enderror" value="{{ old('nom') }}" required placeholder="Nom de l'agent">
                            @error('nom') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required placeholder="agent@exemple.com">
                            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Événement assigné</label>
                            <select name="evenement_id" class="form-select @error('evenement_id') is-invalid @enderror" required>
                                <option value="">-- Sélectionner un événement --</option>
                                @foreach($evenements as $ev)
                                    <option value="{{ $ev->id }}" @selected(old('evenement_id') == $ev->id)>
                                        {{ $ev->titre }} — {{ $ev->date_event ? $ev->date_event->format('d/m/Y') : 'Date libre' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('evenement_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="alert alert-info py-2" style="font-size:0.85rem;">
                            <i class="bi bi-info-circle me-1"></i>
                            L'agent recevra ses identifiants par email.
                            @if(\App\Models\AppRelease::latest())
                                <span> Le lien de l'application <strong>PaxAgent</strong> sera aussi inclus.</span>
                            @endif
                        </div>

                        <button type="submit" class="btn text-white w-100 py-2" style="background: var(--violet-clair);">
                            <i class="bi bi-person-plus me-1"></i> {{ $estVente ? "Créer l'agent de vente" : "Créer l'agent de scan" }}
                        </button>
                    </form>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
