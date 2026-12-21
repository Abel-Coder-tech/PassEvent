{{-- Feedback visuel global : au clic sur un bouton d'action, on affiche un
     petit spinner dans le bouton et on le désactive pour éviter les doubles
     envois. Les formulaires qui gèrent déjà leur propre état portent
     data-loading="manual" et sont ignorés. --}}
<script>
(function () {
    function libelle(form, bouton) {
        if (bouton.dataset.loadingText) return bouton.dataset.loadingText;
        const contexte = ((form.getAttribute('action') || '') + ' ' + (bouton.textContent || '')).toLowerCase();
        if (contexte.indexOf('login') !== -1 || contexte.indexOf('connexion') !== -1) return 'Connexion…';
        if (contexte.indexOf('payer') !== -1 || contexte.indexOf('achat') !== -1) return 'Traitement…';
        return 'Envoi en cours…';
    }

    function restaurer(bouton) {
        if (!bouton || !bouton.isConnected || bouton.dataset.loadingStarted !== '1') return;
        bouton.disabled = false;
        if (bouton.dataset.loadingKind === 'input') {
            bouton.value = bouton.dataset.loadingOriginal || '';
        } else if (bouton.dataset.loadingOriginal !== undefined) {
            bouton.innerHTML = bouton.dataset.loadingOriginal;
        }
        bouton.dataset.loadingStarted = '';
    }

    function demarrer(e) {
        const form = e.target;
        if (form.dataset && (form.dataset.loading === 'manual' || form.dataset.loadingStarted === '1')) return;

        const bouton = form.querySelector('button[type="submit"], input[type="submit"]');
        if (!bouton || bouton.disabled || (bouton.dataset && bouton.dataset.loading === 'manual')) return;
        if (bouton.querySelector && bouton.querySelector('.spinner-border, .spinner-grow')) return;

        const estInput = bouton.tagName === 'INPUT';
        bouton.dataset.loadingKind = estInput ? 'input' : 'button';
        bouton.dataset.loadingOriginal = estInput ? (bouton.value || '') : (bouton.innerHTML || '');
        bouton.dataset.loadingStarted = '1';
        bouton.disabled = true;

        const texte = libelle(form, bouton);
        if (estInput) {
            bouton.value = texte;
        } else {
            bouton.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>' + texte;
        }

        // Filet de sécurité : si la navigation n'a pas lieu (validation bloquée,
        // réseau lent), on rend le bouton cliquable à nouveau.
        setTimeout(function () { restaurer(bouton); }, 15000);
    }

    document.addEventListener('submit', demarrer, true);

    // Retour navigateur (bfcache) : on nettoie les boutons restés en attente.
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) {
            document.querySelectorAll('[data-loading-started="1"]').forEach(restaurer);
        }
    });
})();
</script>
