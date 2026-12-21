@php
    $demande = $mode === 'demander';
    $titrePage = $demande ? 'Demander des tickets' : 'Générer mes tickets';
@endphp
@extends('layouts.app')

@section('title', $titrePage.' - Vente physique')
@section('page-title', $titrePage)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.lots-physiques.index') }}">Vente physique</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $titrePage }}</li>
@endsection

@section('content')
<div class="page-content">
<style>
    .wz-layout{display:flex;flex-wrap:wrap;gap:16px;align-items:flex-start;max-width:980px;margin:0 auto}
    .wz-side{flex:1 1 190px;max-width:220px;background:#fff;border-radius:12px;padding:10px;border:1px solid var(--ligne);position:sticky;top:16px}
    .wz-main{flex:1 1 460px;min-width:0;background:#fff;border-radius:12px;border:1px solid var(--ligne);padding:22px}
    @media (max-width:767.98px){.wz-side{position:static;display:flex;max-width:none;width:100%;overflow-x:auto;gap:4px}.wz-stepbtn{width:auto!important;white-space:nowrap}}
@media (max-width:575.98px){.wz-stepbtn:not(.is-on) > span:last-child{display:none}}
    .wz-stepbtn{display:flex;align-items:center;gap:10px;width:100%;padding:8px 10px;border:0;background:none;border-radius:9px;text-align:left;font-size:.85rem;color:#5d5766;min-height:42px}
    .wz-stepbtn:hover{background:var(--violet-pale)}
    .wz-stepbtn.is-on{background:var(--violet-pale);color:var(--violet);font-weight:600}
    .wz-dot{width:26px;height:26px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.76rem;font-weight:700;background:var(--fond);color:#5d5766;flex:none}
    .wz-stepbtn.is-on .wz-dot{background:var(--violet);color:#fff}
    .wz-stepbtn.is-done .wz-dot{background:var(--vert);color:#fff}
    .wz-progress{height:5px;background:var(--fond);border-radius:99px;overflow:hidden;margin-bottom:9px}
    .wz-bar{height:100%;width:0;background:var(--violet);border-radius:99px;transition:width .25s}
    .wz-kicker{font-size:.72rem;font-weight:600;letter-spacing:.04em;text-transform:uppercase;color:var(--gris-fonce);margin-bottom:4px}
    .wz-titre{font-size:1.1rem;font-weight:700;margin-bottom:14px}
    .wz-nav{display:flex;justify-content:space-between;gap:8px;margin-top:20px;padding-top:14px;border-top:1px solid var(--ligne);flex-wrap:wrap}
    .event-card{cursor:pointer;border:1.5px solid var(--ligne);border-radius:12px;padding:.8rem .9rem;transition:all .18s;height:100%}
    .event-card:hover{border-color:#c4a6dd;transform:translateY(-1px);box-shadow:0 4px 14px rgba(84,38,128,.08)}
    .event-card.selected{border-color:var(--violet);background:rgba(84,38,128,.04)}
    .event-check{width:22px;height:22px;border-radius:50%;border:1.5px solid var(--ligne);display:flex;align-items:center;justify-content:center;color:transparent;font-size:.85rem;flex-shrink:0}
    .event-card.selected .event-check{background:var(--violet);border-color:var(--violet);color:#fff}
    .tarif-row{padding:.8rem 0;border-bottom:1px solid #f1f0f3}
    .tarif-row:last-child{border-bottom:none}
    .stepper{display:inline-flex;align-items:center;background:#f4f2f7;border-radius:10px;padding:3px}
    .st-btn{width:28px;height:28px;border:none;background:#fff;border-radius:8px;color:var(--violet);font-weight:700;box-shadow:0 1px 3px rgba(0,0,0,.08);display:flex;align-items:center;justify-content:center}
    .st-btn:hover{background:var(--violet);color:#fff}
    .stepper input{width:56px;border:none;background:transparent;text-align:center;font-weight:700;outline:none;-moz-appearance:textfield}
    .stepper input::-webkit-outer-spin-button,.stepper input::-webkit-inner-spin-button{-webkit-appearance:none}
    .recap-ligne{display:flex;justify-content:space-between;align-items:center;padding:.55rem 0;border-bottom:1px dashed var(--ligne);font-size:.88rem}
    .recap-ligne:last-child{border-bottom:none}
    .total-block{background:linear-gradient(135deg,rgba(84,38,128,.06),rgba(124,58,237,.06));border-radius:12px;padding:.8rem 1rem}
.wz-format-check{display:flex;align-items:center;gap:.5rem;padding:.55rem .6rem;border:1.5px solid var(--ligne);border-radius:10px;cursor:pointer;font-size:.82rem;background:#fff}
.wz-format-check:hover{border-color:var(--violet-clair)}
.wz-format-check input{accent-color:var(--violet);flex-shrink:0}
</style>

<form method="POST" id="formAssistant" data-loading="manual" enctype="multipart/form-data" novalidate
      action="{{ $demande ? route('demande-superadmin.store') : route('admin.lots-physiques.commander') }}">
    @csrf
    @if($demande)<input type="hidden" name="objet" value="ticket_physique">@endif
    <input type="hidden" name="evenement_id" id="evenement_id" value="">
    <div id="quantitesContainer"></div>

    <div class="wz-layout">
        <nav class="wz-side" aria-label="Étapes">
            <button type="button" class="wz-stepbtn" data-aller="evenement"><span class="wz-dot" data-dot>1</span><span>Événement</span></button>
            <button type="button" class="wz-stepbtn" data-aller="quantites"><span class="wz-dot" data-dot>2</span><span>Quantités</span></button>
            <button type="button" class="wz-stepbtn" data-aller="template"><span class="wz-dot" data-dot>3</span><span>Template</span></button>
            <button type="button" class="wz-stepbtn" data-aller="recap"><span class="wz-dot" data-dot>4</span><span>Récapitulatif</span></button>
        </nav>

        <div class="wz-main">
            <div class="wz-progress"><div class="wz-bar" id="wzBar"></div></div>
            <div class="wz-kicker" id="wzKicker">Étape 1</div>
            <div class="wz-titre" id="wzTitre"></div>

            @if($errors->any())
            <div class="alert alert-danger py-2 small mb-3">{{ $errors->first() }}</div>
            @endif

            {{-- Étape : événement --}}
            <section class="wz-step" data-etape="evenement">
                @if($evenementsAuto->isEmpty())
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-calendar-x" style="font-size:2.2rem;"></i>
                    <p class="mt-2 mb-0 small">Aucun événement à venir avec des tarifs actifs.</p>
                </div>
                @else
                <div class="row g-2">
                    @foreach($evenementsAuto as $ev)
                    <div class="col-12 col-md-6">
                        <div class="event-card" data-id="{{ $ev['id'] }}" onclick="selectionnerEvenement({{ $ev['id'] }}, this)">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div style="min-width:0;">
                                    <div class="fw-semibold text-truncate">{{ $ev['titre'] }}</div>
                                    <div class="text-muted" style="font-size:.78rem;">
                                        @if($ev['date_event'])<i class="bi bi-clock me-1"></i>{{ $ev['date_event'] }}@else<i class="bi bi-infinity me-1"></i>Date libre @endif
                                        @if($ev['gratuit'])<span class="badge bg-success ms-1" style="font-size:.62rem;">Gratuit</span>@endif
                                    </div>
                                </div>
                                <span class="event-check"><i class="bi bi-check-lg"></i></span>
                            </div>
                            <div class="mt-2 d-flex flex-wrap gap-1">
                                @foreach($ev['tarifs'] as $t)
                                <span class="badge bg-light text-dark border" style="font-size:.66rem;">{{ $t['nom'] }}</span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif
            </section>

            {{-- Étape : quantités --}}
            <section class="wz-step d-none" data-etape="quantites">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-1">
                    <p class="text-muted small mb-0">Pour <strong id="qtesEventTitre"></strong></p>
                    <small class="text-muted">Commission : <strong>{{ number_format($tauxCommission, 1, ',', '') }} %</strong> du prix du billet (grille 3 % / 2 %, taux confirmé à la clôture)</small>
                </div>
                <div id="tarifsListe"></div>
                <div id="erreurQuantites" class="text-danger small mt-2 d-none" role="alert"></div>
                <div class="d-flex justify-content-between align-items-center pt-2 mt-1 border-top">
                    <span class="small text-muted"><strong id="totalBillets" class="text-dark">0</strong> billet(s)</span>
                    <span class="small">Total à payer : <strong id="totalPayer" style="font-size:1.15rem;color:var(--violet);">0 F</strong></span>
                </div>
                @unless($demande)
                <div class="mt-3">
                    <label class="form-label small fw-semibold">Email de réception des planches <span class="text-muted fw-normal">(facultatif)</span></label>
                    <input type="email" name="email_reception" class="form-control form-control-sm" value="{{ old('email_reception', $emailDefaut) }}">
                </div>
                @endunless
            </section>

            {{-- Étape : template (demande uniquement) --}}
            @if($demande)
            <section class="wz-step d-none" data-etape="template">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Types de tickets souhaités</label>
                    <div class="row g-2">
                        @foreach(\App\Models\LotPhysique::FORMATS as $val => $details)
                        <div class="col-6 col-md-4">
                            <label class="wz-format-check">
                                <input type="checkbox" class="format-check" name="formats[]" value="{{ $val }}" @checked($val === 's1')>
                                <span>{{ $details['label'] }}</span>
                            </label>
                        </div>
                        @endforeach
                    </div>
                    <div class="form-text mt-1" id="indiceTypes">Sélectionnez un type par tarif choisi à l’étape précédente.</div>
                </div>

                <div class="form-check mb-3">
                    <input type="checkbox" class="form-check-input" id="memeImage" name="meme_image" value="1">
                    <label class="form-check-label small" for="memeImage">Utiliser le même visuel pour tous les tarifs sélectionnés</label>
                </div>

                @foreach(\App\Models\LotPhysique::FORMATS as $val => $details)
                <div class="mb-3 template-par-type" data-template="{{ $val }}" @if($val !== 's1') style="display:none;" @endif>
                    <label class="form-label small fw-semibold">Image — {{ $details['label'] }} <span class="text-muted fw-normal">(PNG, 10 Mo max.)</span></label>
                    <input type="file" name="templates[{{ $val }}]" id="template_{{ $val }}" class="form-control form-control-sm template-input" data-format="{{ $val }}" accept="image/png">
                </div>
                @endforeach

                <div id="templateCommun" class="mb-3" style="display:none;">
                    <label class="form-label small fw-semibold">Image du ticket <span class="text-muted fw-normal">(PNG, 10 Mo max.)</span></label>
                    <input type="file" name="template_image" id="templateImage" class="form-control form-control-sm" accept="image/png">
                </div>
                <div class="text-danger small mt-1 d-none" id="errTemplate"></div>

                <div class="row g-2 mb-3 d-none" data-custom>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Largeur (mm)</label>
                        <input type="number" name="largeur_personnalisee" id="largeur" class="form-control form-control-sm" min="30" max="200" step="0.1" value="{{ old('largeur_personnalisee') }}">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Hauteur (mm)</label>
                        <input type="number" name="hauteur_personnalisee" id="hauteur" class="form-control form-control-sm" min="30" max="200" step="0.1" value="{{ old('hauteur_personnalisee') }}">
                    </div>
                </div>

                <label class="d-flex align-items-start gap-2 mb-3 p-3" for="chkImpression" style="border:1.5px solid #e5e0ea;border-radius:12px;cursor:pointer;background:#fff;">
                    <input type="checkbox" class="form-check-input mt-1" id="chkImpression" name="avec_impression" value="1" style="flex-shrink:0;">
                    <span>
                        <span class="fw-semibold d-block small">Je souhaite l'impression de mes tickets</span>
                        <span class="text-muted" style="font-size:.78rem;">Papier 265 F/planche A4 · Bracelet Tyvek 150 F/l'unité.</span>
                    </span>
                </label>
                <div id="recapImpressionDetail" class="small mb-3 d-none" style="background:rgba(84,38,128,.06);border-radius:10px;padding:.6rem .8rem;"></div>

                <div>
                    <label class="form-label small fw-semibold">Message <span class="text-muted fw-normal">(facultatif)</span></label>
                    <textarea name="message" class="form-control form-control-sm" rows="3" maxlength="2000">{{ old('message') }}</textarea>
                </div>
            </section>
            @else
            <section class="wz-step d-none" data-etape="template">
                <h2 class="wz-h">Template</h2>
                <p class="wz-sub">Vos planches seront générées avec le template standard PaxEvent.</p>
                <div class="alert alert-light border py-3 px-3 mb-0 small" style="font-size:.85rem;">
                    <i class="bi bi-info-circle me-1"></i> Après le paiement, vous pourrez personnaliser la position du QR code depuis l'éditeur de template de chaque lot.
                </div>
            </section>
            @endif

            {{-- Étape : récapitulatif --}}
            <section class="wz-step d-none" data-etape="recap">
                <div id="recapApercu" class="mb-3 text-center d-none">
                    <img id="recapApercuImg" alt="Aperçu du ticket" style="max-height:150px;max-width:100%;border:1px solid #e5e0ea;border-radius:10px;background:#fff;">
                    <div id="recapTemplate" class="small text-muted mt-1"></div>
                </div>
                <div class="small text-muted mb-2">Événement : <strong id="recapEvenement" class="text-dark"></strong></div>
                <div id="recapLignes" class="mb-2"></div>

                <div class="total-block d-flex justify-content-between align-items-center mb-3">
                    <span class="fw-semibold small" id="recapTotalLibelle">Total à payer</span>
                    <strong id="recapTotal" style="font-size:1.25rem;color:var(--violet);">0 F</strong>
                </div>
                <div id="recapEmail" class="small text-muted mb-2"></div>
                <div id="recapMessage" class="small text-muted"></div>
            </section>

            <div class="wz-nav">
                <div>
                    <button type="button" class="btn btn-sm btn-secondary-custom" id="btnRetour" onclick="retourEtape()">Retour</button>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <a href="{{ route('admin.lots-physiques.index') }}" class="btn btn-sm btn-secondary-custom">Annuler</a>
                    <button type="button" class="btn btn-sm text-white" id="btnPrincipal" style="background:{{ $demande ? 'var(--vert)' : 'var(--violet)' }};border-radius:8px;font-weight:600;min-width:170px;" disabled onclick="actionPrincipale()">Suivant</button>
                </div>
            </div>
        </div>
    </div>
</form>
</div>
@endsection

@section('scripts')
<script>
const DEMANDE = @json($demande);
const EVENEMENTS = @json($evenementsAuto);
let TAUX = {{ $tauxCommission }};
const FORMATS = @json(\App\Models\LotPhysique::FORMATS);
const PRIX_FEUILLE_A4 = {{ \App\Models\LotPhysique::PRIX_FEUILLE_A4 }};
const PRIX_BRACELET = {{ \App\Models\LotPhysique::PRIX_BRACELET_TYVEEK }};
const TAILLE_MAX_IMAGE = {{ \App\Models\LotPhysique::TAILLE_MAX_TEMPLATE_OCTETS }};
const SEUIL_COMMISSION = {{ \App\Models\LotPhysique::SEUIL_GRAND_EVENEMENT }};
const TAUX_PETIT = {{ \App\Models\LotPhysique::TAUX_PETIT_EVENEMENT }};
const TAUX_GRAND = {{ \App\Models\LotPhysique::TAUX_GRAND_EVENEMENT }};

function formatsSelectionnes() {
    return Array.from(document.querySelectorAll('.format-check:checked')).map(c => c.value);
}

function syncTemplates() {
    const meme = document.getElementById('memeImage') && document.getElementById('memeImage').checked;
    const selectionnes = formatsSelectionnes();
    document.querySelectorAll('.template-par-type').forEach(el => {
        el.style.display = (!meme && selectionnes.includes(el.dataset.template)) ? '' : 'none';
    });
    const commun = document.getElementById('templateCommun');
    if (commun) commun.style.display = meme ? '' : 'none';
    document.querySelectorAll('[data-custom]').forEach(el => {
        el.classList.toggle('d-none', !selectionnes.includes('custom'));
    });
}

let derniereErreurImages = '';
function verifierImages(afficher) {
    const err = document.getElementById('errTemplate');
    let msg = '';
    const selectionnes = formatsSelectionnes();
    if (!selectionnes.length) msg = 'Choisissez au moins un type de ticket.';

    if (!msg) {
        const meme = document.getElementById('memeImage') && document.getElementById('memeImage').checked;
        const champs = meme
            ? ['templateImage']
            : selectionnes.map(f => 'template_' + f);
        for (const id of champs) {
            const input = document.getElementById(id);
            const f = input && input.files[0];
            if (!f) { msg = 'Importez l’image pour chaque type sélectionné.'; break; }
            if (!/\.png$/i.test(f.name || '') || f.type !== 'image/png') { msg = 'Format accepté : PNG uniquement.'; break; }
            if (f.size > TAILLE_MAX_IMAGE) { msg = 'L’image dépasse 10 Mo.'; break; }
        }
    }
    derniereErreurImages = msg;
    if (afficher) { err.textContent = msg; err.classList.toggle('d-none', !msg); }
    return !msg;
}

function coutImpression(qte) {
    const chk = document.getElementById('chkImpression');
    if (!chk || !chk.checked || qte <= 0) return 0;
    const formats = formatsSelectionnes();
    const cle = formats[0] || 's1';
    const f = FORMATS[cle] || FORMATS.s1;
    if (cle === 'br') return Math.round(qte * PRIX_BRACELET * 100) / 100;
    const parFeuille = Math.max(1, (f.colonnes || 1) * (f.lignes || 1));
    return Math.ceil(qte / parFeuille) * PRIX_FEUILLE_A4;
}
const ETAPES = ['evenement', 'quantites', 'template', 'recap']; // 4 étapes partout
const TITRES = {
    evenement: 'Choisissez l’événement',
    quantites: 'Combien de tickets ?',
    template: 'Votre template de ticket',
    recap: 'Vérifiez avant de valider',
};
let evenementCourant = null;
let etape = 0;
let totaux = { totalBillets: 0, totalCommission: 0, totalImpression: 0 };

function allerA(nom) {
    const idx = ETAPES.indexOf(nom);
    if (idx < 0 || idx > etapeMaxAccessible()) {
        if (typeof showToast === 'function') showToast('error', 'Complétez les étapes précédentes avant de continuer.');
        return;
    }
    etape = idx;
    if (nom === 'template') syncLimiteFormats();
    if (nom === 'recap') remplirRecap();
    document.querySelectorAll('.wz-step').forEach(s => s.classList.toggle('d-none', s.dataset.etape !== nom));
    document.querySelectorAll('.wz-stepbtn').forEach(b => {
        const pos = ETAPES.indexOf(b.dataset.aller);
        b.classList.toggle('is-on', pos === idx);
        b.classList.toggle('is-done', pos < idx);
        b.querySelector('[data-dot]').innerHTML = pos < idx ? '<i class="bi bi-check-lg"></i>' : String(pos + 1);
    });
    document.getElementById('wzBar').style.width = Math.round(((idx + 1) / ETAPES.length) * 100) + '%';
    document.getElementById('wzKicker').textContent = 'Étape ' + (idx + 1) + ' sur ' + ETAPES.length;
    document.getElementById('wzTitre').textContent = TITRES[nom];
    document.getElementById('btnRetour').style.visibility = idx === 0 ? 'hidden' : 'visible';
    majBouton();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

// On ne saute pas une étape non remplie depuis la barre latérale
function etapeMaxAccessible() {
    if (!evenementCourant) return 0;
    if (totaux.totalBillets === 0) return 1;
    if (DEMANDE && !templateValide(false)) return 2;
    return ETAPES.length - 1;
}

document.querySelectorAll('[data-aller]').forEach(b => b.addEventListener('click', () => allerA(b.dataset.aller)));

function selectionnerEvenement(id, el) {
    document.querySelectorAll('.event-card').forEach(c => c.classList.remove('selected'));
    el.classList.add('selected');
    evenementCourant = EVENEMENTS.find(e => e.id === id);
    if (evenementCourant && evenementCourant.taux) TAUX = evenementCourant.taux;
    document.getElementById('evenement_id').value = id;
    document.getElementById('qtesEventTitre').textContent = evenementCourant.titre;

    const liste = document.getElementById('tarifsListe');
    liste.innerHTML = '';
    evenementCourant.tarifs.forEach(t => {
        const div = document.createElement('div');
        div.className = 'tarif-row';
        div.innerHTML =
            '<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">' +
              '<div><div class="fw-semibold tarif-nom">' + escapeHtml(t.nom) + '</div>' +
              '<small class="text-muted">' + fmt(t.prix) + ' F / billet</small></div>' +
              '<div class="stepper">' +
                '<button type="button" class="st-btn" onclick="ajuster(this, -1)">&minus;</button>' +
                '<input type="number" min="0" max="2000" value="0" data-tarif="' + t.id + '" data-prix="' + t.prix + '" oninput="recalc()">' +
                '<button type="button" class="st-btn" onclick="ajuster(this, 1)">+</button>' +
              '</div>' +
            '</div>' +
            '<div class="small text-muted mt-1">Commission : <span class="lc fw-semibold">0 F</span></div>';
        liste.appendChild(div);
    });
    recalc();
}

function ajuster(btn, delta) {
    const input = btn.parentElement.querySelector('input');
    input.value = Math.max(0, Math.min(2000, (parseInt(input.value) || 0) + delta));
    recalc();
}

let quantitesValides = false;

function validerQuantitesLive() {
    const box = document.getElementById('erreurQuantites');
    let msg = '';
    document.querySelectorAll('#tarifsListe input').forEach(input => {
        const q = parseInt(input.value) || 0;
        if (q < 0) msg = 'La quantité ne peut pas être négative.';
        else if (q > 2000) msg = 'Maximum 2000 tickets par tarif.';
    });
    if (!msg && totaux.totalBillets === 0) msg = 'Indiquez au moins une quantité de tickets.';
    quantitesValides = !msg;
    if (box) { box.textContent = msg; box.classList.toggle('d-none', !msg); }
    return quantitesValides;
}

function nombreTarifsSelectionnes() {
    return Array.from(document.querySelectorAll('#tarifsListe input')).filter(i => (parseInt(i.value) || 0) > 0).length;
}

function syncLimiteFormats(nouveau) {
    const n = nombreTarifsSelectionnes();
    const memeBox = document.getElementById('memeImage');
    if (memeBox && n <= 1 && memeBox.checked) memeBox.checked = false;
    if (memeBox) memeBox.disabled = n <= 1; // inutile avec un seul tarif
    const meme = memeBox && memeBox.checked;
    const max = meme ? 1 : Math.max(1, n);
    const cases = Array.from(document.querySelectorAll('.format-check'));
    const cochees = cases.filter(c => c.checked);

    // On ne bloque pas les autres choix : en sélectionner un autre
    // décoche simplement le précédent (la règle reste : max = nb de tarifs).
    if (cochees.length > max) {
        const garder = nouveau && cochees.includes(nouveau) ? nouveau : cochees[cochees.length - 1];
        cochees.forEach(c => { if (c !== garder) c.checked = false; });
    }
    cases.forEach(c => { c.disabled = false; });

    const indice = document.getElementById('indiceTypes');
    if (indice) {
        indice.textContent = 'Vous avez sélectionné '+n+' tarif(s). ' + (meme
            ? 'Un seul visuel sera utilisé pour tous.'
            : 'Choisissez jusqu\'à '+max+' type(s), avec un visuel chacun.');
    }
    syncTemplates();
}

function commissionDuLot(qte, prix, etat) {
    if (!evenementCourant || !evenementCourant.nouvelle_regle) {
        return { montant: Math.round(qte * prix * TAUX) / 100, taux: TAUX };
    }
    let montant = 0, sommeTaux = 0;
    for (let k = 0; k < qte; k++) {
        const rang = etat.deja + k + 1;
        const taux = rang <= SEUIL_COMMISSION ? TAUX_PETIT : TAUX_GRAND;
        montant += prix * taux / 100;
        sommeTaux += taux;
    }
    etat.deja += qte;
    return {
        montant: Math.round(montant * 100) / 100,
        taux: qte > 0 ? Math.round(sommeTaux / qte * 100) / 100 : TAUX_PETIT,
    };
}

function recalc() {
    let totalBillets = 0, totalCommission = 0, totalImpression = 0;
    const etatCommission = { deja: (evenementCourant && evenementCourant.deja_generes) || 0 };
    document.querySelectorAll('#tarifsListe .tarif-row').forEach(row => {
        const input = row.querySelector('input');
        const qte = Math.max(0, Math.min(2000, parseInt(input.value) || 0));
        input.value = qte;
        const calcul = commissionDuLot(qte, parseFloat(input.dataset.prix), etatCommission);
        const commission = calcul.montant;
        row.querySelector('.lc').textContent = fmt(commission) + ' F (' + calcul.taux + ' %)';
        totalBillets += qte;
        totalCommission += commission;
        totalImpression += coutImpression(qte);
    });
    totaux = {
        totalBillets,
        totalCommission: Math.round(totalCommission * 100) / 100,
        totalImpression: Math.round(totalImpression * 100) / 100,
    };
    document.getElementById('totalBillets').textContent = totalBillets;
    document.getElementById('totalPayer').textContent = fmt(totaux.totalCommission + totaux.totalImpression) + ' F';
    validerQuantitesLive();
    if (etape === 1) syncLimiteFormats();
    majBouton();
}

function templateValide(afficher) {
    if (!DEMANDE) return true; // le template est libre en auto-génération
    let msg = '';
    const err = document.getElementById('errTemplate');
    if (!verifierImages(false)) {
        msg = derniereErreurImages || 'Vérifiez les images importées.';
    }
    if (!msg && formatsSelectionnes().includes('custom')) {
        const l = parseFloat(document.getElementById('largeur').value), h = parseFloat(document.getElementById('hauteur').value);
        if (!(l >= 30 && l <= 200 && h >= 30 && h <= 200)) msg = 'Largeur et hauteur : entre 30 et 200 mm.';
    }
    if (afficher) { err.textContent = msg; err.classList.toggle('d-none', !msg); }
    return !msg;
}

function majBouton() {
    const btn = document.getElementById('btnPrincipal');
    const nom = ETAPES[etape];
    btn.type = 'button';
    if (nom === 'evenement') { btn.disabled = !evenementCourant; btn.textContent = 'Suivant'; return; }
    if (nom === 'quantites') { btn.disabled = !quantitesValides; btn.textContent = 'Suivant'; return; }
    if (nom === 'template') { btn.disabled = !templateValide(false); btn.textContent = 'Suivant'; return; }
    btn.disabled = false;
    btn.type = 'submit';
    btn.innerHTML = totaux.totalCommission <= 0
        ? (DEMANDE ? '<i class="bi bi-send me-1"></i> Envoyer la demande' : '<i class="bi bi-magic me-1"></i> Générer mes tickets')
        : '<i class="bi bi-shield-lock me-1"></i> Payer avec Mobile Money';
}

function actionPrincipale() {
    const nom = ETAPES[etape];
    if (nom === 'template' && !templateValide(true)) return;
    allerA(ETAPES[etape + 1]);
}

function retourEtape() {
    allerA(ETAPES[Math.max(0, etape - 1)]);
}

function remplirRecap() {
    let html = '';
    const etatRecap = { deja: (evenementCourant && evenementCourant.deja_generes) || 0 };
    document.querySelectorAll('#tarifsListe .tarif-row').forEach(row => {
        const input = row.querySelector('input');
        const qte = parseInt(input.value) || 0;
        if (qte <= 0) return;
        const prix = parseFloat(input.dataset.prix);
        const calcul = commissionDuLot(qte, prix, etatRecap);
        html += '<div class="recap-ligne"><span><strong>' + qte + '</strong> &times; ' + escapeHtml(row.querySelector('.tarif-nom').textContent) +
            ' <small class="text-muted">(' + fmt(prix) + ' F/u · ' + calcul.taux + ' %)</small></span>' +
            '<span class="fw-semibold">' + fmt(calcul.montant) + ' F</span></div>';
    });
    document.getElementById('recapEvenement').textContent = evenementCourant.titre;
    document.getElementById('recapLignes').innerHTML = html;
    const detail = document.getElementById('recapImpressionDetail');
    if (totaux.totalImpression > 0) {
        const cle = formatsSelectionnes()[0] || 's1';
        const f = FORMATS[cle] || FORMATS.s1;
        const parFeuille = Math.max(1, (f.colonnes || 1) * (f.lignes || 1));
        const lignes = cle === 'br'
            ? totaux.totalBillets + ' bracelet(s) Tyvek × ' + PRIX_BRACELET + ' F'
            : Math.ceil(totaux.totalBillets / parFeuille) + ' planche(s) A4 × ' + PRIX_FEUILLE_A4 + ' F';
        detail.innerHTML = '<strong>Impression :</strong> ' + lignes + ' = ' + fmt(totaux.totalImpression) + ' F';
        detail.classList.remove('d-none');
    } else {
        detail.innerHTML = '';
        detail.classList.add('d-none');
    }
    document.getElementById('recapTotal').textContent = fmt(totaux.totalCommission + totaux.totalImpression) + ' F';
    document.getElementById('recapTotalLibelle').textContent = totaux.totalImpression > 0
        ? 'Commission + impression à payer'
        : 'Commission à payer';

    const email = document.querySelector('[name="email_reception"]');
    document.getElementById('recapEmail').textContent = email && email.value.trim() ? 'Envoi à : ' + email.value.trim() : '';
    const message = document.querySelector('[name="message"]');
    document.getElementById('recapMessage').textContent = message && message.value.trim() ? 'Message : ' + message.value.trim() : '';
    if (DEMANDE) {
        const meme = document.getElementById('memeImage') && document.getElementById('memeImage').checked;
        const noms = meme
            ? [document.getElementById('templateImage').files[0]?.name || '—']
            : formatsSelectionnes().map(v => document.getElementById('template_' + v)?.files[0]?.name || '—');
        document.getElementById('recapTemplate').textContent =
            'Template(s) : ' + noms.join(' · ') + ' · Types : ' + formatsSelectionnes().map(v => FORMATS[v]?.label || v).join(', ');
    }
}

function remplirQuantites() {
    const container = document.getElementById('quantitesContainer');
    container.innerHTML = '';
    document.querySelectorAll('#tarifsListe input').forEach(input => {
        const qte = parseInt(input.value) || 0;
        if (qte <= 0) return;
        container.insertAdjacentHTML('beforeend', '<input type="hidden" name="quantites[' + input.dataset.tarif + ']" value="' + qte + '">');
    });
}

document.getElementById('formAssistant').addEventListener('submit', function (e) {
    if (ETAPES[etape] !== 'recap') { e.preventDefault(); return; }
    remplirQuantites();
    const btn = document.getElementById('btnPrincipal');
    setTimeout(() => { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Envoi...'; }, 0);
});

if (DEMANDE) {
    document.querySelectorAll('.format-check').forEach(c => c.addEventListener('change', () => {
        syncLimiteFormats(c);
        syncTemplates();
        recalc();
        templateValide(false);
        majBouton();
    }));
    const meme = document.getElementById('memeImage');
    if (meme) meme.addEventListener('change', () => { syncLimiteFormats(); templateValide(false); majBouton(); });

    const chkImpression = document.getElementById('chkImpression');
    if (chkImpression) chkImpression.addEventListener('change', () => { recalc(); templateValide(false); majBouton(); if (etape === ETAPES.length - 1) remplirRecap(); });

    const montrerApercu = (fichier) => {
        const apercu = document.getElementById('recapApercu');
        const img = document.getElementById('recapApercuImg');
        if (fichier) {
            img.src = URL.createObjectURL(fichier);
            apercu.classList.remove('d-none');
        } else {
            img.removeAttribute('src');
            apercu.classList.add('d-none');
        }
    };
    document.querySelectorAll('.template-input, #templateImage').forEach(input => {
        input.addEventListener('change', () => {
            templateValide(true);
            majBouton();
            montrerApercu(input.files[0]);
        });
    });
    syncTemplates();
}

function fmt(n) { return new Intl.NumberFormat('fr-FR').format(Math.round(n * 100) / 100); }
function escapeHtml(s) { const d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

// Restauration après une erreur de validation côté serveur
@if(old('evenement_id'))
(function () {
    const evId = {{ (int) old('evenement_id') }};
    const carte = document.querySelector('.event-card[data-id="' + evId + '"]');
    if (!carte) return;
    selectionnerEvenement(evId, carte);
    @foreach((array) old('quantites', []) as $tid => $qte)
    { const inp = document.querySelector('input[data-tarif="{{ (int) $tid }}"]'); if (inp) inp.value = {{ (int) $qte }}; }
    @endforeach
    recalc();
})();
allerA(totaux.totalBillets > 0 ? (DEMANDE ? 'template' : 'quantites') : 'quantites');
@else
allerA('evenement');
@endif
</script>
@endsection
