<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>J-1 — PaxEvent</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; background: #f0eeec; margin: 0; padding: 24px; }
        .container { max-width: 480px; margin: 0 auto; background: #fff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.06); }
        .header { background: linear-gradient(135deg, #542680, #3d1a5c); color: #fff; padding: 28px 32px; text-align: center; }
        .header h1 { margin: 0; font-size: 20px; }
        .body { padding: 28px 32px; }
        .body p { font-size: 14px; color: #1d1d1f; margin: 0 0 12px; line-height: 1.6; }
        .chiffres { background: #f7f3fb; border-left: 4px solid #542680; padding: 12px 16px 12px 32px; border-radius: 8px; margin: 12px 0 16px; font-size: 14px; color: #1d1d1f; line-height: 1.8; }
        .btn { display: inline-block; background: #542680; color: #fff !important; padding: 12px 28px; border-radius: 10px; text-decoration: none; font-weight: 600; font-size: 14px; margin: 8px 0; }
        .footer { padding: 18px 32px; text-align: center; font-size: 11px; color: #fff; background: linear-gradient(135deg, #542680, #3d1a5c); }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>PaxEvent</h1>
        </div>
        <div class="body">
            <p>Bonjour <strong>{{ $evenement->user?->nom }}</strong>,</p>
            <p>Plus que 24 heures avant <strong>{{ $evenement->titre }}</strong> ! Toute l'équipe PaxEvent vous souhaite un excellent événement.</p>
            <p><strong>Vos ventes à ce jour</strong></p>
            <ul class="chiffres">
                <li>Tickets vendus au total : <strong>{{ $recap['total'] }}</strong></li>
                <li>Dont en ligne : {{ $recap['en_ligne'] }}</li>
                <li>Dont physiques (guichet, planches, POS) : {{ $recap['physiques'] }}</li>
            </ul>
            @if($sansAgent)
                <p><strong>Pensez à vos agents de scan.</strong> Aucun agent n'est encore rattaché à votre événement. Créez-les dès maintenant depuis votre espace pour contrôler les entrées le jour J : chacun recevra ses identifiants et l'application PaxAgent par email.</p>
                <p style="text-align: center;"><a href="{{ route('admin.agents.create') }}" class="btn">Créer mes agents</a></p>
            @else
                <p style="text-align: center;"><a href="{{ route('dashboard') }}" class="btn">Voir mon tableau de bord</a></p>
            @endif
            <p>Un imprévu, une question de dernière minute ? Notre équipe reste joignable par retour de mail ou sur WhatsApp au <a href="https://wa.me/22962836629" style="color:#542680;font-weight:600;">+229 62 83 66 29</a>, y compris le jour de l'événement.</p>
            <p>Bonne chance et à très vite,</p>
            <p style="font-size: 13px; color: #6c757d;">L'équipe PaxEvent</p>
        </div>
        <div class="footer">
            <p>PaxEvent &mdash; Billetterie Intelligente 100% Bénin</p>
        </div>
    </div>
</body>
</html>
