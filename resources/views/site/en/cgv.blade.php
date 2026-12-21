@extends('layouts.public')

@section('title', 'Terms of Sale — PaxEvent')
@section('description', 'Read the PaxEvent terms of sale for buying event tickets.')

@section('content')
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-7">
                <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                    <div class="card-body p-4 p-md-5">
                        <h4 class="fw-bold mb-4" style="color: var(--violet);">
                            <i class="bi bi-file-earmark-text me-2"></i>Terms of Sale
                        </h4>
                        <p class="text-muted" style="font-size: 0.85rem;">Last updated: December 2026</p>

                        <div class="card border-0 bg-light shadow-none mb-4">
                            <div class="card-body py-3">
                                <div class="fw-semibold mb-2" style="font-size: 0.85rem; color: var(--violet);">
                                    <i class="bi bi-journal-text me-1"></i>Legal pages
                                </div>
                                <div class="d-flex flex-wrap gap-2" style="font-size: 0.8rem;">
                                    <a href="{{ route('cgv') }}" class="badge text-decoration-none fw-semibold" style="background:var(--violet);color:#fff;">Terms of sale</a>
                                    <a href="{{ route('confidentialite') }}" class="badge text-decoration-none" style="background:rgba(84,38,128,.08);color:#542680;border:1px solid rgba(84,38,128,.2);">Privacy policy</a>
                                    <a href="{{ route('mentions-legales') }}" class="badge text-decoration-none" style="background:rgba(84,38,128,.08);color:#542680;border:1px solid rgba(84,38,128,.2);">Legal notice</a>
                                    <a href="{{ route('cgu') }}" class="badge text-decoration-none" style="background:rgba(84,38,128,.08);color:#542680;border:1px solid rgba(84,38,128,.2);">Terms of use</a>
                                    <a href="{{ route('politique-remboursement') }}" class="badge text-decoration-none" style="background:rgba(84,38,128,.08);color:#542680;border:1px solid rgba(84,38,128,.2);">Refund policy</a>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4" style="font-size: 0.9rem; line-height: 1.7;">
                            <h6 class="fw-bold mt-4 mb-2">1. Purpose</h6>
                            <p>These Terms of Sale govern all transactions made on the PaxEvent platform available at https://paxevent.com. They apply between the company Noctam Communication (hereinafter "PaxEvent") and any individual or legal entity buying or selling on the site (hereinafter "the Buyer" and "the Organizer").</p>

                            <h6 class="fw-bold mt-4 mb-2">2. Role of the platform</h6>
                            <p>PaxEvent acts exclusively as a technical ticketing intermediary between event Organizers and Buyers. Consequently, PaxEvent cannot be held responsible for the content, organization, modification or cancellation of an event, which are the sole responsibility of the Organizer.</p>

                            <h6 class="fw-bold mt-4 mb-2">3. Ordering and delivery</h6>
                            <p>To obtain an electronic ticket (e-ticket), the Buyer must:</p>
                            <ul>
                                <li>Choose the event of their choice on the platform.</li>
                                <li>Fill in the requested information (first name, last name, email) and select the ticket type.</li>
                                <li>Pay securely online through our partner payment aggregators (FedaPay, Kkiapay — Mobile Money and Visa or MasterCard), or in cash through organizers or their accredited sales agents.</li>
                                <li>Receive their ticket as a PDF with a unique QR code and Pass code, sent instantly to the email address entered at purchase.</li>
                            </ul>

                            <h6 class="fw-bold mt-4 mb-2">4. Nature and validity of e-tickets</h6>
                            <p>In accordance with the platform's terms of use, e-tickets sold on PaxEvent have the following legal characteristics:</p>
                            <ul>
                                <li><strong>Bearer ticket:</strong> The ticket is not tied to the identity of the original buyer. Entry to the event is granted to anyone presenting the unique QR code on the day. The Organizer checks each QR code once by scanning; the first person to present it is considered the legitimate bearer.</li>
                                <li><strong>Transferable:</strong> The Buyer is free to buy an e-ticket to give or transfer it to a third party. PaxEvent accepts no liability for loss, theft or malicious duplication of the QR code after delivery.</li>
                                <li><strong>Non-exchangeable:</strong> Unless otherwise stated by the Organizer, a ticket bought for a specific event, date and time cannot be changed to another event or session.</li>
                            </ul>

                            <h6 class="fw-bold mt-4 mb-2">5. Prices and payment</h6>
                            <p>Prices on PaxEvent are shown in CFA francs (XOF), all taxes included. Transaction fees are not included in the displayed price and are payable by the buyer. When the organizer has chosen to have the buyer pay all or part of the PaxEvent commission, the corresponding amount is shown as “Service fee” before payment and is added to the displayed price. Transactions are processed and secured through partner payment gateways (FedaPay, Kkiapay). The charge is immediate once the transaction is confirmed.</p>
                            <p class="mb-1 fw-semibold">5.1. Commissions and service fees</p>
                            <p>On each e-ticket sold, a 4% commission is charged on the ticket price. For each event, and before the first sale, the organizer chooses who pays it: the organizer (default choice), the buyer, or both according to the split they set. The organizer's share is deducted from their revenue; the buyer's share is added to the displayed price. For manual cash sales, the commission is always borne by the organizer. Events created before this choice was introduced keep their original rules.</p>
                            <p>On request, PaxEvent also charges organizers for additional services (marketing, APK, terminals, members). These fees are clearly shown when the order is confirmed, before final payment.</p>
                            <p>If the event is cancelled or a ticket is refunded, the 4% commission remains permanently with PaxEvent, whether it was borne by the organizer, by the buyer or shared, as it pays for an order-processing service that has already been fully performed. The same applies to additional service fees charged to the organizer.</p>
                            <p class="mb-1 fw-semibold">5.2. Network incidents and Mobile Money bugs</p>
                            <p>Mobile Money payments depend on the stability of local telecom operators' networks (MTN, Moov, Celtiis, etc.) and of aggregators (FedaPay, Kkiapay…).</p>
                            <p><strong>Charge without a ticket (synchronization bug):</strong> If a network incident results in the Buyer's account being charged but no e-ticket being generated by PaxEvent (because the operator could not confirm the payment in time), the Buyer should not immediately attempt a second payment.</p>
                            <p><strong>Reporting procedure:</strong> The Buyer must immediately contact PaxEvent technical support (through the Contact page or by email), providing the Mobile Money transaction ID, the exact time and the phone number used.</p>
                            <p><strong>Resolution:</strong> After checking with the payment partner (FedaPay, Kkiapay…), PaxEvent undertakes either to manually generate and send the e-ticket to the Buyer if seats are still available, to fully refund the buyer, or to reject the transaction so that the Mobile Money operator returns the funds to the Buyer's account (excluding operator fees).</p>
                            <p>PaxEvent cannot be held responsible for slow refunds caused by general telecom network outages.</p>

                            <h6 class="fw-bold mt-4 mb-2">6. Cancellation and refund</h6>
                            <p><strong>No-refund principle:</strong> purchased tickets can neither be refunded nor exchanged on PaxEvent or with organizers.</p>
                            <p><strong>Refund principles:</strong></p>
                            <ul>
                                <li>If the event is cancelled, purchased tickets are refunded to buyers at 95% to 97% of the amount only; any service fee paid by the buyer at purchase remains non-refundable.</li>
                                <li>In case of proven technical errors attributable to PaxEvent (double charging, tickets not issued): missing tickets are regenerated, duplicate charges are cancelled and the amounts are automatically and fully returned to buyers.</li>
                            </ul>
                            <p class="mb-1">Refunds are handled by the following parties:</p>
                            <ul>
                                <li>By PaxEvent, fully or partly, up to the funds it holds.</li>
                                <li>By organizers, fully or partly depending on the circumstances of the cancellation and up to the funds already withdrawn.</li>
                                <li>Jointly by PaxEvent and the organizer, at 95% to 97% of each ticket's price and according to the funds each of them holds.</li>
                            </ul>
                            <p class="mb-1 fw-semibold">6.1. Specific refund policy (for organizers and buyers)</p>
                            <p>PaxEvent acts solely as a sales intermediary. The decision to cancel an event is the exclusive responsibility of the event organizer.</p>
                            <p><strong>Event cancellation:</strong> If the Organizer cancels their event, they are legally required to refund 95% to 97% of the tickets' face value to Buyers. The Organizer must then make the refunds directly or instruct PaxEvent to carry them out technically.</p>
                            <p><strong>Non-refundable fees:</strong> In accordance with article 5.1, the 4% commission remains permanently with the platform: the buyer does not recover any service fee they paid, and the organizer still owes the share they bear. Only 95% to 97% of the net ticket value set by the Organizer will be returned to the Buyer.</p>
                            <p><strong>Technical process:</strong> Refunds approved by the Organizer are credited directly to the Mobile Money account (MTN, Moov, Celtiis, etc.) used for the original purchase. Processing times depend on payment aggregators and telecom operators (usually between 24 hours and 5 business days).</p>

                            <h6 class="fw-bold mt-4 mb-2">7. Recovering a lost ticket</h6>
                            <p>If the email containing the e-ticket is lost, PaxEvent provides a dedicated page where the Buyer can recover their ticket by entering their purchase transaction ID and a recovery email address, which may differ from the one used at purchase. Confirmed tickets (excluding free tickets) are resent to that address.</p>

                            <h6 class="fw-bold mt-4 mb-2">8. Personal data protection</h6>
                            <p>Data collected when ordering (including name and email address) is required to process the order and send the e-ticket. It may be passed on to the event Organizer for access management. PaxEvent undertakes to comply with Beninese regulations on personal data protection.</p>

                            <h6 class="fw-bold mt-4 mb-2">9. Governing law and disputes</h6>
                            <p>These Terms of Sale are governed by Beninese law. In the event of a dispute, and failing a prior amicable agreement, exclusive jurisdiction lies with the competent courts of Cotonou/Porto-Novo.</p>

                            <h6 class="fw-bold mt-4 mb-2">10. Resale and black market (unofficial resale)</h6>
                            <p>Although e-tickets are transferable bearer tickets (so they can legitimately be given to others), PaxEvent applies a strict policy on unauthorized commercial resale.</p>
                            <ul>
                                <li><strong>No speculation:</strong> Reselling tickets bought on PaxEvent above their original face value (black market or markup) is strictly prohibited.</li>
                                <li><strong>Liability in case of fraud:</strong> PaxEvent accepts no liability for tickets bought outside its official platform (social networks, third-party sites, private resale). The final Buyer alone bears the risk of acquiring a forged, duplicated or already-scanned ticket at the event entrance.</li>
                                <li><strong>Penalties:</strong> The Organizer and PaxEvent reserve the right to cancel, without notice or refund, any ticket suspected of a fraudulent or speculative transaction, and to deny event access to its bearer.</li>
                            </ul>

                            <h6 class="fw-bold mt-4 mb-2">11. Force majeure and network security</h6>
                            <p>PaxEvent cannot be held liable for failing to perform, or delaying, any of its obligations if this results from force majeure as defined by Beninese case law and legislation.</p>
                            <p><strong>Triggering events:</strong> The following are expressly considered force majeure: natural disasters, fires, total or partial strikes, prefectoral and government decisions or bans, insurrections, general power failures (national outages/prolonged load shedding), and major telecom network interruptions (submarine fiber-optic cable cuts or blocking of MTN/Moov/Celtiis operator servers).</p>
                            <p><strong>Suspension of obligations:</strong> Such an event immediately suspends PaxEvent's obligations for the whole duration of the disruption. PaxEvent will make every reasonable effort to restore access to the platform as soon as the force majeure event ends.</p>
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