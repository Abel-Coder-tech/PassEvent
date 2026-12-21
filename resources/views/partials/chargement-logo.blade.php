{{-- Chargement au logo : dès le clic vers le détail d'un événement, le logo
     entouré d'un anneau s'affiche en plein écran, sur fond uni, jusqu'à l'arrivée
     de la page suivante (jamais d'écran blanc vide).
     Il reste affiché tant que la page n'est pas là : connexion lente ou coupée,
     le message change et un bouton permet d'annuler. --}}
<div class="pax-chargement" id="paxChargement" role="status" hidden>
    <div class="pax-chargement-rond">
        <img src="{{ asset_v('images/paxevent_icone1.png') }}" alt="">
    </div>
    <span class="pax-chargement-texte" id="paxChargementTexte">{{ __('Chargement…') }}</span>
    <button type="button" id="paxChargementAnnuler" hidden>{{ __('Annuler') }}</button>
</div>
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
}
.pax-chargement[hidden], .pax-chargement button[hidden] { display: none; }
.pax-chargement-texte { max-width: 20rem; padding: 0 1rem; text-align: center; }
.pax-chargement button { border: 1.5px solid #542680; border-radius: 10px; background: #fff; color: #542680; font-weight: 700; padding: .5rem 1.2rem; }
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
<script>
(function () {
    const voile = document.getElementById('paxChargement');
    const base = @js(rtrim(route('evenements.public', [], false), '/').'/');
    const texte = document.getElementById('paxChargementTexte');
    const annuler = document.getElementById('paxChargementAnnuler');
    const messages = {
        normal: @js(__('Chargement…')),
        lent: @js(__('La connexion est lente, encore un instant…')),
        coupe: @js(__("Pas de connexion. La page s'ouvrira dès qu'elle revient.")),
    };
    let minuterie;
    let enAttente = null; // adresse à ouvrir au retour de la connexion

    function dire(cle) { texte.textContent = messages[cle]; annuler.hidden = cle === 'normal'; }
    function masquer() { clearTimeout(minuterie); enAttente = null; voile.hidden = true; }
    function afficher() {
        dire('normal');
        voile.hidden = false;
        clearTimeout(minuterie);
        minuterie = setTimeout(() => dire('lent'), 8000);
    }

    annuler.addEventListener('click', function () { window.stop(); masquer(); });
    window.addEventListener('online', function () {
        if (!enAttente) return;
        const adresse = enAttente;
        enAttente = null;
        afficher();
        location.href = adresse;
    });

    document.addEventListener('click', function (e) {
        // Nouvel onglet, clic annulé (glissement d'un carrousel…) : la page ne change pas
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        const lien = e.target.closest('a[href]');
        if (!lien || (lien.target && lien.target !== '_self') || lien.hasAttribute('download')) return;
        const url = new URL(lien.href, location.href);
        const versDetail = url.origin === location.origin && url.pathname.startsWith(base)
            && /^[^/]+\/?$/.test(url.pathname.slice(base.length));
        if (!versDetail || (url.hash && url.pathname === location.pathname)) return;
        afficher();
        if (!navigator.onLine) {
            // Sans connexion, le navigateur remplacerait la page par son écran d'erreur
            e.preventDefault();
            clearTimeout(minuterie);
            enAttente = url.href;
            dire('coupe');
        }
    });

    // Retour arrière : la page revient telle qu'elle était, voile compris
    window.addEventListener('pageshow', masquer);
})();
</script>
