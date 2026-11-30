@extends('layouts.public')

@section('title', 'Privacy policy — PaxEvent')
@section('description', 'Learn how PaxEvent protects your personal data and respects your privacy.')

@section('content')
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-7">
                <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                    <div class="card-body p-4 p-md-5">
                        <h4 class="fw-bold mb-4" style="color: var(--violet);">
                            <i class="bi bi-shield-lock me-2"></i>Privacy policy
                        </h4>

                        <div class="card border-0 bg-light shadow-none mb-4">
                            <div class="card-body py-3">
                                <div class="fw-semibold mb-2" style="font-size: 0.85rem; color: var(--violet);">
                                    <i class="bi bi-journal-text me-1"></i>Legal pages
                                </div>
                                <div class="d-flex flex-wrap gap-2" style="font-size: 0.8rem;">
                                    <a href="{{ route('cgv') }}" class="badge text-decoration-none" style="background:rgba(84,38,128,.08);color:#542680;border:1px solid rgba(84,38,128,.2);">Terms of sale</a>
                                    <a href="{{ route('confidentialite') }}" class="badge text-decoration-none fw-semibold" style="background:var(--violet);color:#fff;">Privacy policy</a>
                                    <a href="{{ route('mentions-legales') }}" class="badge text-decoration-none" style="background:rgba(84,38,128,.08);color:#542680;border:1px solid rgba(84,38,128,.2);">Legal notice</a>
                                    <a href="{{ route('cgu') }}" class="badge text-decoration-none" style="background:rgba(84,38,128,.08);color:#542680;border:1px solid rgba(84,38,128,.2);">Terms of use</a>
                                    <a href="{{ route('politique-remboursement') }}" class="badge text-decoration-none" style="background:rgba(84,38,128,.08);color:#542680;border:1px solid rgba(84,38,128,.2);">Refund policy</a>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4" style="font-size: 0.9rem; line-height: 1.7;">
                            <h6 class="fw-bold mt-4 mb-2">Data management</h6>

                            <h6 class="fw-bold mt-4 mb-2">1. Data collection</h6>
                            <p>When you use the platform, PaxEvent collects two types of personal data:</p>
                            <ul>
                                <li>The Buyer's email address and name, to send the e-ticket.</li>
                                <li>The Mobile Money phone number, when the payment is started through FedaPay or Kkiapay.</li>
                            </ul>

                            <h6 class="fw-bold mt-4 mb-2">2. Specific handling of Mobile Money numbers</h6>
                            <p>The security of your financial data is our top priority:</p>
                            <ul>
                                <li><strong>No storage of banking data:</strong> Mobile Money numbers entered at payment are processed directly by the secure servers of our partner aggregator FedaPay or Kkiapay. PaxEvent never stores your secret validation codes (PIN codes).</li>
                                <li><strong>Strict purpose:</strong> The Mobile Money phone number is used solely to send the debit request to your operator (MTN, Moov, Wave) and, where applicable, to automatically refund the funds if the Organizer cancels the event.</li>
                                <li><strong>No resale:</strong> In accordance with the rules of Benin's Personal Data Protection Authority (APDP), these numbers are never sold, rented or transferred to advertising agencies or unauthorized third parties.</li>
                            </ul>

                            <h6 class="fw-bold mt-4 mb-2">3. User rights</h6>
                            <p>In accordance with the Digital Code, every user has the right to access, correct, object to and delete their personal data. These rights can be exercised by writing directly to: <a href="mailto:contact@paxevent.com">contact@paxevent.com</a>.</p>

                            <hr class="my-4">

                            <h6 class="fw-bold mt-4 mb-2">Cookie management</h6>

                            <h6 class="fw-bold mt-4 mb-2">1. What is a cookie?</h6>
                            <p>A cookie is a small text file stored by your browser on your computer or smartphone when you visit our site. It lets us run the ticketing service and analyze site traffic.</p>

                            <h6 class="fw-bold mt-4 mb-2">2. Which cookies do we use and why?</h6>
                            <p>We sort our cookies into three distinct categories:</p>
                            <ul>
                                <li><strong>Technical cookies (strictly necessary):</strong><br>
                                    <strong>Purpose:</strong> They are essential to book your seats, keep you logged in and remember the tickets in your cart during checkout.<br>
                                    <strong>Consent:</strong> Not subject to your consent, as the site cannot work without them.
                                </li>
                                <li><strong>Analytics cookies (audience measurement):</strong><br>
                                    <strong>Purpose:</strong> They help us understand how users browse PaxEvent (most visited pages, time spent) to improve the buying experience and provide anonymous statistics to event organizers.<br>
                                    <strong>Consent:</strong> Subject to your prior consent.
                                </li>
                                <li><strong>Marketing and social media cookies (Meta, TikTok, Google pixels):</strong><br>
                                    <strong>Purpose:</strong> They let our event organizer partners show you targeted, relevant ads on social networks (Facebook, Instagram, TikTok) based on the events you viewed on PaxEvent.<br>
                                    <strong>Consent:</strong> Strictly subject to your prior consent. No tracking is enabled without your explicit action.
                                </li>
                            </ul>

                            <h6 class="fw-bold mt-4 mb-2">3. How to manage your consent</h6>
                            <p>In accordance with the guidelines of Benin's Personal Data Protection Authority (APDP):</p>
                            <ul>
                                <li>On your first visit to PaxEvent, our cookie manager explicitly asks for your preferences.</li>
                                <li><strong>Nothing is set by default:</strong> Until you click "Accept all" or customize your choices, no marketing or analytics cookie is set.</li>
                                <li>You can change your choices or withdraw your consent at any time by clicking the small floating cookie icon at the bottom right of your screen.</li>
                            </ul>

                            <h6 class="fw-bold mt-4 mb-2">4. Retention period</h6>
                            <p>Advertising and audience-measurement cookies have a limited lifespan on your device and automatically expire after a maximum of 13 months.</p>

                            <h6 class="fw-bold mt-4 mb-2">5. Contact</h6>
                            <p>For any question about how we manage cookies and protect your personal data on PaxEvent, you can contact our team at: <a href="mailto:contact@paxevent.com">contact@paxevent.com</a>.</p>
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