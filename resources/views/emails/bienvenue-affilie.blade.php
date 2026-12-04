<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bienvenue — PaxEvent</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; background: #f0eeec; margin: 0; padding: 24px; }
        .container { max-width: 480px; margin: 0 auto; background: #fff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.06); }
        .header { background: linear-gradient(135deg, #542680, #3d1a5c); color: #fff; padding: 28px 32px; text-align: center; }
        .header h1 { margin: 0; font-size: 20px; }
        .body { padding: 28px 32px; }
        .body p { font-size: 14px; color: #1d1d1f; margin: 0 0 12px; line-height: 1.6; }
        .etapes { background: #f7f3fb; border-left: 4px solid #542680; padding: 12px 16px 12px 32px; border-radius: 8px; margin: 12px 0 16px; font-size: 14px; color: #1d1d1f; line-height: 1.8; }
        .code { text-align: center; font-size: 13px; color: #6c757d; margin: 0 0 16px; }
        .code strong { display: inline-block; margin-top: 4px; font-size: 18px; letter-spacing: 2px; color: #542680; background: #fff8d6; padding: 6px 14px; border-radius: 8px; }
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
            <p>Bonjour <strong>{{ $affiliate->prenom }}</strong>,</p>
            <p>Nous vous remercions de rejoindre le programme d'affiliation PaxEvent.</p>
            <p>Votre compte affilié est actif ! Vous pouvez dès maintenant gagner des commissions en partageant les événements ouverts au co-parrainage :</p>
            <ul class="etapes">
                <li>Choisissez un événement dans votre espace</li>
                <li>Partagez votre lien de co-parrainage</li>
                <li>Encaissez une commission sur chaque ticket vendu</li>
            </ul>
            <p class="code">Votre code de parrainage<br><strong>{{ $affiliate->code_parrainage }}</strong></p>
            <p style="text-align: center;">
                <a href="{{ route('affiliate.dashboard') }}" class="btn">Accéder à mon espace</a>
            </p>
            <p>Pour toutes vos préoccupations, notre équipe reste à votre disposition par retour de mail ou sur WhatsApp au <a href="https://wa.me/22962836629" style="color:#542680;font-weight:600;">+229 62 83 66 29</a>.</p>
            <p>À très vite sur PaxEvent,</p>
            <p style="font-size: 13px; color: #6c757d;">L'équipe PaxEvent</p>
        </div>
        <div class="footer">
            <p>PaxEvent &mdash; Billetterie Intelligente 100% Bénin</p>
        </div>
    </div>
</body>
</html>
