{{--
    Visite guidée de la première connexion (organisateur, tableau de bord).
    Fermée (×, Échap) ou terminée : enregistrée côté serveur, elle ne revient plus.
    Chaque étape vise un élément existant ; s'il est absent ou masqué, l'étape est sautée.
--}}
@php
    $lienMenu = fn ($route) => '.sidebar a[href="'.route($route).'"]';
    $etapesTuto = [
        ['cible' => $lienMenu('dashboard'), 'titre' => 'Tableau de bord', 'texte' => "Ventes, revenus et solde : l'essentiel en un coup d'œil."],
        ['cible' => '.top-bar-right a[href="'.route('admin.evenements.create').'"]', 'titre' => 'Créer un événement', 'texte' => 'Quelques étapes, puis vous publiez.'],
        ['cible' => $lienMenu('admin.evenements.index'), 'titre' => 'Événements', 'texte' => 'Retrouvez, modifiez et partagez vos événements.'],
        ['cible' => $lienMenu('admin.lots-physiques.index'), 'titre' => 'Vente physique', 'texte' => 'Des tickets papier à vendre au guichet.'],
        ['cible' => $lienMenu('ventes-manuelles.create'), 'titre' => 'Vente manuelle', 'texte' => 'Enregistrez une vente faite en direct.'],
        ['cible' => $lienMenu('scan.index'), 'titre' => 'Scan QR code', 'texte' => "Contrôlez les tickets à l'entrée."],
        ['cible' => $lienMenu('admin.agents-vente.index'), 'titre' => 'Votre équipe', 'texte' => 'Des agents pour vendre et scanner à votre place.'],
        ['cible' => $lienMenu('admin.codes-promos.index'), 'titre' => 'Codes promo', 'texte' => 'Offrez des réductions sur vos tarifs.'],
        ['cible' => $lienMenu('admin.retraits.index'), 'titre' => 'Retraits', 'texte' => 'Retirez vos recettes Mobile Money.'],
        ['cible' => '.profil-btn', 'titre' => 'Votre compte', 'texte' => 'Profil, paiement et paramètres.'],
    ];
@endphp

<style>
.tuto-voile { position: fixed; inset: 0; z-index: 2990; }
.tuto-spot {
    position: fixed; z-index: 2991; pointer-events: none; border-radius: 12px;
    box-shadow: 0 0 0 3px var(--accent), 0 0 0 9999px rgba(20, 12, 30, .55);
    transition: top .25s, left .25s, width .25s, height .25s;
}
.tuto-bulle {
    position: fixed; z-index: 2992; width: min(300px, calc(100vw - 24px));
    background: #fff; border-radius: 16px; padding: 1.1rem 1.2rem 1rem;
    box-shadow: 0 18px 50px rgba(0, 0, 0, .25); transition: top .25s, left .25s;
}
.tuto-bulle h6 { font-size: 1.02rem; font-weight: 800; color: var(--sombre); margin: 0 1.5rem .4rem 0; }
.tuto-bulle p { font-size: .86rem; color: var(--gris-fonce); margin: 0 0 .9rem; }
.tuto-fermer { position: absolute; top: .7rem; right: .8rem; border: 0; background: none; font-size: 1.1rem; color: var(--gris); line-height: 1; }
.tuto-progres { height: 5px; background: var(--fond); border-radius: 99px; overflow: hidden; margin-bottom: .9rem; }
.tuto-progres i { display: block; height: 100%; background: var(--violet); border-radius: 99px; transition: width .25s; }
.tuto-pied { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: .6rem .5rem; }
.tuto-compte { font-size: .74rem; color: var(--gris); }
.tuto-boutons { display: flex; gap: .4rem; margin-left: auto; }
.tuto-btn { border: 0; border-radius: 10px; padding: .45rem .9rem; font-size: .84rem; font-weight: 700; transition: background .18s, color .18s, transform .18s, box-shadow .18s; }
.tuto-btn.retour:not(:disabled):hover { background: var(--violet-pale); color: var(--violet); }
.tuto-btn.suivant:hover { background: var(--violet-clair); transform: translateY(-1px); box-shadow: 0 6px 16px rgba(123, 63, 160, .35); }
.tuto-btn:active { transform: translateY(0); box-shadow: none; }
.tuto-btn.retour { background: var(--fond); color: var(--sombre); }
.tuto-btn.retour:disabled { opacity: .45; }
.tuto-btn.suivant { background: var(--violet); color: #fff; }
.tuto-btn:focus { outline: none; box-shadow: none; }
.tuto-btn:focus-visible { outline: 2px solid var(--violet); outline-offset: 2px; }
</style>

<div id="tuto" hidden>
    <div class="tuto-voile"></div>
    <div class="tuto-spot" id="tutoSpot"></div>
    <div class="tuto-bulle" id="tutoBulle" role="dialog" aria-modal="true" aria-labelledby="tutoTitre">
        <button type="button" class="tuto-fermer" id="tutoFermer" aria-label="Fermer la visite">&times;</button>
        <h6 id="tutoTitre"></h6>
        <p id="tutoTexte"></p>
        <div class="tuto-progres"><i id="tutoBarre"></i></div>
        <div class="tuto-pied">
            <span class="tuto-compte" id="tutoCompte"></span>
            <div class="tuto-boutons">
                <button type="button" class="tuto-btn retour" id="tutoRetour">Retour</button>
                <button type="button" class="tuto-btn suivant" id="tutoSuivant">Suivant</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const ETAPES = @json($etapesTuto);
    const URL_FIN = @json(route('tutoriel.termine'));
    const racine = document.getElementById('tuto');
    const spot = document.getElementById('tutoSpot');
    const bulle = document.getElementById('tutoBulle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const mobile = () => window.matchMedia('(max-width: 991.98px)').matches;
    let etapes = [], idx = 0, cible = null;

    const visible = (el) => el && el.getClientRects().length > 0 && getComputedStyle(el).visibility !== 'hidden';

    // Sur mobile, le menu latéral est replié : on l'ouvre pour les étapes du menu
    function menu(ouvrir) {
        if (!mobile() || !sidebar) return;
        sidebar.classList.toggle('active', ouvrir);
        overlay && overlay.classList.toggle('active', ouvrir);
    }

    function placer() {
        if (!cible) return;
        const r = cible.getBoundingClientRect(), m = 6;
        Object.assign(spot.style, { top: (r.top - m) + 'px', left: (r.left - m) + 'px', width: (r.width + 2 * m) + 'px', height: (r.height + 2 * m) + 'px' });

        const bw = bulle.offsetWidth, bh = bulle.offsetHeight, W = innerWidth, H = innerHeight, e = 14;
        let top, left;
        if (r.right + e + bw < W - 8) { left = r.right + e; top = r.top + r.height / 2 - bh / 2; }      // à droite
        else if (r.bottom + e + bh < H - 8) { top = r.bottom + e; left = r.left + r.width / 2 - bw / 2; } // dessous
        else { top = r.top - e - bh; left = r.left + r.width / 2 - bw / 2; }                             // dessus
        bulle.style.left = Math.max(8, Math.min(left, W - bw - 8)) + 'px';
        bulle.style.top = Math.max(8, Math.min(top, H - bh - 8)) + 'px';
    }

    function afficher(i) {
        idx = i;
        const etape = etapes[i];
        menu(!!etape.menu);
        cible = document.querySelector(etape.cible);
        cible.scrollIntoView({ block: 'nearest' });
        document.getElementById('tutoTitre').textContent = etape.titre;
        document.getElementById('tutoTexte').textContent = etape.texte;
        document.getElementById('tutoCompte').textContent = (i + 1) + ' / ' + etapes.length;
        document.getElementById('tutoBarre').style.width = Math.round((i + 1) / etapes.length * 100) + '%';
        document.getElementById('tutoRetour').disabled = i === 0;
        document.getElementById('tutoSuivant').textContent = i === etapes.length - 1 ? 'Terminer' : 'Suivant';
        // Laisse le menu mobile finir de s'ouvrir avant de mesurer
        setTimeout(placer, mobile() ? 260 : 0);
    }

    function terminer() {
        racine.hidden = true;
        menu(false);
        document.body.style.overflow = '';
        removeEventListener('resize', placer);
        removeEventListener('keydown', clavier);
        const options = {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
            keepalive: true,
        };
        // On s'assure que la visite est bien marquée comme vue côté serveur :
        // un échec réseau ne doit pas la faire réapparaître à la prochaine connexion.
        fetch(URL_FIN, options).catch(() => {
            setTimeout(() => fetch(URL_FIN, options).catch(() => {}), 800);
        });
    }

    function clavier(e) {
        if (e.key === 'Escape') terminer();
        else if (e.key === 'ArrowRight') suivant();
        else if (e.key === 'ArrowLeft' && idx > 0) afficher(idx - 1);
    }

    function suivant() {
        idx === etapes.length - 1 ? terminer() : afficher(idx + 1);
    }

    function demarrer() {
        // Ouvre le menu mobile le temps de voir quelles cibles existent
        menu(true);
        etapes = ETAPES.map(e => ({ ...e, menu: e.cible.startsWith('.sidebar') }))
            .filter(e => visible(document.querySelector(e.cible)));
        menu(false);
        if (!etapes.length) return;

        racine.hidden = false;
        document.body.style.overflow = 'hidden';
        document.getElementById('tutoFermer').onclick = terminer;
        document.getElementById('tutoRetour').onclick = () => idx > 0 && afficher(idx - 1);
        document.getElementById('tutoSuivant').onclick = suivant;
        addEventListener('resize', placer);
        addEventListener('keydown', clavier);
        afficher(0);
    }

    // Après les éventuels messages et modales de chargement de la page
    addEventListener('load', () => setTimeout(demarrer, 400));
})();
</script>
