/*
 * Démo organisateur : un téléphone simulé.
 * Tout vit dans la variable « etat », en mémoire. Aucun appel au serveur, aucun
 * cookie, aucun stockage : recharger la page remet la démo à zéro.
 */
(() => {
    const racine = document.getElementById('demoTelephone');
    if (!racine) return;

    const ecran = racine.querySelector('[data-ecran]');
    const titreBarre = racine.querySelector('[data-titre]');
    const menu = racine.querySelector('[data-menu]');
    const IMAGES = JSON.parse(racine.dataset.images);
    const TAUX = Number(racine.dataset.taux);
    const PHYSIQUE = JSON.parse(racine.dataset.physique);
    const RESEAUX = { mtn: 'MTN MoMo', moov: 'Moov Money', celtiis: 'Celtiis Cash' };
    const NUMERO = '01 97 00 00 00';

    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const nb = (v) => Math.round(v).toLocaleString('fr-FR').replace(/[\u202f\u00a0]/g, ' ');
    const f = (v) => nb(v) + ' F';
    const entier = (v) => Math.max(0, Math.floor(Number(v) || 0));
    const dansJours = (j) => { const d = new Date(); d.setDate(d.getDate() + j); return new Date(d - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10); };
    const dateFr = (iso) => { const d = new Date(iso + 'T12:00'); return isNaN(d) ? 'Date à définir' : d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' }); };

    const depart = () => ({
        evenements: [{
            id: 1, titre: 'Festival des Arts', categorie: 'Festival', date: dansJours(30), heure: '20:00', lieu: 'Porto-Novo', capacite: 400,
            image: IMAGES[0], gratuit: false, payeur: 'moi',
            tarifs: [{ nom: 'Standard', prix: 2000, places: 300, vendus: 86 }, { nom: 'VIP', prix: 5000, places: 100, vendus: 21 }],
        }],
        encaisse: 277000, commission: 11080, retire: 0,
        ventes: [], retraits: [], lots: [],
        prochainId: 2,
    });
    const brouillons = {
        creer: () => ({
            type: 'Spectacle / Soirée', categorie: 'Festival', titre: 'Ma grande soirée', description: '', image: IMAGES[1], gratuit: false,
            date: dansJours(21), heure: '20:00', lieu: 'Cotonou', capacite: '200', payeur: 'moi',
            tarifs: [{ nom: 'Standard', prix: '3000', places: '150' }, { nom: 'VIP', prix: '10000', places: '50' }],
        }),
        vente: () => ({ evenement: etat.evenements[0].id, nom: 'Kofi Mensah', whatsapp: '', email: 'kofi@exemple.com', tarif: 0, quantite: 1, methode: 'especes' }),
        retrait: () => ({ reseau: 'mtn', montant: '50000' }),
        physique: () => ({ evenement: etat.evenements[0].id, quantites: {} }),
    };

    let etat = depart();
    let vue = 'accueil';
    let etape = 0;
    let form = {};
    let fini = null; // écran de réussite affiché à la place du parcours

    const solde = () => etat.encaisse - etat.commission - etat.retire;
    const evenement = (id) => etat.evenements.find((e) => e.id === Number(id)) || etat.evenements[0];
    const partAcheteur = (e) => ({ moi: 0, partage: TAUX / 2, acheteur: TAUX }[e.payeur]);

    /* ---------- Morceaux d'écran ---------- */
    const champ = (libelle, cle, options = {}) => `
        <label class="dt-champ"><span>${libelle}${options.facultatif ? ' <em>(facultatif)</em>' : ''}</span>
        <input data-cle="${cle}" type="${options.type || 'text'}" value="${esc(options.valeur ?? form[cle])}" ${options.type === 'number' ? 'min="0" inputmode="numeric"' : ''} placeholder="${esc(options.exemple || '')}" autocomplete="off" maxlength="80"></label>`;
    const choix = (cle, valeur, titre, texte, icone) => `
        <button type="button" class="dt-choix ${String(form[cle]) === String(valeur) ? 'actif' : ''}" data-choix="${cle}" data-valeur="${esc(valeur)}" aria-pressed="${String(form[cle]) === String(valeur)}">
        ${icone ? `<i class="bi ${icone}" aria-hidden="true"></i>` : ''}<span><strong>${titre}</strong>${texte ? `<small>${texte}</small>` : ''}</span></button>`;
    const pastille = (cle, valeur) => `<button type="button" class="dt-pastille ${form[cle] === valeur ? 'actif' : ''}" data-choix="${cle}" data-valeur="${esc(valeur)}" aria-pressed="${form[cle] === valeur}">${esc(valeur)}</button>`;
    const lignes = (liste) => `<dl class="dt-recap">${liste.map(([a, b, fort]) => `<div class="${fort ? 'fort' : ''}"><dt>${a}</dt><dd>${b}</dd></div>`).join('')}</dl>`;
    const compteur = (cle, valeur) => `<span class="dt-compteur"><button type="button" data-moins="${cle}" aria-label="Retirer">−</button><input data-cle="${cle}" data-recalcul type="number" min="0" inputmode="numeric" value="${valeur}" aria-label="Quantité"><button type="button" data-plus="${cle}" aria-label="Ajouter">+</button></span>`;
    const listeEvenements = (seulementPayants) => etat.evenements.filter((e) => !seulementPayants || !e.gratuit)
        .map((e) => choix('evenement', e.id, esc(e.titre), `${dateFr(e.date)} · ${esc(e.lieu)}`)).join('');
    const billet = (e, tarif, numero) => `
        <div class="dt-billet"><div><small>${esc(tarif)}</small><strong>${esc(e.titre)}</strong><span>${dateFr(e.date)} · ${esc(e.heure)}<br>${esc(e.lieu)}</span></div>
        <div class="dt-billet-code"><i class="bi bi-qr-code" aria-hidden="true"></i><small>${numero}</small></div></div>`;
    const carteEvenement = (e) => `
        <div class="dt-evenement"><img src="${esc(e.image)}" alt=""><div><strong>${esc(e.titre)}</strong><small>${dateFr(e.date)} · ${esc(e.lieu)}</small>
        <small>${e.gratuit ? 'Gratuit · ' : ''}${nb(e.tarifs.reduce((s, t) => s + t.vendus, 0))} / ${nb(e.capacite)} places</small></div></div>`;

    /* ---------- Parcours ---------- */
    const totalVente = () => {
        const e = evenement(form.evenement), t = e.tarifs[form.tarif] || e.tarifs[0];
        const q = Math.max(1, entier(form.quantite)), sous = t.prix * q;
        // Espèces : les frais restent toujours à la charge de l'organisateur
        const frais = form.methode === 'mobile' ? Math.round(sous * partAcheteur(e) / 100) : 0;
        return { e, t, q, sous, frais, total: sous + frais };
    };
    const totalPhysique = () => {
        const e = evenement(form.evenement);
        const taux = PHYSIQUE.taux;
        const choisis = e.tarifs.map((t, i) => ({ ...t, q: entier(form.quantites[i]) })).filter((t) => t.q > 0);
        const valeur = choisis.reduce((s, t) => s + t.q * t.prix, 0);
        return { e, taux, choisis, quantite: choisis.reduce((s, t) => s + t.q, 0), commission: Math.round(valeur * taux / 100) };
    };

    const parcours = {
        creer: {
            titre: 'Créer un événement', fin: 'Publier l’événement',
            etapes: [
                { nom: 'Type', titre: 'Quel type d’événement organisez-vous ?', corps: () => `<div class="dt-grille">
                    ${choix('type', 'Spectacle / Soirée', 'Spectacle / Soirée', 'Concert, gala, festival, match…', 'bi-music-note-beamed')}
                    ${choix('type', 'Formation', 'Formation', 'Atelier, séminaire, cours', 'bi-mortarboard')}
                    ${choix('type', 'Conférence', 'Conférence', 'Panel, colloque, webinaire', 'bi-easel')}</div>
                    <p class="dt-libelle">Catégorie</p><div class="dt-pastilles">${['Festival', 'Gala', 'Match', 'Webinaire', 'Autre'].map((c) => pastille('categorie', c)).join('')}</div>` },
                { nom: 'Informations', titre: 'Présentez votre événement', corps: () => `${champ('Titre', 'titre')}
                    <label class="dt-champ"><span>Description <em>(facultatif)</em></span><textarea data-cle="description" rows="2" maxlength="300">${esc(form.description)}</textarea></label>
                    <p class="dt-libelle">Image de couverture</p><div class="dt-images">${[...new Set([...IMAGES, form.image])].map((src, i) => `<button type="button" class="${form.image === src ? 'actif' : ''}" data-choix="image" data-valeur="${esc(src)}" aria-label="Image ${i + 1}" aria-pressed="${form.image === src}"><img src="${esc(src)}" alt=""></button>`).join('')}
                    <label class="dt-photo"><i class="bi bi-plus-lg" aria-hidden="true"></i><small>Ma photo</small><input type="file" accept="image/*" data-photo hidden></label></div>`,
                    verif: () => form.titre.trim() ? '' : 'Donnez un titre à votre événement.' },
                { nom: 'Prix', titre: 'L’événement est-il gratuit ou payant ?', corps: () => `${choix('gratuit', true, 'Gratuit', 'Inscription libre, un seul billet.', 'bi-gift')}${choix('gratuit', false, 'Payant', 'Paiement en ligne par mobile money ou carte bancaire.', 'bi-credit-card')}` },
                { nom: 'Dates', titre: 'Quand a lieu l’événement ?', corps: () => `${champ('Date', 'date', { type: 'date' })}${champ('Heure de début', 'heure', { type: 'time' })}`,
                    verif: () => !form.date || !form.heure ? 'Indiquez la date et l’heure.' : (form.date < dansJours(0) ? 'La date est déjà passée.' : '') },
                { nom: 'Lieu', titre: 'Où et combien de personnes ?', corps: () => `${champ('Lieu', 'lieu')}${champ('Capacité', 'capacite', { type: 'number' })}`,
                    verif: () => !form.lieu.trim() ? 'Indiquez le lieu.' : (entier(form.capacite) < 1 ? 'Indiquez le nombre de places.' : '') },
                { nom: 'Billets', titre: 'Vos billets', absente: () => form.gratuit, corps: () => `
                    <div class="dt-tarifs"><div class="dt-tarif tete"><span>Nom</span><span>Prix (F)</span><span>Places</span></div>
                    ${form.tarifs.map((t, i) => `<div class="dt-tarif"><input data-cle="tarifs.${i}.nom" value="${esc(t.nom)}" maxlength="30" aria-label="Nom du tarif"><input data-cle="tarifs.${i}.prix" type="number" min="0" inputmode="numeric" value="${esc(t.prix)}" aria-label="Prix"><input data-cle="tarifs.${i}.places" type="number" min="0" inputmode="numeric" value="${esc(t.places)}" aria-label="Places"></div>`).join('')}</div>
                    ${form.tarifs.length < 4 ? '<button type="button" class="dt-lien" data-action="tarif"><i class="bi bi-plus-lg" aria-hidden="true"></i> Ajouter un tarif</button>' : ''}
                    <p class="dt-libelle">Qui paie les frais PaxEvent (${TAUX} %) ?</p><div class="dt-pastilles">${[['moi', 'Moi'], ['partage', 'Partagé'], ['acheteur', 'L’acheteur']].map(([v, l]) => `<button type="button" class="dt-pastille ${form.payeur === v ? 'actif' : ''}" data-choix="payeur" data-valeur="${v}" aria-pressed="${form.payeur === v}">${l}</button>`).join('')}</div>`,
                    verif: () => {
                        if (form.tarifs.some((t) => !t.nom.trim() || entier(t.prix) < 100 || entier(t.places) < 1)) return 'Chaque tarif a besoin d’un nom, d’un prix (100 F au moins) et d’un nombre de places.';
                        const total = form.tarifs.reduce((s, t) => s + entier(t.places), 0);
                        return total > entier(form.capacite) ? `Vous avez ${nb(total)} billets pour ${nb(entier(form.capacite))} places.` : '';
                    } },
                { nom: 'Récap', titre: 'Vérifiez avant de publier', corps: () => `<img class="dt-couverture" src="${esc(form.image)}" alt="">${lignes([
                    ['Titre', esc(form.titre)], ['Type', esc(form.type)], ['Date', `${dateFr(form.date)} · ${esc(form.heure)}`], ['Lieu', esc(form.lieu)], ['Capacité', nb(entier(form.capacite))],
                    ...(form.gratuit ? [['Entrée', 'Gratuit']] : form.tarifs.map((t) => [esc(t.nom), `${f(entier(t.prix))} · ${nb(entier(t.places))} places`]))])}` },
            ],
            terminer() {
                const e = {
                    id: etat.prochainId++, titre: form.titre.trim(), categorie: form.categorie, date: form.date, heure: form.heure, lieu: form.lieu.trim(), capacite: entier(form.capacite),
                    image: form.image, gratuit: form.gratuit, payeur: form.payeur,
                    tarifs: form.gratuit ? [{ nom: 'Gratuit', prix: 0, places: entier(form.capacite), vendus: 0 }] : form.tarifs.map((t) => ({ nom: t.nom.trim(), prix: entier(t.prix), places: entier(t.places), vendus: 0 })),
                };
                etat.evenements.unshift(e);
                return { titre: 'Événement publié !', texte: 'Vos acheteurs peuvent maintenant prendre leurs billets.', contenu: carteEvenement(e), suite: ['vente', 'Enregistrer une vente'] };
            },
        },
        vente: {
            titre: 'Vente manuelle', fin: 'Enregistrer la vente',
            etapes: [
                { nom: 'Événement', titre: 'Sélectionner l’événement', corps: () => listeEvenements() },
                { nom: 'Acheteur', titre: 'Informations de l’acheteur', corps: () => `${champ('Nom complet', 'nom')}${champ('N° WhatsApp', 'whatsapp', { type: 'tel', facultatif: true, exemple: '01 XX XX XX XX' })}${champ('Email', 'email', { type: 'email' })}`,
                    verif: () => !form.nom.trim() ? 'Indiquez le nom de l’acheteur.' : (/^\S+@\S+\.\S+$/.test(form.email) ? '' : 'Indiquez un email valide : le billet y est envoyé.') },
                { nom: 'Billets', titre: 'Choisissez les billets', corps: () => { const { e } = totalVente(); return `${e.tarifs.map((t, i) => choix('tarif', i, esc(t.nom), `${t.prix ? f(t.prix) : 'Gratuit'} · ${nb(t.places - t.vendus)} places restantes`)).join('')}<div class="dt-ligne"><span>Nombre de places</span>${compteur('quantite', form.quantite)}</div>`; },
                    verif: () => { const { t } = totalVente(); const q = entier(form.quantite); return q < 1 ? 'Choisissez au moins une place.' : (q > t.places - t.vendus ? `Il reste ${nb(t.places - t.vendus)} places à ce tarif.` : ''); } },
                { nom: 'Paiement', titre: 'Moyen de paiement', absente: () => evenement(form.evenement).gratuit, corps: () => `${choix('methode', 'especes', 'Espèces', 'Vous encaissez sur place.', 'bi-cash')}${choix('methode', 'mobile', 'Mobile', 'L’acheteur paie avec son téléphone.', 'bi-phone')}` },
                { nom: 'Récap', titre: 'Récapitulatif', corps: () => { const v = totalVente(); return lignes([['Événement', esc(v.e.titre)], ['Acheteur', esc(form.nom)], ['Billet', `${v.q} × ${esc(v.t.nom)}`], ...(v.e.gratuit ? [] : [['Paiement', form.methode === 'mobile' ? 'Mobile' : 'Espèces']]), ['Sous-total', f(v.sous)], ['Frais de service', f(v.frais)], ['Total à encaisser', f(v.total), true]]); } },
            ],
            terminer() {
                const v = totalVente(), commission = v.sous * TAUX / 100;
                v.t.vendus += v.q;
                // Mobile : l'argent arrive chez PaxEvent. Espèces : l'organisateur l'a déjà, seule la commission est due.
                if (form.methode === 'mobile') etat.encaisse += v.sous;
                etat.commission += Math.round(commission) - v.frais;
                etat.ventes.unshift({ nom: form.nom.trim(), texte: `${v.q} × ${v.t.nom}`, montant: v.total });
                return { titre: 'Vente enregistrée !', texte: 'Dans la vraie application, le billet QR part par email.', contenu: billet(v.e, v.t.nom, `DEMO-${String(etat.ventes.length).padStart(3, '0')}`), suite: ['accueil', 'Voir le tableau de bord'] };
            },
        },
        retrait: {
            titre: 'Retraits', fin: 'Envoyer la demande', sansEtapes: true,
            etapes: [{ nom: 'Retrait', titre: 'Demande de retrait', corps: () => `
                <div class="dt-solde"><small>Solde disponible</small><strong>${f(solde())}</strong><span>${f(etat.encaisse)} encaissés, moins ${f(etat.commission)} de commission${etat.retire ? ` et ${f(etat.retire)} demandés` : ''}</span></div>
                <p class="dt-libelle">Réseau</p><div class="dt-pastilles">${Object.entries(RESEAUX).map(([v, l]) => `<button type="button" class="dt-pastille ${form.reseau === v ? 'actif' : ''}" data-choix="reseau" data-valeur="${v}" aria-pressed="${form.reseau === v}">${l}</button>`).join('')}</div>
                ${champ('Montant à retirer', 'montant', { type: 'number' })}
                <p class="dt-note">Versé sur le ${NUMERO}. Minimum 1 000 F.</p>
                ${etat.retraits.length ? `<p class="dt-libelle">Historique</p>${etat.retraits.map((r) => `<div class="dt-ligne"><span>${RESEAUX[r.reseau]}<small>En attente</small></span><strong>${f(r.montant)}</strong></div>`).join('')}` : ''}`,
                verif: () => { const m = entier(form.montant); return m < 1000 ? 'Le minimum est de 1 000 F.' : (m > solde() ? `Votre solde est de ${f(solde())}.` : ''); } }],
            terminer() {
                const m = entier(form.montant);
                etat.retire += m;
                etat.retraits.unshift({ reseau: form.reseau, montant: m });
                return { titre: 'Demande envoyée !', texte: 'Un vrai retrait est effectué sous 0 à 72 heures.', contenu: lignes([['Réseau', RESEAUX[form.reseau]], ['Montant', f(m)], ['Solde restant', f(solde()), true]]), suite: ['accueil', 'Voir le tableau de bord'] };
            },
        },
        physique: {
            titre: 'Ticket physique', fin: 'Simuler le paiement',
            etapes: [
                { nom: 'Événement', titre: 'Choisissez l’événement', corps: () => listeEvenements() },
                { nom: 'Quantités', titre: 'Combien de tickets ?', corps: () => { const p = totalPhysique(); return `${p.e.tarifs.map((t, i) => `<div class="dt-ligne"><span>${esc(t.nom)}<small>${t.prix ? f(t.prix) : 'Gratuit'} · ${nb(t.places - t.vendus)} disponibles</small></span>${compteur(`quantites.${i}`, entier(form.quantites[i]))}</div>`).join('')}<div data-total>${totalLigne(p)}</div>`; },
                    verif: () => { const p = totalPhysique(); if (!p.quantite) return 'Choisissez au moins un ticket.'; const trop = p.choisis.find((t) => t.q > t.places - t.vendus); return trop ? `Il reste ${nb(trop.places - trop.vendus)} places en ${trop.nom}.` : ''; } },
                { nom: 'Modèle', titre: 'Votre ticket imprimé', corps: () => { const p = totalPhysique(); return `${billet(p.e, p.choisis[0].nom, 'N° 0001')}<p class="dt-note">Chaque ticket a son propre QR code. Vous pourrez aussi importer votre propre modèle.</p>`; } },
                { nom: 'Récap', titre: 'Récapitulatif', corps: () => { const p = totalPhysique(); return lignes([['Événement', esc(p.e.titre)], ...p.choisis.map((t) => [esc(t.nom), `${nb(t.q)} tickets`]), ['Commission', `${p.taux} %`], ['Total à payer', f(p.commission), true]]); } },
            ],
            terminer() {
                const p = totalPhysique();
                p.e.tarifs.forEach((t, i) => { t.vendus += entier(form.quantites[i]); });
                etat.lots.unshift({ titre: p.e.titre, quantite: p.quantite });
                return { titre: 'Tickets prêts !', texte: `${nb(p.quantite)} tickets à imprimer, scannables à l’entrée comme les billets en ligne.`, contenu: billet(p.e, p.choisis[0].nom, 'N° 0001'), suite: ['accueil', 'Voir le tableau de bord'] };
            },
        },
    };
    const totalLigne = (p) => `<div class="dt-ligne fort"><span>Commission (${p.taux} %)<small>${nb(p.quantite)} ticket${p.quantite > 1 ? 's' : ''}</small></span><strong>${f(p.commission)}</strong></div>`;

    const accueil = () => `
        <div class="dt-solde"><small>Solde retirable</small><strong>${f(solde())}</strong><span>${nb(etat.evenements.reduce((s, e) => s + e.tarifs.reduce((x, t) => x + t.vendus, 0), 0))} billets · ${etat.evenements.length} événement${etat.evenements.length > 1 ? 's' : ''}</span></div>
        <div class="dt-raccourcis">${[['creer', 'bi-calendar-plus', 'Créer'], ['vente', 'bi-bag-check', 'Vendre'], ['retrait', 'bi-cash-stack', 'Retirer'], ['physique', 'bi-ticket-perforated', 'Imprimer']].map(([v, i, l]) => `<button type="button" data-vue="${v}"><i class="bi ${i}" aria-hidden="true"></i>${l}</button>`).join('')}</div>
        <p class="dt-libelle">Mes événements</p>${etat.evenements.map(carteEvenement).join('')}
        ${etat.ventes.length ? `<p class="dt-libelle">Dernières ventes</p>${etat.ventes.slice(0, 4).map((v) => `<div class="dt-ligne"><span>${esc(v.nom)}<small>${esc(v.texte)}</small></span><strong>${f(v.montant)}</strong></div>`).join('')}` : ''}`;

    /* ---------- Affichage ---------- */
    const visibles = () => parcours[vue].etapes.filter((e) => !e.absente || !e.absente());

    function afficher(remonter = true) {
        menu.hidden = true;
        document.querySelectorAll('[data-demo-action]').forEach((b) => {
            const actif = b.dataset.demoAction === vue;
            b.classList.toggle('actif', actif);
            b.setAttribute('aria-pressed', actif);
        });
        if (vue === 'accueil') {
            titreBarre.textContent = 'Tableau de bord';
            ecran.innerHTML = accueil();
        } else if (fini) {
            titreBarre.textContent = parcours[vue].titre;
            ecran.innerHTML = `<div class="dt-fini"><i class="bi bi-check-circle-fill" aria-hidden="true"></i><h3 tabindex="-1">${fini.titre}</h3><p>${fini.texte}</p>${fini.contenu}
                <button type="button" class="dt-principal" data-vue="${fini.suite[0]}">${fini.suite[1]}</button><button type="button" class="dt-second" data-vue="${vue}">Recommencer</button></div>`;
        } else {
            const p = parcours[vue], liste = visibles(), e = liste[etape];
            titreBarre.textContent = p.titre;
            ecran.innerHTML = `${p.sansEtapes ? '' : `<div class="dt-avance"><div><span style="width:${(etape + 1) / liste.length * 100}%"></span></div><small>Étape ${etape + 1} sur ${liste.length} · ${e.nom}</small></div>`}
                <h3 tabindex="-1">${e.titre}</h3>${e.corps()}<p class="dt-erreur" role="alert" hidden></p>
                <div class="dt-actions">${etape ? '<button type="button" class="dt-second" data-action="precedent">Précédent</button>' : ''}<button type="button" class="dt-principal" data-action="suivant">${etape === liste.length - 1 ? p.fin : 'Continuer'}</button></div>`;
        }
        if (remonter) ecran.scrollTop = 0;
    }
    function ouvrir(nouvelle) {
        vue = nouvelle;
        etape = 0;
        fini = null;
        form = brouillons[vue] ? brouillons[vue]() : {};
        afficher();
    }
    function ecrire(chemin, valeur) {
        const cles = chemin.split('.'), derniere = cles.pop();
        cles.reduce((o, k) => o[k], form)[derniere] = valeur;
    }
    const lire = (chemin) => chemin.split('.').reduce((o, k) => o?.[k], form);

    racine.addEventListener('click', (ev) => {
        const b = ev.target.closest('button');
        if (!b) return;
        const d = b.dataset;
        if ('ouvrirMenu' in d) { menu.hidden = !menu.hidden; return; }
        if (d.vue) return ouvrir(d.vue);
        if (d.choix) {
            const v = d.valeur;
            form[d.choix] = d.choix === 'gratuit' ? v === 'true' : (['evenement', 'tarif'].includes(d.choix) ? Number(v) : v);
            if (d.choix === 'evenement') { form.tarif = 0; if (vue === 'physique') form.quantites = {}; }
            return afficher(false);
        }
        const c = d.plus || d.moins;
        if (c) { ecrire(c, Math.max(0, entier(lire(c)) + (d.plus ? 1 : -1))); return afficher(false); }
        if (d.action === 'tarif') { form.tarifs.push({ nom: '', prix: '', places: '' }); return afficher(false); }
        if (d.action === 'precedent') { etape--; return afficher(); }
        if (d.action === 'suivant') {
            const liste = visibles(), probleme = liste[etape].verif?.();
            const zone = ecran.querySelector('.dt-erreur');
            if (probleme) { zone.textContent = probleme; zone.hidden = false; zone.scrollIntoView({ block: 'nearest' }); return; }
            if (etape < liste.length - 1) etape++;
            else fini = parcours[vue].terminer();
            afficher();
            ecran.querySelector('h3')?.focus({ preventScroll: true });
        }
    });
    ecran.addEventListener('input', (ev) => {
        const c = ev.target;
        if (c.dataset.cle) {
            ecrire(c.dataset.cle, c.value);
            const total = ecran.querySelector('[data-total]');
            if (total) total.innerHTML = totalLigne(totalPhysique());
        }
        // La photo reste dans le navigateur : adresse locale, aucun envoi
        if ('photo' in c.dataset && c.files[0]?.type.startsWith('image/')) { form.image = URL.createObjectURL(c.files[0]); afficher(false); }
    });
    ecran.addEventListener('keydown', (ev) => {
        if (ev.key === 'Enter' && ev.target.matches('input')) { ev.preventDefault(); ecran.querySelector('[data-action="suivant"]')?.click(); }
    });
    document.querySelectorAll('[data-demo-action]').forEach((b) => b.addEventListener('click', () => {
        ouvrir(b.dataset.demoAction);
        // Sur mobile, le téléphone est sous les boutons
        if (window.innerWidth < 992) racine.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }));
    document.querySelector('[data-demo-zero]')?.addEventListener('click', () => { etat = depart(); ouvrir('accueil'); });

    ouvrir('accueil');
})();
