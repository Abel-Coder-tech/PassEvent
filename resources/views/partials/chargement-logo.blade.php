{{-- Chargement au logo : au clic vers une autre page du site public, le logo
     entouré d'un anneau s'affiche en plein écran jusqu'au verdict :
     - la nouvelle page reprend le même voile dès ses premiers octets (placé tout
       en haut du <body>) et ne le retire qu'une fois prête : l'anneau ne
       s'arrête jamais entre les deux pages ;
     - connexion lente : le message change, puis « Réessayer » et « Annuler » ;
     - connexion coupée : la page s'ouvre dès le retour du réseau.
     Un lien peut s'en passer avec data-sans-chargement. --}}
<style>
.pax-chargement {
    position: fixed;
    inset: 0;
    z-index: 2000;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: .9rem;
    background: #fff;
    color: #6b6474;
    font-size: .92rem;
    font-family: system-ui, -apple-system, 'Segoe UI', sans-serif;
    /* Visible même quand le reste de la page est encore masqué (anti-flash) */
    visibility: visible !important;
}
.pax-chargement[hidden], .pax-chargement [hidden] { display: none !important; }
.pax-chargement-texte { max-width: 20rem; padding: 0 1rem; text-align: center; }
.pax-chargement-actions { display: flex; gap: .6rem; }
.pax-chargement button { border: 1.5px solid #542680; border-radius: 10px; background: #fff; color: #542680; font-weight: 700; padding: .5rem 1.2rem; cursor: pointer; }
.pax-chargement button.pax-plein { background: #542680; color: #fff; }
.pax-chargement-rond { position: relative; width: 92px; height: 92px; display: grid; place-items: center; background: #fff; border-radius: 50%; }
.pax-chargement-rond img { width: 74px; height: 74px; object-fit: contain; }
.pax-chargement-rond::before {
    content: '';
    position: absolute;
    inset: 0;
    border: 4px solid rgba(84, 38, 128, .15);
    border-top-color: #542680;
    border-radius: 50%;
    animation: pax-chargement-tour .8s linear infinite;
}
@keyframes pax-chargement-tour { to { transform: rotate(360deg); } }
@media (prefers-reduced-motion: reduce) { .pax-chargement-rond::before { animation-duration: 3s; } }
</style>
<div class="pax-chargement" id="paxChargement" role="status" aria-live="polite" hidden>
    <div class="pax-chargement-rond">
        <img src="{{ asset_v('images/paxevent_icone1.png') }}" alt="">
    </div>
    <span class="pax-chargement-texte" id="paxChargementTexte">{{ __('Chargement…') }}</span>
    <div class="pax-chargement-actions">
        <button type="button" class="pax-plein" id="paxChargementReessayer" hidden>{{ __('Réessayer') }}</button>
        <button type="button" id="paxChargementAnnuler" hidden>{{ __('Annuler') }}</button>
    </div>
</div>
<script>
(function () {
    const CLE = 'paxChargement';
    const voile = document.getElementById('paxChargement');
    const texte = document.getElementById('paxChargementTexte');
    const annuler = document.getElementById('paxChargementAnnuler');
    const reessayer = document.getElementById('paxChargementReessayer');
    const messages = {
        normal: @js(__('Chargement…')),
        lent: @js(__('La connexion est lente, encore un instant…')),
        tres_lent: @js(__('La page met du temps à répondre. Vous pouvez réessayer.')),
        coupe: @js(__("Pas de connexion. La page s'ouvrira dès qu'elle revient.")),
    };
    let minuteries = [];
    let cible = null;     // adresse demandée
    let enAttente = null; // adresse à ouvrir au retour de la connexion

    function memoriser(v) { try { v ? sessionStorage.setItem(CLE, '1') : sessionStorage.removeItem(CLE); } catch (e) {} }
    function arreterMinuteries() { minuteries.forEach(clearTimeout); minuteries = []; }
    function dire(cle) {
        texte.textContent = messages[cle];
        annuler.hidden = cle === 'normal';
        reessayer.hidden = cle !== 'tres_lent' || !cible;
    }
    function masquer() { arreterMinuteries(); enAttente = null; cible = null; memoriser(false); voile.hidden = true; }
    function afficher(adresse) {
        cible = adresse || null;
        dire('normal');
        voile.hidden = false;
        arreterMinuteries();
        minuteries.push(setTimeout(() => dire('lent'), 8000));
        minuteries.push(setTimeout(() => dire('tres_lent'), 20000));
    }

    // Arrivée sur la page : on reprend le voile de la page précédente sans coupure,
    // et on ne le retire que lorsque la page est prête.
    let arrivee = false;
    try { arrivee = sessionStorage.getItem(CLE) === '1'; } catch (e) {}
    if (arrivee) {
        afficher(location.href);
        const pret = function () { masquer(); };
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', pret);
        } else {
            pret();
        }
    }

    annuler.addEventListener('click', function () { window.stop(); masquer(); });
    reessayer.addEventListener('click', function () {
        const adresse = cible;
        afficher(adresse);
        memoriser(true);
        location.href = adresse;
    });
    window.addEventListener('online', function () {
        if (!enAttente) return;
        const adresse = enAttente;
        enAttente = null;
        afficher(adresse);
        memoriser(true);
        location.href = adresse;
    });

    // Fichiers téléchargés, liens externes… : la page ne change pas, pas de voile
    const SANS_PAGE = /\/(telecharger|telecharger-tous|qr-pdf|planches?|export)(\/|$)|\.(pdf|png|jpe?g|webp|zip|xlsx?|csv|ics)$/i;

    function lancer(e, url) {
        afficher(url.href);
        if (!navigator.onLine) {
            // Sans connexion, le navigateur remplacerait la page par son écran d'erreur
            e.preventDefault();
            arreterMinuteries();
            enAttente = url.href;
            dire('coupe');
            return;
        }
        memoriser(true);
    }

    // Écoute en fin de propagation : un clic déjà géré par un script n'est pas touché
    window.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        const lien = e.target.closest('a[href]');
        if (!lien || lien.closest('[data-sans-chargement]') || lien.hasAttribute('download')) return;
        if (lien.target && lien.target !== '_self') return;
        if (lien.getAttribute('href').startsWith('#') || lien.getAttribute('role') === 'button' || lien.dataset.bsToggle) return;
        const url = new URL(lien.href, location.href);
        if (url.origin !== location.origin || !/^https?:$/.test(url.protocol)) return;
        if (SANS_PAGE.test(url.pathname)) return;
        // Simple ancre sur la même page
        if (url.pathname === location.pathname && url.search === location.search) return;
        lancer(e, url);
    });

    // Recherches et filtres (formulaires GET) : les envois POST gardent
    // le petit chargement dans leur bouton
    window.addEventListener('submit', function (e) {
        const form = e.target;
        if (e.defaultPrevented || form.closest('[data-sans-chargement]')) return;
        if ((form.getAttribute('method') || 'get').toLowerCase() !== 'get') return;
        if (form.target && form.target !== '_self') return;
        const url = new URL(form.action || location.href, location.href);
        if (url.origin !== location.origin) return;
        url.search = new URLSearchParams(new FormData(form)).toString();
        lancer(e, url);
    });

    // Retour arrière : la page revient telle qu'elle était, voile compris
    window.addEventListener('pageshow', function (e) { if (e.persisted || !arrivee) masquer(); });
})();
</script>
