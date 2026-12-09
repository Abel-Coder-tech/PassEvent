@extends('layouts.app')

@section('title', 'Paramètres - PaxEvent')

@section('page-title', 'Paramètres')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Tableau de bord</a></li>
    <li class="breadcrumb-item active" aria-current="page">Paramètres</li>
@endsection

@section('content')
<style>
    .settings-sidebar {
        width: 220px;
        flex-shrink: 0;
    }
    .settings-nav-link {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.65rem 0.75rem;
        border-radius: 8px;
        color: var(--gris);
        font-size: 0.82rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s;
        border: none;
        background: none;
        width: 100%;
        text-align: left;
    }
    .settings-nav-link:hover {
        background: rgba(109,78,114,0.06);
        color: var(--sombre);
    }
    .settings-nav-link.active {
        background: rgba(109,78,114,0.1);
        color: var(--violet);
        font-weight: 600;
    }
    .settings-nav-link.danger {
        color: var(--danger);
    }
    .settings-nav-link.danger:hover {
        background: rgba(231,76,60,0.08);
    }
    .settings-nav-link.danger.active {
        background: rgba(231,76,60,0.12);
        color: var(--danger);
        font-weight: 600;
    }
    .settings-content {
        flex: 1;
        min-width: 0;
    }
    .settings-section {
        display: none;
    }
    .settings-section.active {
        display: block;
    }
    .avatar-wrapper {
        position: relative;
        display: inline-block;
    }
    .avatar-initial {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: var(--violet);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        font-weight: 700;
    }
    .avatar-image {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid var(--blanc-casse);
    }
    .toggle-switch {
        position: relative;
        width: 44px;
        height: 24px;
    }
    .toggle-switch input {
        opacity: 0;
        width: 0;
        height: 0;
    }
    .toggle-slider {
        position: absolute;
        cursor: pointer;
        top: 0; left: 0; right: 0; bottom: 0;
        background-color: var(--gris);
        transition: 0.3s;
        border-radius: 24px;
    }
    .toggle-slider:before {
        content: '';
        position: absolute;
        height: 18px;
        width: 18px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        transition: 0.3s;
        border-radius: 50%;
    }
    .toggle-switch input:checked + .toggle-slider {
        background-color: var(--vert);
    }
    .toggle-switch input:checked + .toggle-slider:before {
        transform: translateX(20px);
    }
    .masked-key {
        font-family: monospace;
        letter-spacing: 2px;
    }
    @media (max-width: 767.98px) {
        .settings-sidebar {
            width: 100%;
            margin-bottom: 1rem;
        }
    }
</style>

<div class="page-content">
    <p class="text-muted mb-4" style="font-size: 0.9rem;">Gerez votre compte et la configuration de la plateforme.</p>

    <div class="d-flex flex-column flex-md-row gap-4">
        {{-- Sidebar --}}
        <div class="settings-sidebar">
            <nav class="d-flex flex-column gap-1">
                <button class="settings-nav-link active" data-section="profil" onclick="showSection('profil', this)">
                    <i class="bi bi-person"></i> Profil
                </button>
                <button class="settings-nav-link" data-section="securite" onclick="showSection('securite', this)">
                    <i class="bi bi-shield-lock"></i> Securité
                </button>
                <button class="settings-nav-link" data-section="contrat" onclick="showSection('contrat', this)">
                    <i class="bi bi-file-earmark-text"></i> Contrat & autorisations
                </button>
                <button class="settings-nav-link" data-section="notifications" onclick="showSection('notifications', this)">
                    <i class="bi bi-bell"></i> Notifications
                </button>
                <button class="settings-nav-link" data-section="paiement" onclick="showSection('paiement', this)">
                    <i class="bi bi-credit-card"></i> Paiement
                </button>
                <button class="settings-nav-link" data-section="scan" onclick="showSection('scan', this)">
                    <i class="bi bi-qr-code-scan"></i> Acces scan
                </button>
                <button class="settings-nav-link danger" data-section="danger" onclick="showSection('danger', this)">
                    <i class="bi bi-exclamation-triangle"></i> Zone de danger
                </button>
            </nav>
        </div>

        {{-- Content --}}
        <div class="settings-content">
            {{-- Profil --}}
            <div id="section-profil" class="settings-section active">
                <div class="panel-card">
                    <div class="panel-card-header">
                        <h5><i class="bi bi-person me-2" style="color: var(--violet);"></i>Informations du profil</h5>
                    </div>
                    <div class="panel-card-body">
                        <p class="text-muted mb-4" style="font-size: 0.82rem;">Ces informations sont visibles par les participants sur vos evenements.</p>

                        <form action="{{ route('parametres.profil.update') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')

                            {{-- Avatar --}}
                            <div class="d-flex align-items-center gap-3 mb-4 pb-4" style="border-bottom: 1px solid var(--gris-clair);">
                                <div class="avatar-wrapper">
                                    @if(Auth::user()->avatar)
                                        <img src="{{ asset('storage/' . Auth::user()->avatar) }}" alt="Avatar" class="avatar-image">
                                    @else
                                        <div class="avatar-initial">{{ strtoupper(substr(Auth::user()->nom, 0, 1)) }}</div>
                                    @endif
                                </div>
                                <div>
                                    <div class="fw-bold" style="font-size: 0.95rem;">{{ Auth::user()->nom }}</div>
                                    <div class="text-muted" style="font-size: 0.78rem;">
                                        {{ Auth::user()->organisation ? 'Organisateur : ' . Auth::user()->organisation : 'Organisateur' }}
                                    </div>
                                    <div class="d-flex gap-2 mt-2">
                                        <label class="btn btn-sm" style="border-radius: 6px; padding: 0.25rem 0.75rem; border: 1px solid var(--vert); color: var(--vert); background: transparent; cursor: pointer; font-size: 0.78rem;">
                                            <i class="bi bi-camera me-1"></i> Changer la photo
                                            <input type="file" name="avatar" accept="image/*" class="d-none" onchange="this.form.submit()">
                                        </label>
                                        @if(Auth::user()->avatar)
                                            <form action="{{ route('parametres.avatar.delete') }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm" style="border-radius: 6px; padding: 0.25rem 0.75rem; border: 1px solid var(--danger); color: var(--danger); background: transparent; font-size: 0.78rem;" onclick="return confirm('Supprimer la photo de profil ?')">
                                                    Supprimer
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            {{-- Nom complet --}}
                            <div class="mb-3">
                                <label class="form-label fw-semibold" style="font-size: 0.82rem;">Nom complet <span class="text-danger">*</span></label>
                                <input type="text" name="nom" class="form-control" value="{{ old('nom', Auth::user()->nom) }}" required>
                                @error('nom')<div class="text-danger mt-1" style="font-size: 0.78rem;">{{ $message }}</div>@enderror
                            </div>

                            {{-- Organisation --}}
                            <div class="mb-3">
                                <label class="form-label fw-semibold" style="font-size: 0.82rem;">Organisation</label>
                                <input type="text" name="organisation" class="form-control" value="{{ old('organisation', Auth::user()->organisation) }}" placeholder="Ex: UPAO Evenements">
                                @error('organisation')<div class="text-danger mt-1" style="font-size: 0.78rem;">{{ $message }}</div>@enderror
                            </div>

                            {{-- Type de compte --}}
                            <div class="mb-3">
                                <label class="form-label fw-semibold" style="font-size: 0.82rem;">Type de compte</label>
                                <input type="text" class="form-control" value="{{ Auth::user()->type_libelle }}" readonly style="background: var(--gris-clair);">
                                <small class="text-muted">Le type de compte ne peut pas être modifié.</small>
                            </div>

                            {{-- Email --}}
                            <div class="mb-3">
                                <label class="form-label fw-semibold" style="font-size: 0.82rem;">Adresse email <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control" value="{{ old('email', Auth::user()->email) }}" required>
                                @error('email')<div class="text-danger mt-1" style="font-size: 0.78rem;">{{ $message }}</div>@enderror
                            </div>

                            {{-- Description --}}
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-semibold mb-0" style="font-size: 0.82rem;">Description</label>
                                    <span class="text-muted" style="font-size: 0.72rem;">Affichee sur la page publique de vos evenements</span>
                                </div>
                                <textarea name="description" class="form-control" rows="4" placeholder="Presentez-vous brièvement...">{{ old('description', Auth::user()->description) }}</textarea>
                                @error('description')<div class="text-danger mt-1" style="font-size: 0.78rem;">{{ $message }}</div>@enderror
                            </div>

                            <div class="d-flex justify-content-between align-items-center pt-3" style="border-top: 1px solid var(--gris-clair);">
                                <span class="text-muted" style="font-size: 0.78rem;">
                                    <i class="bi bi-clock me-1"></i>Derniere modification : {{ Auth::user()->updated_at->diffForHumans() }}
                                </span>
                                <button type="submit" class="btn btn-vert" style="border-radius: 8px;">
                                    <i class="bi bi-check-lg me-1"></i> Enregistrer les modifications
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Securite --}}
            <div id="section-securite" class="settings-section">
                <div class="panel-card">
                    <div class="panel-card-header">
                        <h5><i class="bi bi-shield-lock me-2" style="color: var(--vert);"></i>Changer le mot de passe</h5>
                    </div>
                    <div class="panel-card-body">
                        <p class="text-muted mb-4" style="font-size: 0.82rem;">Utilisez un mot de passe fort avec au moins 8 caracteres, une majuscule et un caractere special.</p>

                        <form action="{{ route('parametres.securite.update') }}" method="POST">
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label class="form-label fw-semibold" style="font-size: 0.82rem;">Mot de passe actuel <span class="text-danger">*</span></label>
                                <div class="position-relative">
                                    <input type="password" name="mot_de_passe_actuel" id="param_actuel" class="form-control" required>
                                    <button type="button" class="btn position-absolute border-0 bg-transparent toggle-password" style="right: 4px; top: 50%; transform: translateY(-50%); padding: 4px; z-index: 5;">
                                        <i class="bi bi-eye" style="color: var(--gris);"></i>
                                    </button>
                                </div>
                                @error('mot_de_passe_actuel')<div class="text-danger mt-1" style="font-size: 0.78rem;">{{ $message }}</div>@enderror
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold" style="font-size: 0.82rem;">Nouveau mot de passe <span class="text-danger">*</span></label>
                                    <div class="position-relative">
                                        <input type="password" name="mot_de_passe" id="param_new" class="form-control" required>
                                        <button type="button" class="btn position-absolute border-0 bg-transparent toggle-password" style="right: 4px; top: 50%; transform: translateY(-50%); padding: 4px; z-index: 5;">
                                            <i class="bi bi-eye" style="color: var(--gris);"></i>
                                        </button>
                                    </div>
                                    @error('mot_de_passe')<div class="text-danger mt-1" style="font-size: 0.78rem;">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold" style="font-size: 0.82rem;">Confirmer <span class="text-danger">*</span></label>
                                    <div class="position-relative">
                                        <input type="password" name="mot_de_passe_confirmation" id="param_confirm" class="form-control" required>
                                        <button type="button" class="btn position-absolute border-0 bg-transparent toggle-password" style="right: 4px; top: 50%; transform: translateY(-50%); padding: 4px; z-index: 5;">
                                            <i class="bi bi-eye" style="color: var(--gris);"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="pt-3" style="border-top: 1px solid var(--gris-clair);">
                                <button type="submit" class="btn btn-vert" style="border-radius: 8px;">
                                    <i class="bi bi-lock me-1"></i> Modifier le mot de passe
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Contrat & autorisations --}}
            <div id="section-contrat" class="settings-section">
                <div class="panel-card">
                    <div class="panel-card-header">
                        <h5><i class="bi bi-file-earmark-text me-2" style="color: var(--violet);"></i>Contrat & autorisations</h5>
                    </div>
                    <div class="panel-card-body">
                        <div class="p-3 rounded mb-3" style="background: rgba(123,63,160,0.04); border: 1px solid rgba(123,63,160,0.15);">
                            <div class="fw-bold" style="color: var(--violet); font-size: 0.95rem;">Autorisation donnée à PaxEvent</div>
                            @if(Auth::user()->mandat_actif)
                                <div class="text-muted mb-2" style="font-size: 0.78rem;">
                                    PaxEvent est autorisé à agir à votre place (depuis le {{ Auth::user()->mandat_accorde_le?->isoFormat('D MMM YYYY') }}). Vous pouvez retirer cette autorisation à tout moment : le retrait est immédiat.
                                </div>
                                <div class="d-flex gap-2 flex-wrap">
                                    @if(Auth::user()->mandat_pdf_chemin)
                                        <a href="{{ route('admin.mandat.declaration') }}" class="btn btn-sm" style="border-radius: 8px; border: 1px solid var(--violet); color: var(--violet); background: transparent;">
                                            <i class="bi bi-file-pdf me-1"></i> Ma déclaration sur l'honneur
                                        </a>
                                    @endif
                                    <form action="{{ route('admin.mandat.retirer') }}" method="POST" onsubmit="return confirm('Retirer l\'autorisation ? PaxEvent ne pourra plus agir à votre place.')">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger" style="border-radius: 8px;">Retirer l'autorisation</button>
                                    </form>
                                </div>
                            @else
                                <div class="text-muted mb-2" style="font-size: 0.78rem;">
                                    Pour que PaxEvent puisse vous aider (compléter votre profil, créer vos événements, vos agents), autorisez-le en un clic. Une déclaration sur l'honneur datée est générée. Vous pouvez la retirer à tout moment.
                                </div>
                                <form action="{{ route('admin.mandat.accorder') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-vert" style="border-radius: 8px;"><i class="bi bi-shield-check me-1"></i> Autoriser PaxEvent à agir à ma place</button>
                                </form>
                            @endif
                        </div>

                        <div class="p-3 rounded mb-3" style="background: rgba(123,63,160,0.04); border: 1px solid rgba(123,63,160,0.15);">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-bold" style="color: var(--violet); font-size: 0.95rem;">Journal PaxEvent</div>
                                    <div class="text-muted" style="font-size: 0.78rem;">Les actions réalisées par PaxEvent en votre nom, si vous lui avez demandé de l'aide.</div>
                                </div>
                                <a href="{{ route('admin.gestion.journal') }}" class="btn btn-sm" style="border-radius: 8px; border: 1px solid var(--violet); color: var(--violet); background: transparent;">
                                    <i class="bi bi-journal-text me-1"></i> Consulter
                                </a>
                            </div>
                        </div>

                        <div class="p-3 rounded mb-3" style="background: rgba(123,63,160,0.04); border: 1px solid rgba(123,63,160,0.15);">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-bold" style="color: var(--violet); font-size: 0.95rem;">Contrat de prestation</div>
                                    <div class="text-muted" style="font-size: 0.78rem;">Telecharger le contrat personnalise liant PaxEvent a votre structure.</div>
                                </div>
                                <a href="{{ route('contrat-prestation') }}" class="btn btn-sm" style="border-radius: 8px; border: 1px solid var(--violet); color: var(--violet); background: transparent;">
                                    <i class="bi bi-file-pdf me-1"></i> Telecharger (PDF)
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            {{-- Notifications --}}
            <div id="section-notifications" class="settings-section">
                <div class="panel-card">
                    <div class="panel-card-header">
                        <h5><i class="bi bi-bell me-2" style="color: var(--violet);"></i>Preferences de notification</h5>
                    </div>
                    <div class="panel-card-body">
                        <p class="text-muted mb-4" style="font-size: 0.82rem;">Choisissez les notifications que vous souhaitez recevoir par email.</p>

                        <form action="{{ route('parametres.notifications.update') }}" method="POST">
                            @csrf
                            @method('PUT')

                            <div class="d-flex justify-content-between align-items-center p-3 mb-3 rounded" style="background: var(--blanc-casse);">
                                <div>
                                    <div class="fw-semibold" style="font-size: 0.88rem;">Nouveaux evenements</div>
                                    <div class="text-muted" style="font-size: 0.78rem;">Notification lors de la creation d'un nouvel evenement</div>
                                </div>
                                <label class="toggle-switch">
                                    <input type="checkbox" name="notif_email_evenement" value="1" {{ Auth::user()->notif_email_evenement ? 'checked' : '' }}>
                                    <span class="toggle-slider"></span>
                                </label>
                            </div>

                            <div class="d-flex justify-content-between align-items-center p-3 mb-3 rounded" style="background: var(--blanc-casse);">
                                <div>
                                    <div class="fw-semibold" style="font-size: 0.88rem;">Nouveaux tickets</div>
                                    <div class="text-muted" style="font-size: 0.78rem;">Notification lors de l'achat d'un nouveau ticket</div>
                                </div>
                                <label class="toggle-switch">
                                    <input type="checkbox" name="notif_email_ticket" value="1" {{ Auth::user()->notif_email_ticket ? 'checked' : '' }}>
                                    <span class="toggle-slider"></span>
                                </label>
                            </div>

                            <div class="d-flex justify-content-between align-items-center p-3 mb-3 rounded" style="background: var(--blanc-casse);">
                                <div>
                                    <div class="fw-semibold" style="font-size: 0.88rem;">Paiements confirmes</div>
                                    <div class="text-muted" style="font-size: 0.78rem;">Notification lors de la confirmation d'un paiement</div>
                                </div>
                                <label class="toggle-switch">
                                    <input type="checkbox" name="notif_email_paiement" value="1" {{ Auth::user()->notif_email_paiement ? 'checked' : '' }}>
                                    <span class="toggle-slider"></span>
                                </label>
                            </div>

                            <div class="d-flex justify-content-between align-items-center p-3 mb-3 rounded" style="background: var(--blanc-casse);">
                                <div>
                                    <div class="fw-semibold" style="font-size: 0.88rem;">Scans effectues</div>
                                    <div class="text-muted" style="font-size: 0.78rem;">Notification lors du scan d'un ticket a l'entree</div>
                                </div>
                                <label class="toggle-switch">
                                    <input type="checkbox" name="notif_scan" value="1" {{ Auth::user()->notif_scan ? 'checked' : '' }}>
                                    <span class="toggle-slider"></span>
                                </label>
                            </div>

                            <div class="pt-3" style="border-top: 1px solid var(--gris-clair);">
                                <button type="submit" class="btn btn-vert" style="border-radius: 8px;">
                                    <i class="bi bi-check-lg me-1"></i> Enregistrer les preferences
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Paiement FedaPay --}}
            <div id="section-paiement" class="settings-section">
                <div class="panel-card">
                    <div class="panel-card-header">
                        <h5><i class="bi bi-credit-card me-2" style="color: var(--vert);"></i>Paiement</h5>
                    </div>
                    <div class="panel-card-body">
                        <div class="alert alert-info d-flex align-items-center gap-3 py-3 px-3 mb-4" style="background: rgba(66,140,121,0.06); border-radius: 10px; border: 1px solid rgba(66,140,121,0.15);">
                            <i class="bi bi-shield-check" style="font-size: 1.5rem; color: var(--vert);"></i>
                            <div style="font-size: 0.85rem;">
                                <strong class="d-block mb-1">Paiement centralisé</strong>
                                <p class="mb-0 text-muted">Les paiements sont gérés par la plateforme. Les fonds sont reversés sur votre compte via le système de retrait disponible dans la section <a href="{{ route('admin.retraits.index') }}" style="color: var(--vert); font-weight: 600;">Retraits</a>.</p>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3" style="border-top: 1px solid var(--gris-clair); padding-top: 1.25rem;">
                            <div style="min-width: 0; flex: 1 1 260px;">
                                <div class="fw-bold" style="font-size: 0.95rem;">Numéros de retrait</div>
                                <div class="text-muted" style="font-size: 0.78rem;">Veuillez ajouter vos numéros de retraits. Ils seront utilisé lors d'une demande de retrait.</div>
                            </div>
                            <button type="button" class="btn btn-vert flex-shrink-0" style="border-radius: 8px; white-space: nowrap;" data-bs-toggle="modal" data-bs-target="#modalAjouterNumero">
                                <i class="bi bi-plus-lg me-1"></i> Ajouter
                            </button>
                        </div>

                        @if(session('success_numero_retrait'))
                            <div class="alert alert-success d-flex align-items-center gap-2 py-2 px-3 mb-3" style="border-radius: 8px; font-size: 0.85rem;">
                                <i class="bi bi-check-circle"></i> {{ session('success_numero_retrait') }}
                            </div>
                        @endif

                        @if($numerosRetrait->count() === 0)
                            <div class="text-center py-4" style="color: var(--gris);">
                                <i class="bi bi-wallet2 d-block mb-2" style="font-size: 2rem;"></i>
                                <p class="mb-0" style="font-size: 0.85rem;">Aucun numéro de retrait enregistré.<br>Cliquez sur <strong>Ajouter</strong> pour en créer un.</p>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table custom-table mb-0 align-middle">
                                    <thead>
                                        <tr>
                                            <th style="font-size:0.78rem;">Opérateur</th>
                                            <th style="font-size:0.78rem;">Bénéficiaire</th>
                                            <th style="font-size:0.78rem;">Numéro Mobile Money</th>
                                            <th style="font-size:0.78rem; width:60px; text-align:right;">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($numerosRetrait as $numero)
                                            @php $cfg = $reseauxConfig[$numero->operateur] ?? null; @endphp
                                            <tr>
                                                <td>
                                                    <span class="d-inline-flex align-items-center gap-2">
                                                        <i class="{{ $cfg['icon'] ?? 'bi-phone' }}" style="color: var(--violet);"></i>
                                                        <span class="fw-bold" style="font-size:0.85rem; color: var(--violet);">{{ $cfg['label'] ?? ucfirst($numero->operateur) }}</span>
                                                    </span>
                                                </td>
                                                <td class="fw-semibold" style="font-size:0.88rem;">{{ $numero->nom }}</td>
                                                <td style="font-size:0.85rem;">{{ $numero->mobile }}</td>
                                                <td style="text-align:right;">
                                                    <form action="{{ route('parametres.numeros-retrait.destroy', $numero) }}" method="POST" onsubmit="return confirm('Supprimer ce numéro de retrait ?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm p-0 border-0 bg-transparent" title="Supprimer" style="color: var(--danger);">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                    </div>
                </div>
            </div>
            {{-- Acces scan --}}
            <div id="section-scan" class="settings-section">
                <div class="panel-card">
                    <div class="panel-card-header">
                        <h5><i class="bi bi-qr-code-scan me-2" style="color: var(--teal);"></i>Configuration du scan</h5>
                    </div>
                    <div class="panel-card-body">
                        <p class="text-muted mb-4" style="font-size: 0.82rem;">Le code d'acces scan permet a vos agents de verifier les tickets a l'entree des evenements.</p>

                        <form action="{{ route('parametres.scan.update') }}" method="POST">
                            @csrf
                            @method('PUT')

                            <div class="mb-4">
                                <label class="form-label fw-semibold" style="font-size: 0.82rem;">Code d'acces scan</label>
                                <div class="input-group">
                                    <input type="text" name="code_acces_scan" class="form-control" value="{{ old('code_acces_scan', Auth::user()->code_acces_scan) }}" placeholder="Ex: SCAN2026" maxlength="50">
                                    <button type="button" class="btn btn-secondary-custom" onclick="generateScanCode()" style="border-radius: 0 8px 8px 0;">
                                        <i class="bi bi-arrow-clockwise me-1"></i> Generer
                                    </button>
                                </div>
                                @error('code_acces_scan')<div class="text-danger mt-1" style="font-size: 0.78rem;">{{ $message }}</div>@enderror
                                <small class="text-muted mt-1 d-block">Minimum 4 caracteres. Laissez vide pour desactiver le code d'acces.</small>
                            </div>

                            @if(Auth::user()->code_acces_scan)
                                <div class="p-3 rounded mb-4" style="background: rgba(18,151,110,0.06); border-left: 4px solid var(--vert);">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="bi bi-check-circle" style="color: var(--vert); font-size: 1.25rem;"></i>
                                        <div>
                                            <div class="fw-semibold" style="font-size: 0.88rem;">Scan actif</div>
                                            <div class="text-muted" style="font-size: 0.78rem;">Le code d'acces est actuellement configure. Les agents doivent l'utiliser pour scanner les tickets.</div>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="p-3 rounded mb-4" style="background: rgba(214,137,16,0.06); border-left: 4px solid var(--warning);">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="bi bi-exclamation-triangle" style="color: var(--warning); font-size: 1.25rem;"></i>
                                        <div>
                                            <div class="fw-semibold" style="font-size: 0.88rem;">Scan non configure</div>
                                            <div class="text-muted" style="font-size: 0.78rem;">Aucun code d'acces n'est defini. Configurez-en un pour permettre le scan des tickets.</div>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            <div class="pt-3" style="border-top: 1px solid var(--gris-clair);">
                                <button type="submit" class="btn btn-vert" style="border-radius: 8px;">
                                    <i class="bi bi-check-lg me-1"></i> Enregistrer le code
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Zone de danger --}}
            <div id="section-danger" class="settings-section">
                <div class="panel-card" style="border: 1px solid rgba(231,76,60,0.2);">
                    <div class="panel-card-header" style="background: rgba(231,76,60,0.04); border-bottom-color: rgba(231,76,60,0.1);">
                        <h5><i class="bi bi-exclamation-triangle me-2" style="color: var(--danger);"></i>Zone de danger</h5>
                    </div>
                    <div class="panel-card-body">
                        <p class="text-muted mb-4" style="font-size: 0.82rem;">Ces actions sont irreversibles. Soyez sur de ce que vous faites avant de continuer.</p>

                        <div class="p-3 rounded mb-4" style="background: rgba(231,76,60,0.04); border: 1px solid rgba(231,76,60,0.15);">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-bold" style="color: var(--danger); font-size: 0.95rem;">Supprimer votre compte</div>
                                    <div class="text-muted" style="font-size: 0.78rem;">Cette action est irreversible. Tous vos evenements, tickets et donnees seront supprimes definitivement.</div>
                                </div>
                                <button type="button" class="btn btn-outline-rouge" style="border-radius: 8px; white-space: nowrap;" data-bs-toggle="modal" data-bs-target="#modalDeleteAccount">
                                    Supprimer
                                </button>
                            </div>
                        </div>

                        <div class="p-3 rounded" style="background: rgba(214,137,16,0.04); border: 1px solid rgba(214,137,16,0.15);">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-bold" style="color: var(--warning); font-size: 0.95rem;">Exporter mes donnees</div>
                                    <div class="text-muted" style="font-size: 0.78rem;">Telecharger une copie de toutes vos donnees personnelles et de vos evenements.</div>
                                </div>
                                <button type="button" class="btn btn-sm" style="border-radius: 8px; border: 1px solid var(--warning); color: var(--warning); background: transparent;">
                                    <i class="bi bi-download me-1"></i> Exporter
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal ajouter un numéro de retrait --}}
@if($errors->hasAny(['password_numero', 'operateur', 'nom', 'mobile']))
<script>
    // Erreur à l'ajout d'un numéro : on rouvre la fenêtre pour afficher le message
    document.addEventListener('DOMContentLoaded', function () {
        var m = document.getElementById('modalAjouterNumero');
        if (m && window.bootstrap) { bootstrap.Modal.getOrCreateInstance(m).show(); }
    });
</script>
@endif
<div class="modal fade" id="modalAjouterNumero" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="border-radius: 14px; border: none;">
            <div class="modal-header border-0 pb-0">
                <h5 class="fw-bold" style="color: var(--sombre);"><i class="bi bi-wallet2 me-2" style="color: var(--violet);"></i> Ajouter un numéro de retrait</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form action="{{ route('parametres.numeros-retrait.store') }}" method="POST" id="formNumeroRetrait">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" style="font-size:0.82rem; font-weight:600;">Opérateur <span class="text-danger">*</span></label>
                        <div class="row g-2" id="reseauCartes">
                            @foreach($reseauxConfig as $key => $cfg)
                            <div class="col-4">
                                <label class="reseau-carte text-center w-100" data-reseau="{{ $key }}" style="cursor:pointer; display:block; border:1px solid var(--ligne); border-radius:10px; padding:0.75rem 0.25rem; transition: all .15s;">
                                    <input type="radio" name="operateur" value="{{ $key }}" hidden style="display:none;" required>
                                    <i class="{{ $cfg['icon'] }}" style="font-size:1.25rem; color:var(--violet); display:block; margin-bottom:0.25rem;"></i>
                                    <span style="font-size:0.72rem; font-weight:600; color:#444;">{{ $cfg['label'] }}</span>
                                </label>
                            </div>
                            @endforeach
                        </div>
                        @error('operateur')<div class="text-danger mt-1" style="font-size:0.78rem;">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:0.82rem; font-weight:600;">Nom du bénéficiaire <span class="text-danger">*</span></label>
                        <input type="text" name="nom" class="form-control" placeholder="Nom et prénom en toutes lettres" required>
                        @error('nom')<div class="text-danger mt-1" style="font-size:0.78rem;">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:0.82rem; font-weight:600;">Numéro Mobile Money <span class="text-danger">*</span></label>
                        <input type="text" name="mobile" class="form-control" placeholder="Ex: +229 6X XX XX XX" required>
                        @error('mobile')<div class="text-danger mt-1" style="font-size:0.78rem;">{{ $message }}</div>@enderror
                        <small class="text-muted">Doit correspondre au réseau sélectionné</small>
                    </div>
                    @if(! Auth::user()->google_only)
                        <div class="mb-3">
                            <label class="form-label" style="font-size:0.82rem; font-weight:600;" for="password_numero">Votre mot de passe <span class="text-danger">*</span></label>
                            <input type="password" name="password_numero" id="password_numero" class="form-control @error('password_numero') is-invalid @enderror" autocomplete="current-password" required>
                            @error('password_numero')<div class="text-danger mt-1" style="font-size:0.78rem;">{{ $message }}</div>@enderror
                            <small class="text-muted">Pour votre sécurité, l'ajout d'un numéro qui recevra vos retraits est confirmé par votre mot de passe.</small>
                        </div>
                    @else
                        <div class="alert alert-info py-2 px-3 mb-3 small">
                            <i class="bi bi-google me-1"></i> Votre compte Google ne demande pas de mot de passe : votre session connectée suffit pour ajouter un numéro de retrait.
                        </div>
                    @endif
                    <button type="submit" class="btn w-100 py-2" style="background: linear-gradient(135deg, var(--violet-clair), var(--violet-clair)); color: #fff; font-weight:700; border-radius:10px; border:none;">
                        <i class="bi bi-check-lg me-1"></i> Sauvegarder
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="modalDeleteAccount" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 12px; border: 1px solid rgba(231,76,60,0.2);">
            <div class="modal-header" style="border-bottom-color: rgba(231,76,60,0.1);">
                <h5 class="modal-title" style="color: var(--danger);">
                    <i class="bi bi-exclamation-triangle me-2"></i>Supprimer mon compte
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger" style="border-radius: 8px; font-size: 0.85rem;">
                    <strong>Attention !</strong> Cette action est irreversible.
                </div>
                <p class="text-muted" style="font-size: 0.88rem;">Pour confirmer la suppression, tapez <strong>supprimer</strong> ci-dessous :</p>
                <form action="{{ route('parametres.compte.delete') }}" method="POST">
                    @csrf
                    <input type="text" name="confirmation" class="form-control" placeholder="Tapez 'supprimer'" required>
                    @error('confirmation')<div class="text-danger mt-1" style="font-size: 0.78rem;">{{ $message }}</div>@enderror
                    <div class="d-flex justify-content-end gap-2 mt-3">
                        <button type="button" class="btn btn-secondary-custom" data-bs-dismiss="modal" style="border-radius: 8px;">Annuler</button>
                        <button type="submit" class="btn btn-outline-rouge" style="border-radius: 8px;">Supprimer definitivement</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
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

function showSection(sectionId, el) {
    document.querySelectorAll('.settings-section').forEach(s => s.classList.remove('active'));
    document.querySelectorAll('.settings-nav-link').forEach(l => l.classList.remove('active'));

    document.getElementById('section-' + sectionId).classList.add('active');
    if (el) el.classList.add('active');

    if ((location.hash || '').replace('#', '') !== sectionId) {
        location.hash = sectionId;
    }
}

function openSectionByName(name) {
    const btn = document.querySelector('.settings-nav-link[data-section="' + name + '"]');
    const target = document.getElementById('section-' + name);
    if (!target) return false;
    if (btn) {
        showSection(name, btn);
    } else {
        document.querySelectorAll('.settings-section').forEach(s => s.classList.remove('active'));
        document.querySelectorAll('.settings-nav-link').forEach(l => l.classList.remove('active'));
        target.classList.add('active');
    }
    return true;
}

function applyHashSection() {
    const hash = (location.hash || '').replace('#', '');
    if (hash && openSectionByName(hash)) {
        const target = document.getElementById('section-' + hash);
        if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

document.addEventListener('DOMContentLoaded', applyHashSection);
window.addEventListener('hashchange', applyHashSection);

function generateScanCode() {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    let code = 'SCAN-';
    for (let i = 0; i < 6; i++) {
        code += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    document.querySelector('input[name="code_acces_scan"]').value = code;
}

document.querySelectorAll('.reseau-carte').forEach(card => {
    card.addEventListener('click', function() {
        document.querySelectorAll('.reseau-carte').forEach(c => c.style.borderColor = '#e5e0e8');
        this.style.borderColor = 'var(--violet)';
        this.style.boxShadow = '0 0 0 2px rgba(123,63,160,0.15)';
    });
});
</script>
@endsection
