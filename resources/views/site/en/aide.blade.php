@extends('layouts.public')

@section('title', 'How it works — PaxEvent')
@section('description', 'Learn how PaxEvent works: buying a ticket, creating an event and more. A step-by-step guide.')
@section('og_title', 'How it works — PaxEvent')
@section('og_description', 'Learn how to use PaxEvent to buy and sell event tickets online.')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('accueil') }}">Home</a></li>
    <li class="breadcrumb-item active" aria-current="page">How it works</li>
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
                <span class="aide-hero-chip">USER GUIDE</span>
                <h1 class="aide-hero-title">How does it work?</h1>
                <p class="aide-hero-sub" style="color:var(--accent);">4 simple steps to get your tickets fast!</p>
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
                    <h5 class="aide-card-title">Choose the event</h5>
                    <p class="aide-card-text">Browse our selection of events and filter by date, category or venue to find the right one for you.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="aide-card text-center h-100">
                    <div class="aide-card-icon" style="background: linear-gradient(135deg, rgba(254,213,20,0.12), rgba(254,213,20,0.04));">
                        <span class="aide-card-num" style="background: var(--violet);">2</span>
                        <i class="bi bi-pencil-square" style="color: var(--violet);"></i>
                    </div>
                    <h5 class="aide-card-title">Enter your details</h5>
                    <p class="aide-card-text">Select the ticket type and quantity you want, enter your contact details and apply a promo code if you have one.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="aide-card text-center h-100">
                    <div class="aide-card-icon" style="background: linear-gradient(135deg, rgba(52,152,219,0.12), rgba(52,152,219,0.04));">
                        <span class="aide-card-num" style="background: var(--violet);">3</span>
                        <i class="bi bi-shield-check" style="color: var(--violet);"></i>
                    </div>
                    <h5 class="aide-card-title">Pay securely</h5>
                    <p class="aide-card-text">Pay with Mobile Money or bank card through secure gateways (FedaPay, KkiaPay).</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="aide-card text-center h-100">
                    <div class="aide-card-icon" style="background: linear-gradient(135deg, rgba(84,38,128,0.12), rgba(84,38,128,0.04));">
                        <span class="aide-card-num" style="background: var(--violet);">4</span>
                        <i class="bi bi-envelope-check" style="color: var(--violet);"></i>
                    </div>
                    <h5 class="aide-card-title">Receive your e-ticket</h5>
                    <p class="aide-card-text">Instantly receive your PDF ticket by email and show the QR code at the entrance (printed or on your phone).</p>
                </div>
            </div>
        </div>

        <div class="text-center mt-5">
            <a href="{{ route('evenements.public') }}" class="aide-btn-primary">
                <i class="bi bi-calendar-event me-2"></i>Discover events
            </a>
        </div>
    </div>
</section>

<!-- FAQ Acheteur -->
<section class="aide-faq">
    <div class="container">
        <div class="text-center mb-4">
            <span class="aide-faq-chip">USER FAQ</span>
            <h2 class="aide-faq-title">Frequently asked questions</h2>
            <p class="aide-faq-sub">Everything you need to know before buying a ticket</p>
        </div>

        <div class="row g-5 justify-content-center">
            <div class="col-lg-7">
                <div class="accordion" id="faqAccordion">
                    <div class="aide-accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                <i class="bi bi-cart me-2" style="color: var(--violet);"></i>
                                How do I buy a ticket?
                            </button>
                        </h2>
                        <div id="faq1" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                <ol style="padding-left:1.2rem;margin:0;">
                                    <li>Choose your event.</li>
                                    <li>Select your ticket type, the quantity and enter your personal details.</li>
                                    <li>Click "Join" or "Buy".</li>
                                    <li>Pay for your ticket.</li>
                                    <li>Receive your e-ticket instantly.</li>
                                </ol>
                                <div style="margin-top:0.5rem;font-size:0.82rem;color:#856404;background:#fff3cd;border:1px solid #ffc107;border-radius:8px;padding:0.4rem 0.7rem;">
                                    <i class="bi bi-info-circle me-1"></i> Note: the number of tickets is limited to the seats left for the event
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="aide-accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                <i class="bi bi-wallet2 me-2" style="color: var(--violet);"></i>
                                How do I pay?
                            </button>
                        </h2>
                        <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                You can pay securely by:<br>
                                - <strong>Mobile Money</strong> (MTN MoMo, Moov Money, Celtiis Cash).<br>
                                - <strong>Bank card</strong> (Visa or Mastercard).
                            </div>
                        </div>
                    </div>

                    <div class="aide-accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                <i class="bi bi-search me-2" style="color: #3498db;"></i>
                                Where can I find my tickets after buying?
                            </button>
                        </h2>
                        <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                As soon as your payment is confirmed, you can get your tickets by:<br>
                                - <strong>Email</strong> (sent instantly).<br>
                                - <strong>Direct download</strong> from the purchase confirmation page.<br>
                                - <strong>SMS or WhatsApp</strong> (the ticket code).
                            </div>
                        </div>
                    </div>

                    <div class="aide-accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">
                                <i class="bi bi-ticket-perforated me-2" style="color: #9972B0;"></i>
                                How do I recover lost or missing tickets?
                            </button>
                        </h2>
                        <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                <ol style="padding-left:1.2rem;margin:0;">
                                    <li>Go to the <strong>"Retrieve my ticket"</strong> page.</li>
                                    <li>Enter your email and the transaction ID (10 digits).</li>
                                    <li>Download your tickets as PDF.</li>
                                </ol>
                            </div>
                        </div>
                    </div>

                    <div class="aide-accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq5">
                                <i class="bi bi-arrow-counterclockwise me-2" style="color: #3498db;"></i>
                                Can I get a refund?
                            </button>
                        </h2>
                        <div id="faq5" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                No, tickets are non-refundable, except in the exceptional case where the event is cancelled by the organizer. Depending on the cancellation case, buyers will be refunded 95% of the ticket price, either directly by PaxEvent or by the organizer. For any claim or problem, you can contact PaxEvent customer service or reach out directly to the event organizer.
                            </div>
                        </div>
                    </div>

                    <div class="aide-accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq6">
                                <i class="bi bi-mortarboard me-2" style="color: #9972B0;"></i>
                                How do promo codes work?
                            </button>
                        </h2>
                        <div id="faq6" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                Enter the code provided by the organizer when you buy to apply the discount. Each code is <strong>unique</strong>, valid for one specific ticket type and can be used only once.
                            </div>
                        </div>
                    </div>

                    <div class="aide-accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq7">
                                <i class="bi bi-shield-lock me-2" style="color: var(--violet);"></i>
                                Is my data protected?
                            </button>
                        </h2>
                        <div id="faq7" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                Your personal data is encrypted and only used to generate your tickets. No banking information is stored, and transaction security is guaranteed by PCI DSS-certified partner aggregators.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="aide-organiser">
                    <i class="bi bi-cart-check aide-organiser-icon"></i>
                    <h3 class="aide-organiser-title">Buy your tickets online</h3>
                    <p class="aide-organiser-text" style="color:var(--accent);">Get your tickets in under a minute</p>
                    <div class="aide-organiser-grid">
                        <div class="aide-org-item">
                            <i class="bi bi-ticket-perforated"></i>
                            <span>E-Ticket</span>
                        </div>
                        <div class="aide-org-item">
                            <i class="bi bi-phone"></i>
                            <span>Mobile payment</span>
                        </div>
                        <div class="aide-org-item">
                            <i class="bi bi-lightning"></i>
                            <span>Speed</span>
                        </div>
                        <div class="aide-org-item">
                            <i class="bi bi-shield-check"></i>
                            <span>Security</span>
                        </div>
                    </div>
                    <div class="aide-organiser-actions">
                        <a href="{{ route('evenements.public') }}" class="aide-btn-primary" style="font-size:0.85rem; padding:0.65rem 1.5rem;">
                            Buy a ticket <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                        <a href="{{ route('tickets.recuperer') }}" class="aide-btn-outline" style="font-size:0.82rem; padding:0.6rem 1.2rem;">
                            Retrieve a ticket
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
                <span class="aide-faq-chip" style="background:rgba(178,224,214,0.12);border-color:rgba(178,224,214,0.2);color:#9972B0;">ORGANIZER GUIDE</span>
                <h1 class="aide-hero-title" style="font-size:2rem;">How does it work?</h1>
                <p class="aide-hero-sub" style="color:var(--accent);">3 steps to sell your tickets with ease</p>
            </div>
        </div>

        <div class="row g-4 mt-4">
            <div class="col-md-4">
                <div class="aide-card text-center h-100" style="padding:2rem 1.25rem;">
                    <div class="aide-card-icon" style="width:70px;height:70px;font-size:1.5rem;background:linear-gradient(135deg,rgba(84,38,128,0.12),rgba(84,38,128,0.04));">
                        <span class="aide-card-num" style="width:26px;height:26px;font-size:0.75rem;">1</span>
                        <i class="bi bi-person-plus" style="color:var(--violet);"></i>
                    </div>
                    <h5 class="aide-card-title" style="font-size:1rem;">Create your account</h5>
                    <p class="aide-card-text">To get started, enter your email address or use your Google account, then fill in your personal details to complete sign-up.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="aide-card text-center h-100" style="padding:2rem 1.25rem;">
                    <div class="aide-card-icon" style="width:70px;height:70px;font-size:1.5rem;background:linear-gradient(135deg,rgba(254,213,20,0.12),rgba(254,213,20,0.04));">
                        <span class="aide-card-num" style="width:26px;height:26px;font-size:0.75rem;background:var(--violet);">2</span>
                        <i class="bi bi-file-earmark-text" style="color:var(--violet);"></i>
                    </div>
                    <h5 class="aide-card-title" style="font-size:1rem;">Submit your organizer profile</h5>
                    <p class="aide-card-text">In your dashboard, complete your profile details (individual, university, company), upload your supporting documents (CIP/IFU/RCCM/NGO receipt) and wait up to 2 hours for the team's approval.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="aide-card text-center h-100" style="padding:2rem 1.25rem;">
                    <div class="aide-card-icon" style="width:70px;height:70px;font-size:1.5rem;background:linear-gradient(135deg,rgba(52,152,219,0.12),rgba(52,152,219,0.04));">
                        <span class="aide-card-num" style="width:26px;height:26px;font-size:0.75rem;background:var(--violet);">3</span>
                        <i class="bi bi-megaphone" style="color:var(--violet);"></i>
                    </div>
                    <h5 class="aide-card-title" style="font-size:1rem;">Publish your events</h5>
                    <p class="aide-card-text">Freely publish your public events (festivals, concerts, conferences, parties, galas, etc.).</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FAQ Organisateur -->
<section class="aide-faq">
    <div class="container">
        <div class="text-center mb-4">
            <span class="aide-faq-chip">ORGANIZER FAQ</span>
            <h2 class="aide-faq-title">Frequently asked questions</h2>
            <p class="aide-faq-sub">Everything you need to know to become an organizer</p>
        </div>

        <div class="row g-5 justify-content-center">
            <div class="col-lg-7">
                <div class="accordion" id="orgFaqAccordion">
                    <div class="aide-accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#orgFaq1">
                                <i class="bi bi-person-check me-2" style="color: var(--violet);"></i>
                                How do I become an organizer?
                            </button>
                        </h2>
                        <div id="orgFaq1" class="accordion-collapse collapse" data-bs-parent="#orgFaqAccordion">
                            <div class="accordion-body">
                                <ol style="padding-left:1.2rem;margin:0;">
                                    <li>Click the <strong>"Become an organizer"</strong> or <strong>"Log in"</strong> button to create an account.</li>
                                    <li>Complete and submit your profile from your dashboard.</li>
                                    <li>Wait up to 2 hours for our team to approve your profile.</li>
                                    <li>Log in again and start publishing your events.</li>
                                </ol>
                            </div>
                        </div>
                    </div>

                    <div class="aide-accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#orgFaq2">
                                <i class="bi bi-pencil-square me-2" style="color: var(--violet);"></i>
                                How do I create an event?
                            </button>
                        </h2>
                        <div id="orgFaq2" class="accordion-collapse collapse" data-bs-parent="#orgFaqAccordion">
                            <div class="accordion-body">
                                <ol style="padding-left:1.2rem;margin:0;">
                                    <li>Log in to your dashboard.</li>
                                    <li>Click <strong>"Create an event"</strong> or the <strong>"+"</strong> button.</li>
                                    <li>Enter the name, description, date and venue, then add an attractive cover image.</li>
                                    <li>Set your ticket types (free/paid, standard/VIP, internal/external, etc.).</li>
                                    <li>For a paid event, choose who pays the PaxEvent fee (4%): you, the buyer, or both.</li>
                                    <li>Publish your event.</li>
                                </ol>
                            </div>
                        </div>
                    </div>

                    <div class="aide-accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#orgFaq3">
                                <i class="bi bi-people me-2" style="color: var(--violet);"></i>
                                Can I assign roles to my team members?
                            </button>
                        </h2>
                        <div id="orgFaq3" class="accordion-collapse collapse" data-bs-parent="#orgFaqAccordion">
                            <div class="accordion-body">
                                Yes. You can create up to two (02) agent accounts for free to help you on event day. Two distinct roles are available:<br><br>
                                <i class="bi bi-phone" style="color:var(--violet);"></i> <strong>Scan agent</strong>: checks and validates QR codes at the entrance.<br>
                                <i class="bi bi-cash-coin" style="color:var(--violet);"></i> <strong>Sales agent</strong>: handles physical ticketing and on-site sales.<br><br>
                                <div style="background:#fff3cd;border:1px solid #ffc107;border-radius:10px;padding:0.6rem 0.75rem;font-size:0.82rem;color:#856404;">
                                    <i class="bi bi-exclamation-triangle me-1"></i> Beyond 2 agents (scan and sales), this option is charged.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="aide-accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#orgFaq4">
                                <i class="bi bi-person-plus me-2" style="color: #9972B0;"></i>
                                How do I create a scan or sales agent?
                            </button>
                        </h2>
                        <div id="orgFaq4" class="accordion-collapse collapse" data-bs-parent="#orgFaqAccordion">
                            <div class="accordion-body">
                                <p style="margin:0 0 0.75rem;">In your dashboard, go to the <strong>"Scan or sales agent"</strong> section and fill in the form.</p>
                                <p style="margin:0 0 0.75rem;">The agent immediately receives an email with the login details for their space (link, password, access code).</p>
                                <p style="margin:0 0 0.75rem;">To start, the agent clicks the link received and enters their details.</p>
                                <div style="background:#fff3cd;border:1px solid #ffc107;border-radius:10px;padding:0.6rem 0.75rem;font-size:0.82rem;color:#856404;">
                                    <i class="bi bi-exclamation-triangle me-1"></i> Important rule: agents cannot combine assignments. Each agent is assigned to a single event and a single role.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="aide-accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#orgFaq5">
                                <i class="bi bi-qr-code me-2" style="color: var(--violet);"></i>
                                How do I scan tickets?
                            </button>
                        </h2>
                        <div id="orgFaq5" class="accordion-collapse collapse" data-bs-parent="#orgFaqAccordion">
                            <div class="accordion-body">
                                <strong>As an organizer:</strong><br>
                                <ol style="padding-left:1.2rem;margin:0 0 0.75rem;">
                                    <li>Log in on your smartphone and open the <strong>"QR scan"</strong> section.</li>
                                    <li>Allow camera access and point it at the ticket to scan the QR code, or enter the ticket code manually.</li>
                                    <li>The system checks and validates the entry automatically.</li>
                                </ol>
                                <div style="background:#fff3cd;border:1px solid #ffc107;border-radius:10px;padding:0.6rem 0.75rem;font-size:0.82rem;color:#856404;margin-bottom:0.75rem;">
                                    <i class="bi bi-exclamation-triangle me-1"></i> Important: you can only scan tickets for your own events.
                                </div>
                                <strong>As a scan agent:</strong><br>
                                <ol style="padding-left:1.2rem;margin:0;">
                                    <li>Log in to your agent space on your smartphone with the credentials provided by the organizer.</li>
                                    <li>Allow camera access and point it at the ticket to scan the QR code, or enter the ticket code manually.</li>
                                </ol>
                            </div>
                        </div>
                    </div>

                    <div class="aide-accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#orgFaq6">
                                <i class="bi bi-cash-coin me-2" style="color: var(--violet);"></i>
                                How do I sell tickets manually?
                            </button>
                        </h2>
                        <div id="orgFaq6" class="accordion-collapse collapse" data-bs-parent="#orgFaqAccordion">
                            <div class="accordion-body">
                                <strong>As an organizer:</strong><br>
                                <ol style="padding-left:1.2rem;margin:0 0 0.75rem;">
                                    <li>Log in to your dashboard and go to the <strong>"Manual sale"</strong> section.</li>
                                    <li>Select the event and fill in the buyer's details.</li>
                                    <li>Choose the buyer's payment method (cash or mobile money).</li>
                                    <li>Check the summary, collect the payment and click "Save the sale".</li>
                                    <li>The buyer instantly receives their e-ticket by email.</li>
                                </ol>
                                <strong>As a sales agent:</strong><br>
                                <ol style="padding-left:1.2rem;margin:0;">
                                    <li>Log in to your agent space with the credentials provided by the organizer.</li>
                                    <li>Then follow the same steps as the organizer.</li>
                                </ol>
                            </div>
                        </div>
                    </div>

                    <div class="aide-accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#orgFaq7">
                                <i class="bi bi-qr-code me-2" style="color: #9972B0;"></i>
                                How do I sell physical tickets?
                            </button>
                        </h2>
                        <div id="orgFaq7" class="accordion-collapse collapse" data-bs-parent="#orgFaqAccordion">
                            <div class="accordion-body">
                                <ol style="padding-left:1.2rem;margin:0 0 0.75rem;">
                                    <li>Go to the <strong>"Physical sale"</strong> section of your dashboard and click <strong>"Request QR codes"</strong>. The PaxEvent team then generates a batch of physical tickets (unique <strong>PAX-XXXXX</strong> codes).</li>
                                    <li>As soon as the batch is delivered, you receive an <strong>email</strong> and a <strong>notification</strong> in your space.</li>
                                    <li>Download the <strong>QR code PDF sheet</strong> from the "Physical sale" section (limited to 3 downloads).</li>
                                    <li>Print and cut out the tickets, then sell them at the box office on event day.</li>
                                    <li>On the day, scan each ticket's QR code at the entrance just like an online ticket.</li>
                                </ol>
                                <div style="background:#fff3cd;border:1px solid #ffc107;border-radius:10px;padding:0.6rem 0.75rem;font-size:0.82rem;color:#856404;">
                                    <i class="bi bi-exclamation-triangle me-1"></i> Physical tickets don't count toward your event's capacity. A cancelled ticket (printing error) is blocked at scan. The related commission is tracked separately.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="aide-accordion-item" style="border-left:3px solid var(--violet);">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#orgFaq8">
                                <i class="bi bi-currency-dollar me-2" style="color: #542680;"></i>
                                <strong>Payments and commissions</strong>
                            </button>
                        </h2>
                        <div id="orgFaq8" class="accordion-collapse collapse" data-bs-parent="#orgFaqAccordion">
                            <div class="accordion-body">
                                <h6 style="color:var(--violet);font-weight:700;margin-bottom:0.5rem;">What are PaxEvent's fees?</h6>
                                <ul style="padding-left:1.2rem;margin:0 0 1rem;">
                                    <li>Accessing an event on paxevent.com is <strong>free</strong>.</li>
                                    <li>Publishing an event on paxevent.com is <strong>completely free</strong>.</li>
                                    <li>A <strong>4%</strong> commission is charged on each paid ticket. When creating the event, you choose who pays it: you, the buyer, or both. For a 1,000 FCFA ticket: if you pay it, the buyer pays 1,000 FCFA and you receive 960 FCFA; if you split it equally, they pay 1,020 FCFA and you receive 980 FCFA; if the buyer pays it, they pay 1,040 FCFA and you receive 1,000 FCFA. This choice is locked from the first sale. On manual cash sales, the commission is always yours to pay.</li>
                                    <li>PaxEvent charges no commission on free events, although the number of free tickets per event may be limited.</li>
                                    <li>PaxEvent charges on request for the following additional services:<br>
                                        - creating more than 2 agent accounts (scan and sales)<br>
                                        - targeted marketing campaigns (promotional SMS, WhatsApp and emails)<br>
                                        - buying on-site manual sales terminals.</li>
                                </ul>
                                <div style="background:#fff3cd;border:1px solid #ffc107;border-radius:10px;padding:0.6rem 0.75rem;font-size:0.82rem;color:#856404;margin-bottom:0.75rem;">
                                    <i class="bi bi-exclamation-triangle me-1"></i> Organizers can follow all figures in real time from their dashboard.
                                </div>

                                <hr style="margin:0.75rem 0;">

                                <h6 style="color:var(--violet);font-weight:700;margin-bottom:0.5rem;">When and how can I withdraw my earnings?</h6>
                                <ul style="padding-left:1.2rem;margin:0 0 1rem;">
                                    <li>Earnings are mainly paid to the organizer <strong>0 to 72 hours after the event</strong>.</li>
                                    <li>Before the event, an organizer can request a withdrawal of available funds at any time from the <strong>"Withdrawal"</strong> section of their dashboard, with a processing time of up to 72 hours.</li>
                                    
                                     <div style="background:#fff3cd;border:1px solid #ffc107;border-radius:10px;padding:0.6rem 0.75rem;font-size:0.82rem;color:#856404;margin-bottom:0.75rem;">
                                    <i class="bi bi-exclamation-triangle me-1"></i> <strong> Warning: </strong> once a withdrawal is approved before the event, the organizer can no longer cancel it. If they must cancel due to force majeure, they will have to refund the tickets themselves up to the amount withdrawn.
                                </div>
                                    <li>The minimum withdrawal for organizers depends on our partner aggregators' terms: <br> </li>
                                        - <strong>1 000 F CFA :</strong> Fedaday <br> 
                                        - <strong>50 000 F CFA :</strong>Kkiapay </li>
                                </ul>

                                <hr style="margin:0.75rem 0;">

                                <h6 style="color:var(--violet);font-weight:700;margin-bottom:0.5rem;">Are free events really free?</h6>
                                <p style="font-size:0.85rem;color:#495057;margin:0;">Yes, no fees or commissions apply to 0 FCFA tickets. The 4% commission only applies to paid e-tickets; the organizer chooses who pays it for each event.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="aide-organiser">
                    <i class="bi bi-megaphone aide-organiser-icon"></i>
                    <h3 class="aide-organiser-title">Become an organizer</h3>
                    <p class="aide-organiser-text" style="color:var(--accent);">Create, sell and manage your events with ease.</p>
                    <div class="aide-organiser-grid">
                        <div class="aide-org-item">
                            <i class="bi bi-percent"></i>
                            <span>4% e-ticket commission (you, the buyer or shared)</span>
                        </div>
                        <div class="aide-org-item">
                            <i class="bi bi-phone"></i>
                            <span>Mobile payment</span>
                        </div>
                        <div class="aide-org-item">
                            <i class="bi bi-qr-code"></i>
                            <span>Scan QR Code</span>
                        </div>
                        <div class="aide-org-item">
                            <i class="bi bi-graph-up"></i>
                            <span>Statistics &amp; marketing</span>
                        </div>
                    </div>
                    <div class="aide-organiser-actions">
                        <a href="{{ route('inscriptions.organisateur') }}" class="aide-btn-primary" style="font-size:0.85rem; padding:0.65rem 1.5rem;">
                            Create an account <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                        <a href="{{ route('login') }}" class="aide-btn-outline" style="font-size:0.82rem; padding:0.6rem 1.2rem;">
                            Log in
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="text-center mt-5">
            <p style="color: #6c757d; margin-bottom: 0.75rem;">Didn't find the answer to your question?</p>
            <a href="{{ route('contact') }}" class="aide-btn-outline">
                <i class="bi bi-envelope me-1"></i> Contact us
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

@media (max-width: 767px) {
    .aide-hero-title { font-size: 1.8rem; }
}
</style>
@endsection
