@extends('layouts.public')

@section('title', 'Refund policy — PaxEvent')
@section('description', 'Read the PaxEvent refund policy for event tickets.')

@section('content')
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-7">
                <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                    <div class="card-body p-4 p-md-5">
                        <h4 class="fw-bold mb-4" style="color: var(--violet);">
                            <i class="bi bi-arrow-counterclockwise me-2"></i>Refund policy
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
                                    <a href="{{ route('mentions-legales') }}" class="badge text-decoration-none" style="background:rgba(84,38,128,.08);color:#542680;border:1px solid rgba(84,38,128,.2);">Legal notice</a>
                                    <a href="{{ route('cgu') }}" class="badge text-decoration-none" style="background:rgba(84,38,128,.08);color:#542680;border:1px solid rgba(84,38,128,.2);">Terms of use</a>
                                    <a href="{{ route('politique-remboursement') }}" class="badge text-decoration-none fw-semibold" style="background:var(--violet);color:#fff;">Refund policy</a>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4" style="font-size: 0.9rem; line-height: 1.7;">
                            <h6 class="fw-bold mt-4 mb-2">1. Cancellation by the organizer</h6>
                            <p>If an event is permanently cancelled by the organizer:</p>
                            <ul>
                                <li>Attendees receive an automatic email notification.</li>
                                <li>The corresponding tickets are immediately invalidated.</li>
                                <li>The refund is credited to the original payment method (Mobile Money or bank card) within a minimum of 24 hours.</li>
                            </ul>

                            <h6 class="fw-bold mt-4 mb-2">2. Cancellation by the attendee</h6>
                            <p>In accordance with our terms of sale, purchased tickets cannot be exchanged, refunded or cancelled at the buyer's request or in case of no-show.</p>
                            <div class="alert" style="background:#fff5f5;border:1px solid #f5c6cb;color:#842029;border-radius:.5rem;font-size:.85rem;">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                <strong>Important:</strong> PaxEvent accepts no liability for input or typing errors made during purchase. Please check the event details carefully before confirming your payment.
                            </div>

                            <h6 class="fw-bold mt-4 mb-2">3. Free tickets</h6>
                            <p>If a free event is cancelled, the associated tickets are automatically cancelled. No compensation applies since no financial transaction took place.</p>

                            <h6 class="fw-bold mt-4 mb-2">4. Non-refundable transaction fees</h6>
                            <p>If a ticket is refunded, the service fees originally charged by our partner operators and aggregators (FedaPay and KkiaPay) remain payable by the buyer and are not returned. These technical fees follow the rates in force in Benin (around 1.5% depending on the payment solution). The 4% PaxEvent commission paid by the buyer when purchasing an e-ticket also remains with PaxEvent and is not refunded; it is never deducted from the organizer, except on manual cash sales where it is borne by them.</p>

                            <h6 class="fw-bold mt-4 mb-2">5. Special cases</h6>
                            <p>Any exceptional situation not covered by this policy (event postponement, major programme change, etc.) will be handled case by case in coordination with the organizer.</p>

                            <h6 class="fw-bold mt-4 mb-2">Contact</h6>
                            <p>For any claim or question about your tickets, contact our support:</p>
                            <ul>
                                <li><strong>Email:</strong> <a href="mailto:contact@paxevent.com">contact@paxevent.com</a></li>
                                <li><strong>Website:</strong> <a href="https://paxevent.com" target="_blank" rel="noopener noreferrer">https://paxevent.com</a></li>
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