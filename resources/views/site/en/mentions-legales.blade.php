@extends('layouts.public')

@section('title', 'Legal notice — PaxEvent')
@section('description', 'Read the legal notice of PaxEvent, an online ticketing platform in Benin.')

@section('content')
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-7">
                <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                    <div class="card-body p-4 p-md-5">
                        <h4 class="fw-bold mb-4" style="color: var(--violet);">
                            <i class="bi bi-info-circle me-2"></i>Legal notice
                        </h4>
                        <p class="text-muted" style="font-size: 0.85rem;">Last updated: July 2026</p>

                        <div class="card border-0 bg-light shadow-none mb-4">
                            <div class="card-body py-3">
                                <div class="fw-semibold mb-2" style="font-size: 0.85rem; color: var(--violet);">
                                    <i class="bi bi-journal-text me-1"></i>Legal pages
                                </div>
                                <div class="d-flex flex-wrap gap-2" style="font-size: 0.8rem;">
                                    <a href="{{ route('cgv') }}" class="badge text-decoration-none" style="background:rgba(84,38,128,.08);color:#542680;border:1px solid rgba(84,38,128,.2);">Terms of sale</a>
                                    <a href="{{ route('confidentialite') }}" class="badge text-decoration-none" style="background:rgba(84,38,128,.08);color:#542680;border:1px solid rgba(84,38,128,.2);">Privacy policy</a>
                                    <a href="{{ route('mentions-legales') }}" class="badge text-decoration-none fw-semibold" style="background:var(--violet);color:#fff;">Legal notice</a>
                                    <a href="{{ route('cgu') }}" class="badge text-decoration-none" style="background:rgba(84,38,128,.08);color:#542680;border:1px solid rgba(84,38,128,.2);">Terms of use</a>
                                    <a href="{{ route('politique-remboursement') }}" class="badge text-decoration-none" style="background:rgba(84,38,128,.08);color:#542680;border:1px solid rgba(84,38,128,.2);">Refund policy</a>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4" style="font-size: 0.9rem; line-height: 1.7;">
                            <p>In accordance with Law No. 2017-20 on the Digital Code of the Republic of Benin, users of the PaxEvent platform are informed of the identity of the parties involved in creating and running it:</p>

                            <h6 class="fw-bold mt-4 mb-2">1. Platform publisher</h6>
                            <ul class="list-unstyled">
                                <li><strong>Brand:</strong> PaxEvent</li>
                                <li><strong>Company name:</strong> Noctam Communication</li>
                                <li><strong>RCCM No.:</strong> RB/PNO 20 A 13348</li>
                                <li><strong>Registered office:</strong> Oganla Atakpamè (Porto-Novo, Benin)</li>
                                <li><strong>Email:</strong> <a href="mailto:contact@paxevent.com">contact@paxevent.com</a></li>
                                <li><strong>Phone:</strong> +229 0162836629</li>
                            </ul>

                            <h6 class="fw-bold mt-4 mb-2">2. Hosting</h6>
                            <p>The platform is hosted on the servers of its technical provider in France.</p>

                            <h6 class="fw-bold mt-4 mb-2">3. Intellectual property</h6>
                            <p><strong>Exclusive rights:</strong> The website www.paxevent.com, the app and their content belong exclusively to PaxEvent and are protected by copyright in Benin. Any unauthorized modification or distribution of these elements is strictly prohibited and may lead to legal action.</p>
                            <p><strong>Publications:</strong> Event organizers must hold the rights to the content (photos, links, brands…) they publish on the platform.</p>

                            <h6 class="fw-bold mt-4 mb-2">4. Data protection</h6>
                            <p><strong>Privacy:</strong> Personal data collected is encrypted and used exclusively to generate e-tickets and manage access, in accordance with data protection regulations in Benin.</p>
                            <p><strong>Payment security:</strong> No banking data is stored. Payments are secured by PCI DSS-certified partner aggregators (FedaPay, KKiaPay).</p>
                            <p><strong>Cookies:</strong> The website www.paxevent.com uses cookies for authentication (required), personalization and statistics. To learn more, see our <a href="{{ route('confidentialite') }}">Cookie Policy</a>.</p>

                            <h6 class="fw-bold mt-4 mb-2">5. Liability</h6>
                            <ul>
                                <li>PaxEvent is a technical ticketing intermediary between organizers and attendees.</li>
                                <li>PaxEvent is not responsible for the content of events and accepts no liability for the content of hyperlinks or the use of third-party sites it links to.</li>
                                <li>PaxEvent is not responsible for event delays, cancellations or changes.</li>
                                <li>PaxEvent's liability is limited to technical malfunctions of the platform.</li>
                                <li>PaxEvent cannot be held liable for damage resulting from improper or malicious use of the platform, or for disputes related to the organization of the event itself.</li>
                                <li>Users agree to indemnify PaxEvent against any claim, cost or judgment resulting from their breach of these terms.</li>
                            </ul>
                        </div>

                        <a href="{{ route('accueil') }}" class="btn btn-violet" style="border-radius: 8px;">
                            <i class="bi bi-arrow-left me-1"></i> Back to home
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection