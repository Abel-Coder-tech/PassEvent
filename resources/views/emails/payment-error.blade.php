<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paiement bien reçu - PaxEvent</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            line-height: 1.6;
            color: #1d1d1f;
            margin: 0;
            padding: 0;
            background-color: #f5f3f0;
        }
        .container {
            max-width: 560px;
            margin: 24px auto;
            background: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 24px rgba(0,0,0,0.06);
        }
        .header {
            background: linear-gradient(135deg, #542680, #3d1a5c);
            color: white;
            padding: 28px 36px;
            text-align: center;
            position: relative;
        }
        .header::after {
            content: '';
            position: absolute;
            bottom: 0; left: 0; right: 0;
            height: 4px;
            background: linear-gradient(90deg, #7B3FA0, #FED514, #7B3FA0);
        }
        .header img {
            display: inline-block;
        }
        .content {
            padding: 28px 36px 20px;
        }
        .greeting {
            font-size: 15px;
            margin: 0 0 4px;
        }
        .greeting strong { color: #542680; }
        .intro {
            font-size: 13px;
            color: #6c757d;
            margin: 0 0 24px;
        }
        .alert-box {
            background: #eefaf5;
            border-radius: 12px;
            padding: 16px 20px;
            margin: 0 0 20px;
            border-left: 4px solid #12976e;
        }
        .alert-box h3 {
            margin: 0 0 4px;
            font-size: 14px;
            color: #12976e;
        }
        .alert-box p {
            margin: 0;
            font-size: 13px;
            color: #6c757d;
        }
        .info-box {
            background: #f0f4f8;
            border-radius: 12px;
            padding: 16px 20px;
            margin: 0 0 20px;
            border-left: 4px solid #7B3FA0;
        }
        .info-box h3 {
            margin: 0 0 4px;
            font-size: 14px;
            color: #7B3FA0;
        }
        .info-box p {
            margin: 0;
            font-size: 13px;
            color: #6c757d;
        }
        .btn-wrap {
            text-align: center;
            margin: 22px 0;
        }
        .btn {
            display: inline-block;
            background: #7B3FA0;
            color: #ffffff !important;
            padding: 14px 36px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            box-shadow: 0 4px 14px rgba(123,63,160,0.25);
        }
        .help-text {
            font-size: 13px;
            color: #6c757d;
            margin: 20px 0 0;
            text-align: center;
        }
        .help-text a {
            color: #7B3FA0;
            font-weight: 600;
        }
        .footer {
            background: linear-gradient(135deg, #542680, #3d1a5c);
            padding: 18px 36px;
            text-align: center;
        }
        .footer p {
            margin: 0;
            font-size: 11px;
            color: #fff;
        }
        .footer a {
            color: #fff;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header" style="text-align:center;">
            <img src="{{ asset_v('images/logo_paxevent_blanc.png') }}" alt="PaxEvent" height="60" style="display:inline-block;">
        </div>

        <div class="content">
            <p class="greeting">Bonjour <strong>{{ $nomAcheteur }}</strong>,</p>
            <p class="intro">Nous avons bien reçu votre paiement{{ $montant ? ' de '.number_format($montant, 0, ',', ' ').' F' : '' }} pour <strong>{{ $titreEvenement }}</strong>. Votre commande a cependant été interrompue avant sa confirmation : votre e-ticket n'a pas pu être émis automatiquement.</p>

            <div class="alert-box">
                <h3>Votre argent n'est pas perdu</h3>
                <p>Notre équipe reprend votre commande. Vous n'avez rien à faire, et surtout ne payez pas une seconde fois.</p>
            </div>

            <div class="info-box">
                <h3>La suite</h3>
                <p><strong>S'il reste des places :</strong> vous recevez votre e-ticket par e-mail.</p>
                <p style="margin-top: 8px;"><strong>Si l'événement est complet :</strong> vous êtes intégralement remboursé sur votre compte Mobile Money.</p>
            </div>

            @if($transactionId)
            <p class="help-text">
                Référence de la transaction : <strong>{{ $transactionId }}</strong>
            </p>
            @endif

            <p class="help-text">
                Une question ? Répondez simplement à cet e-mail en indiquant cette référence.<br><br>
                Merci pour votre patience,<br>
                <strong>L'équipe PaxEvent</strong>
            </p>
        </div>

        <div class="footer">
            <p>PaxEvent &mdash; Billetterie Intelligente 100% Bénin</p>
            <p style="margin-top: 4px;"><a href="mailto:contact@paxevent.com">contact@paxevent.com</a></p>
        </div>
    </div>
</body>
</html>
