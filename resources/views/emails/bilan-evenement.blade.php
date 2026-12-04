<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Félicitations — PaxEvent</title>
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
            <p>Félicitations ! <strong>{{ $evenement->titre }}</strong> est terminé, et nous espérons que ce fut une belle réussite.</p>
            <p><strong>Votre bilan</strong></p>
            <ul class="chiffres">
                <li>Tickets vendus : <strong>{{ $recap['total'] }}</strong> (en ligne : {{ $recap['en_ligne'] }} · physiques : {{ $recap['physiques'] }})</li>
                <li>Entrées scannées : {{ $recap['scannes'] }} sur {{ $recap['total'] }}, soit {{ $recap['taux_presence'] }} % de présence</li>
                <li>Chiffre d'affaires : {{ number_format($recap['chiffre_affaires'], 0, ',', ' ') }} FCFA</li>
                <li>Vos revenus nets : <strong>{{ number_format($recap['net'], 0, ',', ' ') }} FCFA</strong></li>
            </ul>
            <p>Vos revenus sont disponibles dans votre espace : vous pouvez dès maintenant demander un retrait vers votre compte Mobile Money.</p>
            <p style="text-align: center;"><a href="{{ route('admin.retraits.index') }}" class="btn">Demander mon retrait</a></p>
            <p>Merci de votre confiance. Nous serons ravis de vous accompagner pour votre prochain événement !</p>
            <p>À très vite sur PaxEvent,</p>
            <p style="font-size: 13px; color: #6c757d;">L'équipe PaxEvent</p>
        </div>
        <div class="footer">
            <p>PaxEvent &mdash; Billetterie Intelligente 100% Bénin</p>
        </div>
    </div>
</body>
</html>
