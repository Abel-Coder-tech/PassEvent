@php($debut = \Illuminate\Support\Carbon::parse($depuis)->format('d/m/Y à H:i'))
@if ($retablie)
<h2>FedaPay répond de nouveau</h2>

<p>Les contrôles des 30 dernières minutes ont tous réussi. La panne avait été détectée le {{ $debut }}.</p>

<p>Les paiements approuvés pendant la panne sont rattachés automatiquement à leurs billets. Vérifiez les acheteurs qui se sont signalés.</p>
@else
<h2>L'API FedaPay ne répond pas correctement</h2>

<p><strong>Premier échec :</strong> {{ $debut }}</p>
@if ($erreur)
<p><strong>Dernière erreur :</strong> {{ $erreur }}</p>
@endif

<p>Des acheteurs peuvent voir une erreur dans la fenêtre de paiement, ou recevoir leur billet en retard.</p>

<ul>
    <li>Signalez la panne au support FedaPay, avec l'heure et l'erreur ci-dessus.</li>
    <li>Conseillez aux acheteurs de réessayer dans quelques minutes, après avoir vérifié qu'ils n'ont pas été débités.</li>
</ul>

<p>Vous recevrez un email quand FedaPay répondra normalement depuis 30 minutes.</p>
@endif

<p style="margin-top:1.5rem;font-size:0.8rem;color:#888;">PaxEvent — Billetterie Intelligente 100% Bénin</p>
