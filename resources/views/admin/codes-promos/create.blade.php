@extends('layouts.app')

@section('title', 'Générer un code promo - PaxEvent')
@section('page-title', 'Générer un code promo')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Tableau de bord</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.codes-promos.index') }}">Codes promo</a></li>
    <li class="breadcrumb-item active" aria-current="page">Générer</li>
@endsection

@section('content')
<div class="page-content">
<style>
.cp-layout{display:flex;flex-wrap:wrap;gap:16px;align-items:flex-start;max-width:980px;margin:0 auto}
.cp-side{flex:1 1 190px;max-width:220px;background:#fff;border-radius:12px;padding:10px;border:1px solid var(--ligne);position:sticky;top:16px}
.cp-main{flex:1 1 460px;min-width:0;background:#fff;border-radius:12px;border:1px solid var(--ligne);padding:22px}
.cp-stepbtn{display:flex;align-items:center;gap:10px;width:100%;padding:8px 10px;border:0;background:none;border-radius:9px;text-align:left;font-size:.85rem;color:#5d5766;min-height:42px}
.cp-stepbtn:hover{background:var(--violet-pale)}
.cp-stepbtn.is-on{background:var(--violet-pale);color:var(--violet);font-weight:700}
.cp-dot{width:26px;height:26px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.76rem;font-weight:700;background:var(--fond);color:#5d5766;flex:none}
.cp-stepbtn.is-on .cp-dot{background:var(--violet);color:#fff}
.cp-stepbtn.is-done .cp-dot{background:var(--vert);color:#fff}
.cp-progress{height:5px;background:var(--fond);border-radius:99px;overflow:hidden;margin-bottom:10px}
.cp-bar{height:100%;width:25%;background:var(--violet);border-radius:99px;transition:width .25s}
.cp-kicker{font-size:.72rem;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:var(--gris-fonce);margin-bottom:4px}
.cp-titre{font-size:1.1rem;font-weight:800;margin-bottom:12px;color:var(--sombre)}
.cp-sub{font-size:.85rem;color:var(--gris);margin-bottom:14px}
.cp-card{cursor:pointer;border:1.5px solid var(--ligne);border-radius:12px;padding:.8rem .9rem;transition:all .18s;height:100%}
.cp-card:hover{border-color:#c4a6dd;transform:translateY(-1px)}
.cp-card.selected{border-color:var(--violet);background:rgba(84,38,128,.04)}
.cp-nav{display:flex;justify-content:space-between;gap:8px;margin-top:20px;padding-top:14px;border-top:1px solid var(--ligne);flex-wrap:wrap}
.cp-ligne{display:flex;justify-content:space-between;gap:1rem;padding:.55rem 0;border-bottom:1px dashed var(--ligne);font-size:.88rem}
.cp-alert{border-radius:10px;padding:.6rem .8rem;font-size:.8rem;margin-top:.6rem}
.cp-tarifs{display:flex;flex-direction:column;gap:.55rem}
.cp-tarif-card{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:1rem 1.1rem;border:1.5px solid var(--ligne);border-radius:12px;cursor:pointer;background:#fff;transition:border-color .18s,background .18s,transform .18s}
.cp-tarif-card:hover{border-color:#c4a6dd;transform:translateY(-1px)}
.cp-tarif-card.selected{border-color:var(--violet);background:rgba(84,38,128,.05)}
.cp-tarif-radio{position:absolute;opacity:0;pointer-events:none}
.cp-tarif-infos{display:flex;flex-direction:column;gap:.15rem;min-width:0}
.cp-tarif-prix{font-size:.8rem;color:var(--gris)}
.cp-tarif-check{width:26px;height:26px;border-radius:50%;border:1.5px solid var(--ligne);display:grid;place-items:center;color:transparent;flex-shrink:0;font-size:.85rem}
.cp-tarif-card.selected .cp-tarif-check{background:var(--violet);border-color:var(--violet);color:#fff}
.cp-form-row{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.75rem;margin-bottom:1rem}
.cp-options-row{margin-top:.4rem}
.cp-label{display:block;font-size:.75rem;font-weight:600;color:var(--gris-fonce);margin-bottom:.35rem}
.cp-input{width:100%;padding:.55rem .7rem;border:1.5px solid var(--ligne);border-radius:9px;font-size:.86rem;background:#fff;color:var(--sombre)}
.cp-input:focus{border-color:var(--violet);outline:none;box-shadow:0 0 0 3px rgba(84,38,128,.1)}
.cp-segment{display:flex;border:1.5px solid var(--ligne);border-radius:9px;overflow:hidden;height:calc(.55rem*2 + .86rem + 3px)}
.cp-segment label{flex:1;display:grid;place-items:center;cursor:pointer;font-size:.84rem;font-weight:600;color:var(--gris-fonce)}
.cp-segment input{position:absolute;opacity:0;pointer-events:none}
.cp-segment label:has(input:checked){background:var(--violet);color:#fff}
.cp-indice{font-size:.75rem;color:var(--gris);margin:.2rem 0 0}
@media (max-width:767.98px){.cp-side{position:static;display:flex;max-width:none;width:100%;overflow-x:auto;gap:4px}.cp-stepbtn{width:auto!important;white-space:nowrap}}
</style>

<div class="cp-layout">
    <nav class="cp-side" aria-label="Étapes">
        <div class="cp-progress"><div class="cp-bar" id="cpBar"></div></div>
        <button type="button" class="cp-stepbtn" data-aller="evenement"><span class="cp-dot" data-dot>1</span><span>Événement</span></button>
        <button type="button" class="cp-stepbtn" data-aller="tarif"><span class="cp-dot" data-dot>2</span><span>Tarif</span></button>
        <button type="button" class="cp-stepbtn" data-aller="reduction"><span class="cp-dot" data-dot>3</span><span>Réduction</span></button>
        <button type="button" class="cp-stepbtn" data-aller="recap"><span class="cp-dot" data-dot>4</span><span>Récapitulatif</span></button>
    </nav>

    <div class="cp-main">
        @if($evenements->isEmpty())
            <p class="text-muted text-center py-3 mb-0">Aucun événement à venir : créez d'abord un événement.</p>
        @else
        <form method="POST" id="cpForm" action="{{ route('admin.codes-promos.store') }}">
            @csrf
            <input type="hidden" name="evenement_id" id="cpEvenementId" value="{{ old('evenement_id', $selectedEvent) }}">
            <input type="hidden" name="tarif_id" id="cpTarifId" value="{{ old('tarif_id') }}">
            <input type="hidden" name="type_reduction" id="cpType" value="{{ old('type_reduction', 'pourcentage') }}">
            <input type="hidden" name="count" id="cpCount" value="{{ old('count', 1) }}">

            <section class="cp-step" data-etape="evenement">
                <div class="cp-kicker">Étape 1 sur 4</div>
                <h2 class="cp-titre">Choisissez l'événement</h2>
                <p class="cp-sub">Seuls les événements encore ouverts aux actions peuvent recevoir des codes promo.</p>
                <div class="row g-2">
                    @foreach($evenements as $event)
                    <div class="col-12 col-md-6">
                        <div class="cp-card event-card" data-id="{{ $event->id }}">
                            <div class="d-flex align-items-center gap-2">
                                <div class="cp-check event-check"><i class="bi bi-check-lg"></i></div>
                                <div class="min-width-0">
                                    <div class="fw-semibold">{{ $event->titre }}</div>
                                    <small class="text-muted">{{ $event->date_event?->isoFormat('D MMM YYYY') }}</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
                <div id="cpErrEvent" class="cp-alert alert alert-danger d-none"></div>
            </section>

            <section class="cp-step d-none" data-etape="tarif">
                <div class="cp-kicker">Étape 2 sur 4</div>
                <h2 class="cp-titre">Choisissez le tarif concerné</h2>
                <p class="cp-sub">Le code ne s'appliquera qu'à ce tarif : <strong id="cpEventNom"></strong>.</p>
                <div id="cpTarifs" class="cp-tarifs"></div>
                <div id="cpErrTarif" class="cp-alert alert alert-danger d-none"></div>
            </section>

            <section class="cp-step d-none" data-etape="reduction">
                <div class="cp-kicker">Étape 3 sur 4</div>
                <h2 class="cp-titre">Définissez la réduction</h2>

                <div class="cp-form-row">
                    <div>
                        <span class="cp-label">Type</span>
                        <div class="cp-segment">
                            <label><input type="radio" name="type_choix" value="pourcentage" class="cp-type-radio" @checked(old('type_reduction', 'pourcentage') === 'pourcentage')><span>%</span></label>
                            <label><input type="radio" name="type_choix" value="fixe" class="cp-type-radio" @checked(old('type_reduction') === 'fixe')><span>FCFA</span></label>
                        </div>
                    </div>
                    <div>
                        <label class="cp-label" for="cpValeur" id="cpValeurLabel">Valeur</label>
                        <input type="number" class="cp-input" id="cpValeur" name="valeur_reduction" value="{{ old('valeur_reduction') }}" min="1" step="0.01" required placeholder="10">
                    </div>
                    <div>
                        <label class="cp-label" for="cpNombre">Nb de codes</label>
                        <input type="number" class="cp-input" id="cpNombre" name="count_input" value="{{ old('count', 1) }}" min="1" max="100">
                    </div>
                </div>

                <div class="cp-form-row cp-options-row">
                    <div>
                        <label class="cp-label" for="cpPrefixe">Préfixe <span style="font-weight:400;color:var(--gris);font-size:.7rem;">facultatif</span></label>
                        <input type="text" id="cpPrefixe" name="prefixe" class="cp-input" value="{{ old('prefixe') }}" placeholder="PROMO" maxlength="10">
                    </div>
                    <div>
                        <label class="cp-label" for="cpMax">Utilisations max</label>
                        <input type="number" id="cpMax" name="max_utilisations" class="cp-input" value="{{ old('max_utilisations') }}" placeholder="Illimité" min="1">
                    </div>
                    <div>
                        <label class="cp-label" for="cpExpire">Expiration</label>
                        <input type="datetime-local" id="cpExpire" name="date_expiration" class="cp-input" value="{{ old('date_expiration') }}">
                    </div>
                </div>

                <p class="cp-indice" id="cpValeurAide"></p>
                <div id="cpErrReduction" class="cp-alert alert alert-danger d-none"></div>
            </section>

            <section class="cp-step d-none" data-etape="recap">
                <div class="cp-kicker">Étape 4 sur 4</div>
                <h2 class="cp-titre">Vérifiez avant de générer</h2>
                <div id="cpRecap"></div>
            </section>

            <div class="cp-nav">
                <button type="button" class="btn btn-sm btn-secondary-custom" id="cpPrec">Précédent</button>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.codes-promos.index') }}" class="btn btn-sm btn-secondary-custom">Annuler</a>
                    <button type="button" class="btn btn-sm text-white" id="cpSuivant" style="background:var(--violet);border-radius:8px;">Suivant</button>
                    <button type="submit" class="btn btn-sm text-white d-none" id="cpGenerer" style="background:var(--violet);border-radius:8px;">
                        <i class="bi bi-magic me-1"></i> Générer
                    </button>
                </div>
            </div>
        </form>
        @endif
    </div>
</div>
</div>
@endsection

@section('scripts')
<script>
const TARIFS = @json($tarifsData);
const fmtCFA = (n) => new Intl.NumberFormat('fr-FR').format(Math.round(n));
const ETAPES = ['evenement', 'tarif', 'reduction', 'recap'];
let etape = 0;
let evenement = null;
let tarif = null;

function etapeValide(nom, afficher = true) {
    let msg = '';
    if (nom === 'evenement' && !evenement) msg = 'Choisissez un événement.';
    if (nom === 'tarif' && !tarif) msg = 'Choisissez un tarif.';
    if (nom === 'reduction') {
        const type = document.getElementById('cpType').value;
        const valeur = parseFloat(document.getElementById('cpValeur').value);
        const nombre = parseInt(document.getElementById('cpNombre').value, 10);
        if (type === 'pourcentage' && (!(valeur > 0) || valeur > 100)) msg = 'Le pourcentage doit être compris entre 1 et 100.';
        if (type === 'fixe' && (!(valeur > 0) || valeur > (tarif?.prix || 0))) msg = 'Le montant doit être supérieur à 0 et ne pas dépasser le prix du tarif ('+(tarif?.prix || 0)+' F).';
        if (!(nombre >= 1 && nombre <= 100)) msg = 'Le nombre de codes doit être compris entre 1 et 100.';
        const exp = document.querySelector('[name="date_expiration"]').value;
        if (exp && new Date(exp) <= new Date()) msg = 'La date d\'expiration doit être dans le futur.';
    }
    if (afficher) {
        const boite = document.getElementById('cpErr' + nom.charAt(0).toUpperCase() + nom.slice(1));
        if (boite) { boite.textContent = msg; boite.classList.toggle('d-none', !msg); }
    }
    return !msg;
}

function allerA(nom) {
    const idx = ETAPES.indexOf(nom);
    if (idx < 0) return;
    for (let i = etape; i < idx; i++) {
        if (!etapeValide(ETAPES[i], i === idx - 1)) return;
    }
    etape = idx;
    document.querySelectorAll('.cp-step').forEach(s => s.classList.toggle('d-none', s.dataset.etape !== nom));
    document.querySelectorAll('.cp-stepbtn').forEach((b, i) => {
        b.classList.toggle('is-on', i === idx);
        b.classList.toggle('is-done', i < idx);
        b.querySelector('[data-dot]').innerHTML = i < idx ? '<i class="bi bi-check-lg"></i>' : String(i + 1);
    });
    document.getElementById('cpBar').style.width = ((idx + 1) * 25) + '%';
    document.getElementById('cpPrec').style.visibility = idx === 0 ? 'hidden' : 'visible';
    document.getElementById('cpSuivant').classList.toggle('d-none', idx === ETAPES.length - 1);
    document.getElementById('cpGenerer').classList.toggle('d-none', idx !== ETAPES.length - 1);
    if (nom === 'recap') remplirRecap();
}

function remplirRecap() {
    const type = document.getElementById('cpType').value;
    const valeur = parseFloat(document.getElementById('cpValeur').value);
    const lignes = [
        ['Événement', evenement?.titre || '—'],
        ['Tarif', tarif?.label || '—'],
        ['Réduction', type === 'pourcentage' ? valeur + ' %' : valeur + ' FCFA'],
        ['Nombre de codes', document.getElementById('cpCount').value],
        ['Préfixe', document.querySelector('[name="prefixe"]').value || 'Aucun'],
        ['Utilisations max', document.querySelector('[name="max_utilisations"]').value || 'Illimitées'],
        ['Expiration', document.querySelector('[name="date_expiration"]').value || 'Aucune'],
    ];
    document.getElementById('cpRecap').innerHTML = lignes.map(([k, v]) =>
        '<div class="cp-ligne"><span class="text-muted">'+k+'</span><strong>'+v+'</strong></div>').join('');
}

function syncType() {
    const type = document.querySelector('.cp-type-radio:checked')?.value || 'pourcentage';
    document.getElementById('cpType').value = type;
    document.getElementById('cpValeurLabel').textContent = type === 'pourcentage' ? 'Valeur (%)' : 'Valeur (FCFA)';
    document.getElementById('cpValeurAide').textContent = type === 'pourcentage'
        ? '1 à 100 % du prix du billet.'
        : '1 F à '+(tarif?.prix || 0)+' F (prix du tarif). · '+(document.getElementById('cpNombre').value || 1)+' code(s).';
    if (type === 'fixe') document.getElementById('cpValeur').max = tarif?.prix || 0;
    else document.getElementById('cpValeur').max = 100;
    etapeValide('reduction', false);
}

function syncNombre() {
    document.getElementById('cpCount').value = document.getElementById('cpNombre').value;
}

document.addEventListener('DOMContentLoaded', () => {
    const premier = document.querySelector('.event-card[data-id="{{ old('evenement_id', $selectedEvent) }}"]');
    if (premier) premier.click();

    document.querySelectorAll('.event-card').forEach(c => c.addEventListener('click', () => {
        document.querySelectorAll('.event-card').forEach(x => x.classList.remove('selected'));
        c.classList.add('selected');
        evenement = { id: c.dataset.id, titre: c.querySelector('.fw-semibold').textContent };
        document.getElementById('cpEvenementId').value = evenement.id;
        document.getElementById('cpEventNom').textContent = evenement.titre;

        const conteneur = document.getElementById('cpTarifs');
        conteneur.innerHTML = '';
        (TARIFS[evenement.id] || []).forEach(t => {
            const div = document.createElement('div');
            div.className = 'tarif-row';
            div.innerHTML = '<label class="cp-tarif-card">' +
                '<input type="radio" name="tarif_choix" value="'+t.id+'" class="cp-tarif-radio">' +
                '<span class="cp-tarif-infos"><strong>'+t.label+'</strong>' +
                '<span class="cp-tarif-prix">'+fmtCFA(t.prix)+' F / billet</span></span>' +
                '<span class="cp-tarif-check"><i class="bi bi-check-lg"></i></span>' +
                '</label>';
            conteneur.appendChild(div);
        });
        document.querySelectorAll('.cp-tarif-radio').forEach(r => r.addEventListener('change', () => {
            document.querySelectorAll('.cp-tarif-card').forEach(x => x.classList.remove('selected'));
            r.closest('.cp-tarif-card').classList.add('selected');
            tarif = (TARIFS[evenement.id] || []).find(t => String(t.id) === r.value);
            document.getElementById('cpTarifId').value = r.value;
            syncType();
        }));
        etapeValide('evenement', false);
    }));

    document.querySelectorAll('.cp-stepbtn').forEach(b => b.addEventListener('click', () => allerA(b.dataset.aller)));
    document.getElementById('cpPrec').addEventListener('click', () => allerA(ETAPES[Math.max(0, etape - 1)]));
    document.getElementById('cpSuivant').addEventListener('click', () => {
        if (etapeValide(ETAPES[etape], true)) allerA(ETAPES[etape + 1]);
    });
    document.querySelectorAll('.cp-type-radio').forEach(r => r.addEventListener('change', syncType));
    document.getElementById('cpValeur').addEventListener('input', () => etapeValide('reduction', false));
    document.getElementById('cpNombre').addEventListener('input', syncNombre);
    document.querySelector('[name="date_expiration"]').addEventListener('change', () => etapeValide('reduction', false));

    document.getElementById('cpForm').addEventListener('submit', (e) => {
        if (etape !== ETAPES.length - 1) { e.preventDefault(); return; }
        syncNombre();
    });

    syncType();
    allerA('evenement');
});
</script>
@endsection
