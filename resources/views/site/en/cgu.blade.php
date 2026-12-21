@extends('layouts.public')

@section('title', 'Terms of Use — PaxEvent')
@section('description', 'Read the terms of use of PaxEvent, the online ticketing platform in Benin.')

@section('content')
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-7">
                <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                    <div class="card-body p-4 p-md-5">
                        <h4 class="fw-bold mb-4" style="color: var(--violet);">
                            <i class="bi bi-file-earmark-text me-2"></i>Terms of Use
                        </h4>
                        <p class="text-muted" style="font-size: 0.85rem;">Last updated: December 2026</p>

                        <div class="card border-0 bg-light shadow-none mb-4">
                            <div class="card-body py-3">
                                <div class="fw-semibold mb-2" style="font-size: 0.85rem; color: var(--violet);">
                                    <i class="bi bi-journal-text me-1"></i>Legal pages
                                </div>
                                <div class="d-flex flex-wrap gap-2" style="font-size: 0.8rem;">
                                    <a href="{{ route('cgv') }}" class="badge text-decoration-none" style="background:rgba(84,38,128,.08);color:#542680;border:1px solid rgba(84,38,128,.2);">Terms of sale</a>
                                    <a href="{{ route('confidentialite') }}" class="badge text-decoration-none" style="background:rgba(84,38,128,.08);color:#542680;border:1px solid rgba(84,38,128,.2);">Privacy policy</a>
                                    <a href="{{ route('mentions-legales') }}" class="badge text-decoration-none" style="background:rgba(84,38,128,.08);color:#542680;border:1px solid rgba(84,38,128,.2);">Legal notice</a>
                                    <a href="{{ route('cgu') }}" class="badge text-decoration-none fw-semibold" style="background:var(--violet);color:#fff;">Terms of use</a>
                                    <a href="{{ route('politique-remboursement') }}" class="badge text-decoration-none" style="background:rgba(84,38,128,.08);color:#542680;border:1px solid rgba(84,38,128,.2);">Refund policy</a>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4" style="font-size: 0.9rem; line-height: 1.7;">
                            <p>These Terms of Use (hereinafter the "Terms") set out the conditions for accessing and using the PaxEvent platform available at www.paxevent.com. They also govern the relationship between PaxEvent, its customers and its users.</p>
                            <p>Accessing or using the platform implies full and unreserved acceptance of these terms by any visitor, buyer or event organizer.</p>

                            <h6 class="fw-bold mt-4 mb-2">1. Overview</h6>
                            <p>PaxEvent is a 100% Beninese online ticketing platform connecting event organizers and attendees. It brings together ticket sales, fast ticket purchase with no account required, and access control by QR code scanning. Payments are made by Mobile Money locally and by Visa/MasterCard internationally.</p>
                            <ul class="list-unstyled">
                                <li><strong>Site publisher:</strong> PaxEvent</li>
                                <li><strong>Company name:</strong> Noctam Communication</li>
                                <li><strong>RCCM:</strong> RB/PNO/20 A 13348</li>
                                <li><strong>Registered office:</strong> C/12 M/MARTIN, Oganla Atakpame, Porto-Novo (Benin)</li>
                                <li><strong>Phone:</strong> +229 01 62 83 66 29</li>
                                <li><strong>Email:</strong> <a href="mailto:contact@paxevent.com">contact@paxevent.com</a></li>
                            </ul>

                            <h6 class="fw-bold mt-4 mb-2">2. Definitions</h6>
                            <ul>
                                <li><strong>Platform:</strong> the PaxEvent website, available at https://paxevent.com/</li>
                                <li><strong>Organizer:</strong> the individual or legal entity that creates and manages an event</li>
                                <li><strong>Attendee:</strong> the person who buys a ticket for an event</li>
                                <li><strong>Ticket:</strong> the digital admission pass generated after payment</li>
                            </ul>

                            <h6 class="fw-bold mt-4 mb-2">3. Buying tickets</h6>
                            <ul>
                                <li>Tickets, online and physical, are bought exclusively through the platform.</li>
                                <li>Payment is mainly made online by Mobile Money or bank card, or in cash with the organizer or a sales agent accredited by the organizer.</li>
                                <li>A ticket is only issued once payment is confirmed.</li>
                                <li>Tickets contain a unique bearer QR code that must be kept safe and never shared with a third party.</li>
                                <li>A ticket can only be used once.</li>
                                <li>Selling or reselling tickets outside the tools offered directly on the platform is prohibited.</li>
                            </ul>

                            <h6 class="fw-bold mt-4 mb-2">4. Prices and payment</h6>
                            <ul>
                                <li>Ticket prices are set by organizers and expressed in FCFA.</li>
                                <li>Service fees of the partner aggregators (FedaPay &amp; KkiaPay) and Mobile Money operators are not included in the displayed price. These transaction fees are borne entirely by attendees (buyers).</li>
                                <li>Payments are secured by PCI DSS-certified partner aggregators.</li>
                            </ul>

                            <h6 class="fw-bold mt-4 mb-2">5. Ticket cancellation</h6>
                            <ul>
                                <li>Tickets can neither be exchanged nor refunded, including in case of no-show or typing error.</li>
                                <li>PaxEvent accepts no liability for typing errors made during purchase by the buyer, the organizer or a sales agent. Please check the event details carefully before confirming any payment.</li>
                            </ul>

                            <h6 class="fw-bold mt-4 mb-2">6. QR code and access</h6>
                            <ul>
                                <li>The QR code is scanned at the entrance to validate access.</li>
                                <li>A QR code that has already been used no longer grants access.</li>
                                <li>Attendees must present their ticket (printed or on screen) with a readable QR code.</li>
                            </ul>

                            <h6 class="fw-bold mt-4 mb-2">7. Acceptable use</h6>
                            <ul>
                                <li><strong>Access to the service:</strong> The PaxEvent platform lets you browse available events and register for or buy electronic tickets (e-tickets). Access to the platform is free; equipment and internet connection costs are borne solely by the user.</li>
                                <li><strong>Registration and account:</strong> To create and manage events, organizers must create an account with accurate information. The account is personal and non-transferable.</li>
                                <li><strong>Eligibility:</strong> Use is subject to having the legal capacity to enter into contracts online, in accordance with the laws in force in Benin.</li>
                                <li><strong>Security:</strong> You alone are responsible for keeping your login details confidential and for the accuracy of the information you provide.</li>
                                <li><strong>Prohibitions:</strong> Harassment, fraud, hacking, intellectual property infringement, creating fictitious or unauthorized events and publishing inappropriate content are strictly prohibited.</li>
                                <li><strong>Penalties:</strong> In case of non-compliance, PaxEvent reserves the right to restrict, suspend or delete your access, without prejudice to any legal action.</li>
                            </ul>

                            <h6 class="fw-bold mt-4 mb-2">8. Terms for buyers</h6>
                            <p class="mb-1 fw-semibold">8.1. Purchase process and limits</p>
                            <p>Steps: the buyer selects the event, chooses a ticket type (Free, Standard, VIP), enters their details (with an optional single-use promo code) and pays securely by Mobile Money (MTN MoMo, Moov Money, Celtiis Cash) or bank card (Visa/Mastercard).</p>
                            <ul>
                                <li><strong>Promo codes:</strong> Discount codes provided by organizers are unique, single-use and valid for one specified ticket type.</li>
                                <li><strong>Quota:</strong> Purchases are limited to a maximum of 05 tickets per person for the same event.</li>
                                <li><strong>Delivery:</strong> Once confirmed, the e-ticket with a unique QR code and a Pax code is instantly delivered as a PDF by email and can also be downloaded directly from the purchase confirmation page. You may also receive the Pax code by SMS or WhatsApp.</li>
                            </ul>
                            <p class="mb-1 fw-semibold">8.2. Ticket recovery</p>
                            <p>If a ticket is lost or not received, the buyer can recover their PDF e-ticket from the "Retrieve my ticket" page by entering the purchase transaction ID and a recovery email address (which may differ from the one used at purchase). Confirmed tickets are resent there.</p>
                            <p class="mb-1 fw-semibold">8.3. Refund policy</p>
                            <ul>
                                <li><strong>Principle:</strong> Tickets can neither be exchanged nor refunded.</li>
                                <li><strong>Cancellation by the organizer:</strong> Tickets are refunded to buyers at 95% of the amount for any payment made by Mobile Money or cash (refund handled by PaxEvent or the organizer depending on the case). The 4% commission remains with PaxEvent: any service fee paid by the buyer is not refunded, and the organizer's share remains payable by the organizer.</li>
                                <li><strong>Technical error attributable to PaxEvent:</strong> In case of proven double charging, PaxEvent cancels the duplicate and refunds the amount to the buyer.</li>
                            </ul>

                            <h6 class="fw-bold mt-4 mb-2">9. Terms for organizers</h6>
                            <p class="mb-1 fw-semibold">9.1. Registration, profile and approval</p>
                            <ul>
                                <li>Organizer accounts are created with an email address or a Google account.</li>
                                <li>Organizers must submit their profile (Individual, University, Company, NGO) with the required documents (CIP, IFU, RCCM or receipt). Profile approval by the PaxEvent team takes up to 2 hours before an event can be published.</li>
                            </ul>
                            <p class="mb-1 fw-semibold">9.2. PaxEvent fees and commissions</p>
                            <ul>
                                <li><strong>Free events:</strong> Access to the platform and 0 FCFA ticketing are 100% free (no commission, subject to quotas).</li>
                                <li><strong>Paid events:</strong> a 4% commission is charged on the ticket price. For each event, and before the first sale, the organizer chooses who pays it: the organizer (default choice), the buyer, or both according to the split they set. The organizer's share is deducted from their revenue; the buyer's share is added to the displayed price. For manual cash sales, the commission is always borne by the organizer. Events created before this choice was introduced keep their original rules.</li>
                                <li>Additional services (SMS/WhatsApp/email marketing campaigns, physical terminals, extra agents) are invoiced on request.</li>
                            </ul>
                            <p class="mb-1 fw-semibold">9.3. Staff and on-site sales management</p>
                            <ul>
                                <li><strong>Agent management:</strong> Organizers get 02 free agent accounts that cannot be combined (one role per event: Scan agent for access control or Sales agent for physical ticketing). Additional agents are charged.</li>
                                <li><strong>Manual sales:</strong> Tickets can be issued from the dashboard (by the organizer or a sales agent) and paid by Mobile Money or cash. However, cash payment is only allowed once at least 15% of the event's total seats have been sold online (via Mobile Money).</li>
                                <li><strong>Access control:</strong> Organizers and their scan agents undertake to use the app's camera only to check tickets for their own events.</li>
                            </ul>
                            <p class="mb-1 fw-semibold">9.4. Payout of earnings</p>
                            <ul>
                                <li><strong>Standard withdrawal:</strong> Sales revenue (after deducting the commission share borne by the organizer) is paid to the organizer within 0 to 72 hours after the event.</li>
                                <li><strong>Early withdrawal:</strong> Organizers can request a withdrawal of available funds before the event (processed within 72 hours at most), subject to a minimum available balance of 1,000 FCFA.</li>
                                <li><strong>Security lock:</strong> Any early withdrawal prevents the event from being cancelled through the platform. Once an early withdrawal is approved, the organizer can no longer cancel their event. If force majeure requires cancellation, the organizer alone bears the legal and financial responsibility for fully refunding buyers. In other words, the organizer makes the refunds themselves, at their own expense, up to the amounts withdrawn.</li>
                            </ul>

                            <h6 class="fw-bold mt-4 mb-2">10. Acceptance of the nature of tickets</h6>
                            <p>The Organizer expressly accepts how PaxEvent works technically:</p>
                            <ul>
                                <li>E-tickets issued are bearer tickets and transferable.</li>
                                <li>On event day, the Organizer must admit the first person presenting the unique QR code, with no obligation to check that the name on the ticket matches the attendee's ID.</li>
                            </ul>
                            <p class="mb-1 fw-semibold">10.1. QR code checks at the entrance</p>
                            <p>To keep entry smooth and secure on event day, the Organizer undertakes to strictly follow the platform's verification protocol:</p>
                            <ul>
                                <li>The Organizer must use only the official scanning app or interface provided or approved by PaxEvent to validate e-tickets.</li>
                                <li>The PaxEvent system automatically invalidates each QR code after its first successful scan. The Organizer acknowledges that only the first scan validates entry. If an e-ticket with an identical QR code is presented a second time, the control screen will show a "Ticket already scanned" alert. The Organizer is then entitled and required to refuse entry to the bearer of the copy, and PaxEvent cannot be held responsible for fraudulent duplication of the ticket by the original Buyer.</li>
                                <li>The Organizer alone is responsible for ensuring that working mobile devices (smartphones or handheld scanners) with sufficient battery life and a stable internet connection (3G/4G/5G or Wi-Fi) are available at the venue, so the ticket database can sync in real time.</li>
                                <li>The organizer may, at their discretion, hand out a wristband, badge or any other identification allowing access to or movement within the event once the ticket is validated.</li>
                            </ul>

                            <h6 class="fw-bold mt-4 mb-2">11. Event changes, postponement or cancellation</h6>
                            <p><strong>Immediate notice:</strong> In case of a major change (venue, date or time) or cancellation of the event, the Organizer must immediately inform PaxEvent and all Buyers who have already booked.</p>
                            <p><strong>Financial responsibility:</strong> In case of permanent cancellation, the Organizer bears the legal and financial responsibility for refunding Buyers in full or in part, up to 95% of the tickets' face value, in accordance with the Terms of Sale.</p>

                            <h6 class="fw-bold mt-4 mb-2">12. Payout of revenue and commissions</h6>
                            <p><strong>PaxEvent commissions:</strong> In return for the ticketing, transaction management and maintenance service, PaxEvent receives a 4% commission on each e-ticket sold. It is borne by the Organizer, the buyer or both, according to the Organizer's choice for each event (article 9.2). The terms are set in an individual partnership agreement.</p>
                            <p><strong>Payout times:</strong> Revenue from e-ticket sales (after deducting the PaxEvent commission share borne by the Organizer) is paid to the Organizer according to the agreed terms (standard or early withdrawals). PaxEvent reserves the right to freeze funds in case of legitimate suspicion of fraud or mass complaints from Buyers.</p>
                            <p class="mb-1 fw-semibold">12.1. Automatic exclusion and ban clause</p>
                            <p>PaxEvent reserves the exclusive right to temporarily suspend or permanently ban, automatically and without notice, the account of any Organizer who fails to meet their contractual and legal obligations.</p>
                            <p><strong>Grounds for a ban:</strong> Automatic exclusion will be applied in particular in case of:</p>
                            <ul>
                                <li>Repeated cancellation of events without force majeure, or repeated refusal to refund Buyers.</li>
                                <li>Publication of fictitious, fraudulent, misleading events or events contrary to the laws in force in Benin (scams, breaches of the Digital Code).</li>
                                <li>Use of false identity or financial details at registration.</li>
                                <li>Abusive or defamatory behavior, or behavior damaging to the PaxEvent brand.</li>
                            </ul>
                            <p><strong>Consequences of a ban:</strong> Exclusion leads to the immediate closure of the Organizer's account and the removal of all their events on sale.</p>
                            <p><strong>Precautionary retention of funds:</strong> In case of suspected fraud or an unmanaged cancellation, PaxEvent will automatically block all pending revenue in the Organizer's account as a precaution. These funds will be frozen for a minimum of 90 days to cover any refund requests from affected Buyers or legal costs.</p>

                            <h6 class="fw-bold mt-4 mb-2">13. Platform liability exclusion</h6>
                            <p>PaxEvent acts solely as a technical intermediary connecting the parties. Consequently, PaxEvent cannot be held responsible for:</p>
                            <ul>
                                <li>Disputes between a Buyer and an Organizer (e.g. poor show quality, unjustified refusal of entry by the Organizer, etc.).</li>
                                <li>Bodily injury or property damage occurring during the event.</li>
                                <li>Loss of earnings for the Organizer in case of a temporary platform malfunction beyond its control.</li>
                            </ul>

                            <h6 class="fw-bold mt-4 mb-2">14. Intellectual property, prohibition of plagiarism and AI cloning</h6>
                            <p class="mb-1 fw-semibold">14.1. Ownership of rights</p>
                            <p>The PaxEvent platform and all its components (including IT architecture, source code, object code, algorithms, graphical interfaces, databases, workflows, documentation and distinctive signs), as well as its updates and developments, are the exclusive, full and inalienable property of PaxEvent (or its rights holders). The access and use granted to the Organizer in no way constitute a transfer of ownership or an assignment of intellectual property rights.</p>
                            <p class="mb-1 fw-semibold">14.2. Express prohibitions and use of AI tools</p>
                            <p>Any Organizer, as well as their employees, collaborators, customers or any third party acting directly or indirectly on their behalf, is strictly prohibited, by any means whatsoever, from:</p>
                            <ul>
                                <li><strong>Reproduction and alteration:</strong> Copying, duplicating, reproducing, modifying, adapting, translating, configuring, decompiling, disassembling or reverse engineering all or part of the PaxEvent platform to create or attempt to create derivative works, or similar or competing software or services.</li>
                                <li><strong>AI-assisted plagiarism, cloning and extraction:</strong> Using, training, feeding or injecting data, code, interfaces or structural elements from PaxEvent into artificial intelligence models (generative or not), machine learning algorithms, autonomous agents or data scraping tools in order to rebuild, clone, plagiarize, automate or reproduce all or part of the platform's features, business processes or visual elements.</li>
                            </ul>
                            <p class="mb-1 fw-semibold">14.3. Legal action and penalties</p>
                            <p>Any breach, or legitimate suspicion of a breach, of this article constitutes infringement, unfair competition and a serious violation of PaxEvent's intellectual property rights.</p>
                            <p>If such conduct is observed:</p>
                            <ul>
                                <li>PaxEvent reserves the right to immediately suspend or terminate, without notice or compensation, the defaulting Organizer's access to the platform.</li>
                                <li>The infringing Organizer will face immediate legal action (civil and criminal) before the competent courts and will be liable for all material, financial and moral damage suffered by PaxEvent.</li>
                            </ul>

                            <h6 class="fw-bold mt-4 mb-2">15. Changes to the Terms</h6>
                            <p>PaxEvent reserves the right to change these Terms at any time to adapt them to technical or regulatory developments in Beninese law. Changes take effect as soon as they are published on the site.</p>

                            <h6 class="fw-bold mt-4 mb-2">16. Disputes</h6>
                            <p>These Terms are governed by Beninese law. In case of dispute over their interpretation or performance, and failing an amicable resolution, the dispute will be brought before the competent courts of Cotonou.</p>

                            <h6 class="fw-bold mt-4 mb-2">17. Governing law and jurisdiction</h6>
                            <p>These Terms are subject to Beninese law. In case of dispute, the competent courts are those of Benin.</p>

                            <h6 class="fw-bold mt-4 mb-2">18. Contact</h6>
                            <p>For any question about using the platform, buying event tickets or applying these terms of use and sale, you can contact us:</p>
                            <ul>
                                <li><strong>Email:</strong> <a href="mailto:contact@paxevent.com">contact@paxevent.com</a></li>
                                <li><strong>WhatsApp:</strong> +229 62 83 66 29</li>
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