@extends('layouts.public')

@section('title', 'Comment ça marche — PaxEvent')
@section('description', 'Découvrez comment fonctionne PaxEvent : acheter un billet, créer un événement, et bien plus. Guide pas à pas.')
@section('og_title', 'Comment ça marche — PaxEvent')
@section('og_description', 'Apprenez à utiliser PaxEvent pour acheter et vendre vos billets d\'événements en ligne.')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('accueil') }}">Accueil</a></li>
    <li class="breadcrumb-item active" aria-current="page">Comment ça marche</li>
@endsection

@section('content')
<!-- Hero -->
<section class="aide-hero">
    <div class="aide-hero-bg">
        <div class="aide-circle c1"></div>
        <div class="aide-circle c2"></div>
        <div class="aide-circle c3"></div>
    </div>
    <div class="container position-relative" style="z-index:2;">
        <div class="row justify-content-center text-center">
            <div class="col-lg-8">
                <span class="aide-hero-chip">GUIDE UTILISATEURS</span>
                <h1 class="aide-hero-title">Comment ça marche ?</h1>
                <p class="aide-hero-sub" style="color:var(--accent);">04 étapes simples pour obtenir vos tickets !</p>
            </div>
        </div>
    </div>
</section>

<!-- Étapes -->
<section class="aide-steps">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="aide-card text-center h-100">
                    <div class="aide-card-icon" style="background: linear-gradient(135deg, rgba(84,38,128,0.12), rgba(84,38,128,0.04));">
                        <span class="aide-card-num">1</span>
                        <i class="bi bi-calendar-check" style="color: var(--violet);"></i>
                    </div>
                    <h5 class="aide-card-title">Choisir l'événement</h5>
                    <p class="aide-card-text">Parcourez notre sélection d'événements, filtrez par nom, date, catégorie ou lieu pour trouver celui qui vous correspond.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="aide-card text-center h-100">
                    <div class="aide-card-icon" style="background: linear-gradient(135deg, rgba(254,213,20,0.12), rgba(254,213,20,0.04));">
                        <span class="aide-card-num" style="background: var(--violet);">2</span>
                        <i class="bi bi-pencil-square" style="color: var(--violet);"></i>
                    </div>
                    <h5 class="aide-card-title">Saisir vos informations</h5>
                    <p class="aide-card-text">Choisissez votre tarif et précisez la quantité souhaitée, renseignez vos coordonnées et appliquez un éventuel code promo.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="aide-card text-center h-100">
                    <div class="aide-card-icon" style="background: linear-gradient(135deg, rgba(52,152,219,0.12), rgba(52,152,219,0.04));">
                        <span class="aide-card-num" style="background: var(--violet);">3</span>
                        <i class="bi bi-shield-check" style="color: var(--violet);"></i>
                    </div>
                    <h5 class="aide-card-title">Payer en sécurité</h5>
                    <p class="aide-card-text">Réglez par Mobile Money ou carte bancaire, directement ou via des passerelles certifiées et sécurisées (FedaPay, KkiaPay).</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="aide-card text-center h-100">
                    <div class="aide-card-icon" style="background: linear-gradient(135deg, rgba(84,38,128,0.12), rgba(84,38,128,0.04));">
                        <span class="aide-card-num" style="background: var(--violet);">4</span>
                        <i class="bi bi-envelope-check" style="color: var(--violet);"></i>
                    </div>
                    <h5 class="aide-card-title">Recevoir votre e-ticket</h5>
                    <p class="aide-card-text">Votre ticket arrive instantanément par email, WhatsApp ou SMS. Présentez le QR code ou le Code Pass unique à l'entrée (imprimé ou sur smartphone).</p>
                </div>
            </div>
        </div>

        <div class="text-center mt-5">
            <a href="{{ route('evenements.public') }}" class="aide-btn-primary">
                <i class="bi bi-calendar-event me-2"></i>Découvrir les évènements
            </a>
        </div>
    </div>
</section>

<!-- FAQ Acheteur -->
<section class="aide-faq">
    <div class="container">
        <div class="text-center mb-4">
            <span class="aide-faq-chip">FAQ UTILISATEURS</span>
            <h2 class="aide-faq-title">Questions fréquentes</h2>
            <p class="aide-faq-sub">Tout ce qu'il faut savoir en tant qu'acheteur</p>
        </div>

        <div class="row g-5 justify-content-center">
            <div class="col-lg-7">
                <div class="accordion" id="faqAccordion">
                    <div class="aide-accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                <i class="bi bi-cart me-2" style="color: var(--violet);"></i>
                                Comment acheter un ticket ?
                            </button>
                        </h2>
                        <div id="faq1" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                <ol style="padding-left:1.2rem;margin:0;">
                                    <li>Choisissez votre évènement.</li>
                                    <li>Précisez votre tarif, la quantité souhaitée et informations personnelles.</li>
                                    <li>Cliquez sur "Participer" ou "Acheter".</li>
                                    <li>Payez votre ticket.</li>
                                    <li>Recevez instantanément votre e-ticket.</li>
                                </ol>
                                <div style="margin-top:0.5rem;font-size:0.82rem;color:#856404;background:#fff3cd;border:1px solid #ffc107;border-radius:8px;padding:0.4rem 0.7rem;">
                                    <i class="bi bi-info-circle me-1"></i> NB : le nombre de tickets est limité aux places restantes de l'événement
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="aide-accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                <i class="bi bi-wallet2 me-2" style="color: var(--violet);"></i>
                                Comment payer ?
                            </button>
                        </h2>
                        <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                Vous pouvez payer en toute sécurité par :<br>
                                - <strong>Mobile Money</strong> (MTN MoMo, Moov Money, Celtiis Cash).<br>
                                - <strong>Carte bancaire</strong> (Visa ou Mastercard).
                            </div>
                        </div>
                    </div>

                    <div class="aide-accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                <i class="bi bi-search me-2" style="color: #3498db;"></i>
                                Où trouver mes tickets après achat ?
                            </button>
                        </h2>
                        <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                Dès que votre paiement est validé, vous pouvez récupérer vos tickets par :<br>
                                - <strong>E-mail</strong> (envoyé instantanément).<br>
                                - <strong>Téléchargement direct</strong> sur la page de confirmation d'achat.<br>
                                - <strong>SMS ou WhatsApp</strong> (le code du ticket).
                            </div>
                        </div>
                    </div>

                    <div class="aide-accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">
                                <i class="bi bi-ticket-perforated me-2" style="color: #9972B0;"></i>
                                Comment récupérer mes tickets perdus ou non reçus ?
                            </button>
                        </h2>
                        <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                <ol style="padding-left:1.2rem;margin:0;">
                                    <li>Allez sur la page <strong>"Récupérer mon ticket"</strong>.</li>
                                    <li>Entrez votre email et l'ID de la transaction (10 chiffres).</li>
                                    <li>Téléchargez vos tickets au format PDF.</li>
                                </ol>
                            </div>
                        </div>
                    </div>

                    <div class="aide-accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq5">
                                <i class="bi bi-arrow-counterclockwise me-2" style="color: #3498db;"></i>
                                Puis-je obtenir un remboursement ?
                            </button>
                        </h2>
                        <div id="faq5" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                Non, les tickets ne sont pas remboursables, sauf dans le cas exceptionnel où l'événement est annulé par l'organisateur. Selon le cas d'annulation qui se présente, les remboursements seront effectués soit directement par PaxEvent ou par l'organisateur à hauteur de 95% du montant du ticket, aux acheteurs. Pour toute réclamation ou problème rencontré, vous pouvez contacter le service client de PaxEvent ou vous adresser directement à l'organisateur de l'événement.
                            </div>
                        </div>
                    </div>

                    <div class="aide-accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq6">
                                <i class="bi bi-mortarboard me-2" style="color: #9972B0;"></i>
                                Comment fonctionnent les codes promos ?
                            </button>
                        </h2>
                        <div id="faq6" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                Saisissez le code fourni par l'organisateur lors de votre achat pour appliquer la réduction. Chaque code est <strong>unique</strong>, valable pour un seul tarif spécifique et utilisable une seule fois.
                            </div>
                        </div>
                    </div>

                    <div class="aide-accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq7">
                                <i class="bi bi-shield-lock me-2" style="color: var(--violet);"></i>
                                Mes données sont-elles protégées ?
                            </button>
                        </h2>
                        <div id="faq7" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                Vos données personnelles sont chiffrées et servent uniquement à générer vos tickets. Aucune information bancaire n'est conservée, et la sécurité des transactions est garantie par des agrégateurs partenaires certifiés PCI DSS.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="aide-organiser">
                    <i class="bi bi-cart-check aide-organiser-icon"></i>
                    <h3 class="aide-organiser-title">Achetez vos tickets en ligne</h3>
                    <p class="aide-organiser-text" style="color:var(--accent);">Obtenez vos tickets en moins d'une minute</p>
                    <div class="aide-organiser-grid">
                        <div class="aide-org-item">
                            <i class="bi bi-ticket-perforated"></i>
                            <span>E-Ticket</span>
                        </div>
                        <div class="aide-org-item">
                            <i class="bi bi-phone"></i>
                            <span>Paiement mobile</span>
                        </div>
                        <div class="aide-org-item">
                            <i class="bi bi-lightning"></i>
                            <span>Rapidité</span>
                        </div>
                        <div class="aide-org-item">
                            <i class="bi bi-shield-check"></i>
                            <span>Sécurité</span>
                        </div>
                    </div>
                    <div class="aide-organiser-actions">
                        <a href="{{ route('evenements.public') }}" class="aide-btn-primary aide-org-btn">
                            Acheter un ticket <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                        <a href="{{ route('tickets.recuperer') }}" class="aide-btn-outline aide-org-btn aide-org-btn-clair">
                            Récupérer un ticket
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Organizer intro -->
<section class="aide-hero" style="padding:3rem 0;">
    <div class="aide-hero-bg">
        <div class="aide-circle c1"></div>
        <div class="aide-circle c2"></div>
        <div class="aide-circle c3"></div>
    </div>
    <div class="container position-relative" style="z-index:2;">
        <div class="row justify-content-center text-center">
            <div class="col-lg-8">
                <span class="aide-faq-chip" style="background:rgba(178,224,214,0.12);border-color:rgba(178,224,214,0.2);color:#9972B0;">GUIDE ORGANISATEUR</span>
                <h1 class="aide-hero-title">Comment ça marche ?</h1>
                <p class="aide-hero-sub" style="color:var(--accent);">03 étapes simples pour devenir organisateur</p>
            </div>
        </div>

        <div class="row g-4 mt-4">
            <div class="col-md-4">
                <div class="aide-card text-center h-100" style="padding:2rem 1.25rem;">
                    <div class="aide-card-icon" style="width:70px;height:70px;font-size:1.5rem;background:linear-gradient(135deg,rgba(84,38,128,0.12),rgba(84,38,128,0.04));">
                        <span class="aide-card-num" style="width:26px;height:26px;font-size:0.75rem;">1</span>
                        <i class="bi bi-person-plus" style="color:var(--violet);"></i>
                    </div>
                    <h5 class="aide-card-title" style="font-size:1rem;">Créer votre compte</h5>
                    <p class="aide-card-text">Entrez votre adresse email ou cliquez sur «&nbsp;S'inscrire avec Google&nbsp;», puis complétez vos informations personnelles.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="aide-card text-center h-100" style="padding:2rem 1.25rem;">
                    <div class="aide-card-icon" style="width:70px;height:70px;font-size:1.5rem;background:linear-gradient(135deg,rgba(254,213,20,0.12),rgba(254,213,20,0.04));">
                        <span class="aide-card-num" style="width:26px;height:26px;font-size:0.75rem;background:var(--violet);">2</span>
                        <i class="bi bi-file-earmark-text" style="color:var(--violet);"></i>
                    </div>
                    <h5 class="aide-card-title" style="font-size:1rem;">Soumettre votre profil</h5>
                    <p class="aide-card-text">Dans votre tableau de bord, complétez votre profil (particulier, université, entreprise), importez vos justificatifs (CIP, RCCM, RÉCÉPISSÉ ONG) et patientez quelques minutes pour l'approbation par PaxEvent.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="aide-card text-center h-100" style="padding:2rem 1.25rem;">
                    <div class="aide-card-icon" style="width:70px;height:70px;font-size:1.5rem;background:linear-gradient(135deg,rgba(52,152,219,0.12),rgba(52,152,219,0.04));">
                        <span class="aide-card-num" style="width:26px;height:26px;font-size:0.75rem;background:var(--violet);">3</span>
                        <i class="bi bi-megaphone" style="color:var(--violet);"></i>
                    </div>
                    <h5 class="aide-card-title" style="font-size:1rem;">Publier vos événements</h5>
                    <p class="aide-card-text">Publiez librement tous vos événements publics ou privés (festivals, concerts, matchs, conférences, galas, etc.).</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FAQ Organisateur -->
<section class="aide-faq">
    <div class="container">
        <div class="text-center mb-4">
            <span class="aide-faq-chip">FAQ ORGANISATEUR</span>
            <h2 class="aide-faq-title">Questions fréquentes</h2>
            <p class="aide-faq-sub">Tout ce que vous devez savoir pour devenir organisateur</p>
        </div>

        <div class="row g-5 justify-content-center">
            <div class="col-lg-7">
                <div class="accordion" id="orgFaqAccordion">
                    <div class="aide-accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#orgFaq1">
                                <i class="bi bi-person-check me-2" style="color: var(--violet);"></i>
                                Comment devenir organisateur ?
                            </button>
                        </h2>
                        <div id="orgFaq1" class="accordion-collapse collapse" data-bs-parent="#orgFaqAccordion">
                            <div class="accordion-body">
                                <ol style="padding-left:1.2rem;margin:0;">
                                    <li>Cliquez sur le bouton <strong>"Devenir organisateur"</strong> ou <strong>"Se connecter"</strong> pour créer un compte.</li>
                                    <li>Complétez et soumettez votre profil depuis votre tableau de bord.</li>
                                    <li>Attendez 2h maximum pour la validation de votre profil par notre équipe.</li>
                                    <li>Connectez-vous à nouveau et commencez à publier vos événements.</li>
                                </ol>
                            </div>
                        </div>
                    </div>

                    <div class="aide-accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#orgFaq2">
                                <i class="bi bi-pencil-square me-2" style="color: var(--violet);"></i>
                                Comment créer un événement ?
                            </button>
                        </h2>
                        <div id="orgFaq2" class="accordion-collapse collapse" data-bs-parent="#orgFaqAccordion">
                            <div class="accordion-body">
                                <ol style="padding-left:1.2rem;margin:0;">
                                    <li>Connectez-vous à votre tableau de bord.</li>
                                    <li>Cliquez sur <strong>"Créer un événement"</strong> ou sur le bouton <strong>"+"</strong>.</li>
                                    <li>Précisez : nom, description, date, lieu, puis ajoutez un visuel de couverture attrayant.</li>
                                    <li>Définissez vos tarifs (gratuits/payants, standards/VIP, internes/externes etc.).</li>
                                    <li>Pour un événement payant, choisissez qui paie les frais PaxEvent (4 %) : vous, l'acheteur, ou les deux.</li>
                                    <li>Publiez votre événement.</li>
                                </ol>
                            </div>
                        </div>
                    </div>

                    <div class="aide-accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#orgFaq3">
                                <i class="bi bi-people me-2" style="color: var(--violet);"></i>
                                Puis-je attribuer des rôles à des membres de mon équipe ?
                            </button>
                        </h2>
                        <div id="orgFaq3" class="accordion-collapse collapse" data-bs-parent="#orgFaqAccordion">
                            <div class="accordion-body">
                                Oui. Vous pouvez créer gratuitement jusqu'à deux (02) comptes agents pour vous aider le jour de l'événement. Deux rôles distincts sont disponibles :<br><br>
                                <i class="bi bi-phone" style="color:var(--violet);"></i> <strong>Agent Scan</strong> : Contrôle et valide les QR codes à l'entrée.<br>
                                <i class="bi bi-cash-coin" style="color:var(--violet);"></i> <strong>Agent Vente</strong> : Gère la billetterie physique et les ventes sur place.<br><br>
                                <div style="background:#fff3cd;border:1px solid #ffc107;border-radius:10px;padding:0.6rem 0.75rem;font-size:0.82rem;color:#856404;">
                                    <i class="bi bi-exclamation-triangle me-1"></i> Au-delà de 2 agents (scan et vente), cette option devient payante.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="aide-accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#orgFaq4">
                                <i class="bi bi-person-plus me-2" style="color: #9972B0;"></i>
                                Comment créer un agent de scan ou de vente ?
                            </button>
                        </h2>
                        <div id="orgFaq4" class="accordion-collapse collapse" data-bs-parent="#orgFaqAccordion">
                            <div class="accordion-body">
                                <p style="margin:0 0 0.75rem;">Sur votre tableau de bord, rendez-vous dans la section <strong>"Agent de scan ou de vente"</strong> et remplissez le formulaire.</p>
                                <p style="margin:0 0 0.75rem;">L'agent reçoit aussitôt un e-mail contenant les informations de connexion à son espace (lien, mot de passe, code d'accès).</p>
                                <p style="margin:0 0 0.75rem;">Pour commencer sa mission, l'agent clique sur le lien reçu et entre ses coordonnées.</p>
                                <div style="background:#fff3cd;border:1px solid #ffc107;border-radius:10px;padding:0.6rem 0.75rem;font-size:0.82rem;color:#856404;">
                                    <i class="bi bi-exclamation-triangle me-1"></i> Règle importante : Le cumul n'est pas autorisé. Chaque agent est strictement affecté à un seul événement pour un seul rôle.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="aide-accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#orgFaq5">
                                <i class="bi bi-qr-code me-2" style="color: var(--violet);"></i>
                                Comment scanner les tickets ?
                            </button>
                        </h2>
                        <div id="orgFaq5" class="accordion-collapse collapse" data-bs-parent="#orgFaqAccordion">
                            <div class="accordion-body">
                                <strong>En tant qu'Organisateur :</strong><br>
                                <ol style="padding-left:1.2rem;margin:0 0 0.75rem;">
                                    <li>Connectez-vous sur votre smartphone et dans la section <strong>"Scan QR"</strong>.</li>
                                    <li>Autorisez l'accès à votre caméra et pointez-la vers le ticket pour scanner le QR code ou saisir manuellement le code du ticket.</li>
                                    <li>Le système vérifie et valide l'entrée automatiquement.</li>
                                </ol>
                                <div style="background:#fff3cd;border:1px solid #ffc107;border-radius:10px;padding:0.6rem 0.75rem;font-size:0.82rem;color:#856404;margin-bottom:0.75rem;">
                                    <i class="bi bi-exclamation-triangle me-1"></i> Important : Vous êtes uniquement autorisé à scanner les billets de vos événements.
                                </div>
                                <strong>En tant qu'Agent de scan :</strong><br>
                                <ol style="padding-left:1.2rem;margin:0;">
                                    <li>Connectez-vous à votre espace agent depuis votre smartphone grâce aux accès transmis par l'organisateur.</li>
                                    <li>Autorisez l'accès à votre caméra et pointez-la vers le ticket pour scanner le QR code ou saisir manuellement le code du ticket.</li>
                                </ol>
                            </div>
                        </div>
                    </div>

                    <div class="aide-accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#orgFaq6">
                                <i class="bi bi-cash-coin me-2" style="color: var(--violet);"></i>
                                Comment effectuer des ventes manuelles de tickets ?
                            </button>
                        </h2>
                        <div id="orgFaq6" class="accordion-collapse collapse" data-bs-parent="#orgFaqAccordion">
                            <div class="accordion-body">
                                <strong>En tant qu'organisateur :</strong><br>
                                <ol style="padding-left:1.2rem;margin:0 0 0.75rem;">
                                    <li>Connectez-vous à votre tableau de bord et allez dans la section <strong>"Vente manuelle"</strong>.</li>
                                    <li>Sélectionnez l'événement et remplissez les informations de l'acheteur.</li>
                                    <li>Choisissez le moyen de paiement (espèce ou mobile money) de l'acheteur.</li>
                                    <li>Vérifiez le récap, encaissez et cliquez sur "Enregistrer la vente".</li>
                                    <li>L'acheteur reçoit instantanément son e-ticket via email.</li>
                                </ol>
                                <strong>En tant qu'agent de vente :</strong><br>
                                <ol style="padding-left:1.2rem;margin:0;">
                                    <li>Connectez-vous à votre espace agent grâce aux accès transmis par l'organisateur.</li>
                                    <li>Et suivez les mêmes étapes que l'organisateur.</li>
                                </ol>
                            </div>
                        </div>
                    </div>

                    <div class="aide-accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#orgFaq7">
                                <i class="bi bi-qr-code me-2" style="color: #9972B0;"></i>
                                Comment vendre des tickets physiques ?
                            </button>
                        </h2>
                        <div id="orgFaq7" class="accordion-collapse collapse" data-bs-parent="#orgFaqAccordion">
                            <div class="accordion-body">
                                <ol style="padding-left:1.2rem;margin:0 0 0.75rem;">
                                    <li>Rendez-vous dans la section <strong>"Vente physique"</strong> de votre tableau de bord et cliquez sur <strong>"Demander des QR codes"</strong>. L'équipe PaxEvent génère alors un lot de tickets physiques (codes uniques <strong>PAX-XXXXX</strong>).</li>
                                    <li>Dès que le lot est transmis, vous recevez un <strong>e-mail</strong> et une <strong>notification</strong> dans votre espace.</li>
                                    <li>Téléchargez la <strong>planche PDF des QR codes</strong> depuis la section "Vente physique" (téléchargement limité à 3 fois).</li>
                                    <li>Imprimez et découpez les tickets, puis vendez-les au guichet le jour de l'événement.</li>
                                    <li>Le jour J, scannez le QR code de chaque ticket à l'entrée comme un ticket en ligne.</li>
                                </ol>
                                <div style="background:#fff3cd;border:1px solid #ffc107;border-radius:10px;padding:0.6rem 0.75rem;font-size:0.82rem;color:#856404;">
                                    <i class="bi bi-exclamation-triangle me-1"></i> Les tickets physiques ne comptent pas dans la capacité de votre événement. Un ticket annulé (erreur d'impression) est bloqué au scan. La commission y afférente est suivie séparément : 3 % du prix du billet pour les événements de moins de 500 personnes, 2 % à partir de 500 (taux provisoire révisé à 3 % si moins de 500 billets sont réellement générés).
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="aide-accordion-item" style="border-left:3px solid var(--violet);">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#orgFaq8">
                                <i class="bi bi-currency-dollar me-2" style="color: #542680;"></i>
                                <strong>Paiements et commissions</strong>
                            </button>
                        </h2>
                        <div id="orgFaq8" class="accordion-collapse collapse" data-bs-parent="#orgFaqAccordion">
                            <div class="accordion-body">
                                <h6 style="color:var(--violet);font-weight:700;margin-bottom:0.5rem;">Quels sont les tarifs de PaxEvent ?</h6>
                                <ul style="padding-left:1.2rem;margin:0 0 1rem;">
                                    <li>Accéder à un événement sur paxevent.com est <strong>gratuit</strong>.</li>
                                    <li>Publier un événement sur paxevent.com est <strong>entièrement gratuit</strong>.</li>
                                    <li>Une commission de <strong>4 %</strong> est perçue sur chaque billet payant. À la création de l'événement, vous choisissez qui la paie : vous, l'acheteur, ou les deux. Exemple pour un billet à 1 000 FCFA : si vous la payez, l'acheteur paie 1 000 FCFA et vous recevez 960 FCFA ; si vous partagez moitié-moitié, il paie 1 020 FCFA et vous recevez 980 FCFA ; si l'acheteur la paie, il paie 1 040 FCFA et vous recevez 1 000 FCFA. Ce choix est figé dès la première vente. En vente manuelle espèce, la commission est toujours à votre charge.</li>
                                    <li>PaxEvent ne perçoit aucune commission sur les événements gratuits, toutefois le nombre de tickets gratuits générés par événement pourrait être limité.</li>
                                    <li>PaxEvent facture à la demande l'utilisation des services additionnels suivants :<br>
                                        - la création de plus de 2 comptes Agents (scan et vente)<br>
                                        - les campagnes marketing ciblées (SMS, WhatsApp et e-mails promotionnels)<br>
                                        - l'achat des terminaux de vente manuelle sur le terrain.</li>
                                </ul>
                                <div style="background:#fff3cd;border:1px solid #ffc107;border-radius:10px;padding:0.6rem 0.75rem;font-size:0.82rem;color:#856404;margin-bottom:0.75rem;">
                                    <i class="bi bi-exclamation-triangle me-1"></i> Les organisateurs peuvent suivre tous les chiffres en temps réel depuis leur tableau de bord.
                                </div>

                                <hr style="margin:0.75rem 0;">

                                <h6 style="color:var(--violet);font-weight:700;margin-bottom:0.5rem;">Quand et comment retirer mes revenus ?</h6>
                                <ul style="padding-left:1.2rem;margin:0 0 1rem;">
                                    <li>Les revenus sont principalement versés à l'organisateur <strong>0 à 72h après la tenue de l'événement</strong>.</li>
                                    <li>Avant la tenue de l'événement, un organisateur peut à tout moment demander un retrait des fonds disponibles depuis la section <strong>"Retrait"</strong> de son tableau de bord, en considérant un délai de traitement de 72h maximum.</li>
                                    
                                     <div style="background:#fff3cd;border:1px solid #ffc107;border-radius:10px;padding:0.6rem 0.75rem;font-size:0.82rem;color:#856404;margin-bottom:0.75rem;">
                                    <i class="bi bi-exclamation-triangle me-1"></i> <strong> Attention : </strong> À partir du moment où un retrait est validé avant la tenue de l'événement, l'organisateur ne pourra plus annuler cet événement. S'il tient à l'annuler en cas de force majeure, il devra assurer lui-même le remboursement des tickets à hauteur du montant retiré.
                                </div>
                                    <li>Le retrait minimal autorisé aux organisateurs varie conformément aux conditions de nos agrégateurs partenaires: <br> </li>
                                        - <strong>1 000 F CFA :</strong> Fedaday <br> 
                                        - <strong>50 000 F CFA :</strong>Kkiapay </li>
                                </ul>

                                <hr style="margin:0.75rem 0;">

                                <h6 style="color:var(--violet);font-weight:700;margin-bottom:0.5rem;">Les événements gratuits sont-ils vraiment gratuits ?</h6>
                                <p style="font-size:0.85rem;color:#495057;margin:0;">Oui, aucun frais ni aucune commission ne s'appliquent aux billets à 0 FCFA. La commission de 4 % ne concerne que les e-tickets payants ; l'organisateur choisit pour chaque événement qui la paie.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="aide-organiser">
                    <i class="bi bi-megaphone aide-organiser-icon"></i>
                    <h3 class="aide-organiser-title">Devenir Organisateur</h3>
                    <p class="aide-organiser-text" style="color:var(--accent);">Toute votre billetterie en un seul endroit.</p>
                    <div class="aide-organiser-grid">
                        <div class="aide-org-item">
                            <i class="bi bi-percent"></i>
                            <span>Commission e-ticket 4 % (vous, l'acheteur ou partagée)</span>
                        </div>
                        <div class="aide-org-item">
                            <i class="bi bi-phone"></i>
                            <span>Mobile / Espèces</span>
                        </div>
                        <div class="aide-org-item">
                            <i class="bi bi-ticket-perforated"></i>
                            <span>E-ticket / Physique</span>
                        </div>
                        <div class="aide-org-item">
                            <i class="bi bi-qr-code"></i>
                            <span>Scan QR Code</span>
                        </div>
                        <div class="aide-org-item">
                            <i class="bi bi-shop"></i>
                            <span>Vente terrain / POS</span>
                        </div>
                        <div class="aide-org-item">
                            <i class="bi bi-share"></i>
                            <span>Affiliation / Marketing</span>
                        </div>
                    </div>
                    <div class="aide-organiser-actions">
                        <a href="{{ route('inscriptions.organisateur') }}" class="aide-btn-primary aide-org-btn">
                            Créer un compte <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                        <a href="{{ route('login') }}" class="aide-btn-outline aide-org-btn aide-org-btn-clair">
                            Se connecter
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="text-center mt-5">
            <p style="color: #6c757d; margin-bottom: 0.75rem;">Vous n'avez pas trouvé la réponse à votre question ?</p>
            <a href="{{ route('contact') }}" class="aide-btn-outline">
                <i class="bi bi-envelope me-1"></i> Contactez-nous
            </a>
        </div>
    </div>
</section>

<style>
/* ===== HERO ===== */
.aide-hero {
    padding: 4rem 0 3rem;
    background: linear-gradient(160deg, #211C31 0%, #211C31 50%, #211C31 100%);
    position: relative;
    overflow: hidden;
}
.aide-hero-bg {
    position: absolute; inset: 0;
    pointer-events: none;
}
.aide-circle {
    position: absolute;
    border-radius: 50%;
    filter: blur(60px);
}
.aide-circle.c1 { width: 400px; height: 400px; background: #542680; top: -180px; left: -80px; opacity: 0.18; }
.aide-circle.c2 { width: 300px; height: 300px; background: #FED514; bottom: -100px; right: -60px; opacity: 0.12; }
.aide-circle.c3 { width: 150px; height: 150px; background: #9972B0; top: 20%; right: 30%; opacity: 0.06; }

.aide-hero-chip {
    display: inline-flex;
    padding: 0.35rem 1rem;
    background: rgba(178,224,214,0.12);
    border: 1px solid rgba(178,224,214,0.2);
    border-radius: 20px;
    color: #9972B0;
    font-size: 0.78rem;
    font-weight: 600;
    margin-bottom: 1rem;
}
.aide-hero-title {
    font-size: 2.6rem;
    font-weight: 800;
    color: #fff;
    margin: 0 0 0.75rem;
    line-height: 1.15;
}
.aide-hero-sub {
    font-size: 1.05rem;
    color: rgba(255,255,255,0.6);
    margin: 0;
}

/* ===== ÉTAPES ===== */
.aide-steps {
    padding: 4rem 0;
    background: #fff;
}
.aide-card {
    background: #fff;
    border-radius: 16px;
    padding: 2.5rem 1.5rem;
    border: 1px solid #f0edf2;
    transition: all 0.35s cubic-bezier(0.4,0,0.2,1);
    position: relative;
    overflow: hidden;
}
.aide-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: linear-gradient(90deg, #542680, #9972B0);
    opacity: 0;
    transition: opacity 0.3s;
}
.aide-card:hover::before { opacity: 1; }
.aide-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 16px 40px rgba(0,0,0,0.06);
    border-color: transparent;
}
.aide-card-icon {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
    position: relative;
    font-size: 2rem;
    transition: transform 0.3s;
}
.aide-card:hover .aide-card-icon { transform: scale(1.05); }
.aide-card-num {
    position: absolute;
    top: -4px;
    right: -4px;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: var(--violet);
    color: #fff;
    font-size: 0.8rem;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 8px rgba(0,0,0,0.12);
}
.aide-card-title {
    font-size: 1.05rem;
    font-weight: 700;
    color: #211C31;
    margin: 1rem 0 0.5rem;
}
.aide-card-text {
    font-size: 0.85rem;
    color: #6c757d;
    line-height: 1.6;
    margin: 0;
}
.aide-btn-primary {
    display: inline-flex;
    align-items: center;
    padding: 0.85rem 2.5rem;
    border-radius: 12px;
    background: linear-gradient(135deg, #542680, #9972B0);
    color: #fff;
    font-weight: 700;
    font-size: 1rem;
    text-decoration: none;
    box-shadow: 0 4px 20px rgba(123,63,160,0.35);
    transition: all 0.25s;
}
.aide-btn-primary:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 30px rgba(123,63,160,0.45);
    color: #fff;
}

/* ===== FAQ ===== */
.aide-faq {
    padding: 4rem 0;
    background: #f7f5f3;
}
.aide-faq-chip {
    display: inline-block;
    padding: 0.25rem 0.9rem;
    background: linear-gradient(135deg, rgba(123,63,160,0.1), rgba(123,63,160,0.05));
    border: 1px solid rgba(123,63,160,0.15);
    border-radius: 20px;
    color: #542680;
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 0.75rem;
}
.aide-faq-title {
    font-size: 1.8rem;
    font-weight: 800;
    color: #211C31;
    margin: 0 0 0.3rem;
}
.aide-faq-sub {
    font-size: 0.95rem;
    color: #6c757d;
    margin: 0;
}

.aide-accordion-item {
    border: none;
    margin-bottom: 0.75rem;
    border-radius: 12px !important;
    overflow: hidden;
    background: #fff;
    box-shadow: 0 1px 6px rgba(0,0,0,0.04);
    transition: box-shadow 0.2s;
}
.aide-accordion-item:hover {
    box-shadow: 0 4px 16px rgba(0,0,0,0.06);
}
.aide-accordion-item .accordion-button {
    padding: 1rem 1.25rem;
    font-weight: 600;
    font-size: 0.93rem;
    color: #211C31;
    background: #fff;
    box-shadow: none;
    border: none;
}
.aide-accordion-item .accordion-button:not(.collapsed) {
    color: var(--violet);
    background: rgba(135,66,139,0.04);
}
.aide-accordion-item .accordion-button:focus {
    box-shadow: none;
}
.aide-accordion-item .accordion-button::after {
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='%2387428b'%3e%3cpath fill-rule='evenodd' d='M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z'/%3e%3c/svg%3e");
}
.aide-accordion-item .accordion-body {
    padding: 0 1.25rem 1rem;
    color: #6c757d;
    font-size: 0.9rem;
    line-height: 1.7;
}
.aide-btn-outline {
    display: inline-flex;
    align-items: center;
    padding: 0.65rem 1.8rem;
    border-radius: 10px;
    border: 2px solid rgba(109,53,112,0.3);
    color: #542680;
    font-weight: 600;
    font-size: 0.9rem;
    text-decoration: none;
    transition: all 0.2s;
}
.aide-btn-outline:hover {
    background: rgba(109,53,112,0.06);
    border-color: #542680;
}

/* ===== Devenir organisateur ===== */
.aide-organiser {
    background: linear-gradient(160deg, #211C31 0%, #211C31 100%);
    border-radius: 18px;
    padding: 2rem 1.5rem;
    text-align: center;
    position: relative;
    overflow: hidden;
}
.aide-organiser::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: linear-gradient(90deg, #542680, #9972B0);
}
.aide-organiser-icon {
    font-size: 2.5rem;
    color: rgba(178,224,214,0.15);
    display: block;
    margin-bottom: 0.5rem;
}
.aide-organiser-title {
    font-size: 1.2rem;
    font-weight: 800;
    color: #fff;
    margin: 0 0 0.3rem;
}
.aide-organiser-text {
    color: rgba(255,255,255,0.55);
    font-size: 0.82rem;
    margin: 0 0 1.25rem;
}
.aide-organiser-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.5rem;
    margin-bottom: 1.5rem;
}
.aide-org-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.6rem 0.75rem;
    background: rgba(255,255,255,0.05);
    border-radius: 10px;
    border: 1px solid rgba(255,255,255,0.06);
    font-size: 0.78rem;
    color: rgba(255,255,255,0.8);
    font-weight: 500;
    transition: all 0.2s;
}
.aide-org-item:hover {
    background: rgba(255,255,255,0.08);
    border-color: rgba(178,224,214,0.15);
}
.aide-org-item i {
    font-size: 1rem;
    color: #9972B0;
    flex-shrink: 0;
}
.aide-organiser-actions {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    flex-wrap: wrap;
}
/* « Créer un compte » et « Se connecter » : exactement la même taille */
.aide-org-btn {
    width: 200px; max-width: 100%; justify-content: center;
    padding: 0.65rem 1rem; font-size: 0.85rem; font-weight: 700;
    border-width: 2px; border-style: solid; border-color: transparent;
}
.aide-org-btn-clair { color: #fff; border-color: rgba(255,255,255,0.35); }
.aide-org-btn-clair:hover { color: #fff; border-color: #fff; background: rgba(255,255,255,0.08); }

/* Grands titres de la page : même police et même taille partout ;
   « Comment ça marche ? » tient sur une ligne, même sur téléphone */
.aide-hero-title, .aide-faq-title {
    font-family: 'Neometric', 'Poppins', sans-serif !important;
    font-weight: 800 !important;
    letter-spacing: -0.03em;
    font-size: clamp(1.35rem, 7vw, 2.4rem) !important;
    line-height: 1.15;
}
.aide-hero-title { white-space: nowrap; }
</style>
@endsection
