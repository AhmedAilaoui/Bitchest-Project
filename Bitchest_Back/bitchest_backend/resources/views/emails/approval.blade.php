<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demande approuvée - BitChest</title>
</head>

<body style="font-family: Arial, sans-serif; color: #333; line-height: 1.6; margin: 0; padding: 0; background-color: #f5f5f5;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
        <div style="background: linear-gradient(135deg, #01ff19, #0066ff); color: white; padding: 20px; border-radius: 8px; text-align: center; margin-bottom: 20px;">
            <h1 style="margin: 0; font-size: 28px;">🪙 BITCHEST</h1>
            <p style="margin: 10px 0 0 0;">Votre demande a été approuvée!</p>
        </div>

        <div style="background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
            <h2 style="color: #1a1a2e; margin-top: 0;">Bonjour {{ $name }}! 🎉</h2>
            <p>Bonne nouvelle! Votre demande d'inscription sur BitChest a été <strong style="color: #01ff19;">approuvée</strong>.</p>

            @if(!empty($password))
            <p>Votre compte utilisateur a été créé avec succès! Voici vos identifiants de connexion :</p>

            <div style="background: #f0f0f0; padding: 15px; border-left: 4px solid #01ff19; margin: 20px 0; border-radius: 4px;">
                <p style="margin: 10px 0; font-size: 14px;"><strong style="color: #01ff19;">Email:</strong> {{ $email }}</p>
                <p style="margin: 10px 0; font-size: 14px;"><strong style="color: #01ff19;">Mot de passe temporaire:</strong> <code style="background: white; padding: 5px 10px; border-radius: 4px; font-family: monospace; display: inline-block;">{{ $password }}</code></p>
            </div>

            <div style="background: #fff3cd; padding: 10px; border-left: 4px solid #ffc107; margin: 15px 0; border-radius: 4px; color: #856404;">
                <strong>⚠️ Important:</strong> Veuillez changer votre mot de passe dès votre première connexion pour des raisons de sécurité.
            </div>

            <p>Vous pouvez maintenant accéder à votre compte en utilisant ces identifiants.</p>

            <div style="text-align: center; margin: 30px 0;">
                <a href="{{ config('app.frontend_url', 'http://localhost:8080') }}/" style="display: inline-block; background: #01ff19; color: black; padding: 12px 24px; border-radius: 6px; text-decoration: none; font-weight: bold;">Se connecter à BitChest →</a>
            </div>
            @else
            <p>L'équipe administrative crée actuellement votre compte utilisateur. Vous recevrez bientôt un nouvel email contenant vos identifiants de connexion.</p>

            <p>Restez à l'écoute! 📬</p>
            @endif

            <p style="margin-top: 30px; color: #666; font-size: 14px;">
                Questions? Contactez-nous à {{ config('mail.from.address', 'support@bitchest.com') }}
            </p>
        </div>

        <div style="text-align: center; color: #999; font-size: 12px; padding-top: 20px; border-top: 1px solid #eee;">
            <p style="margin: 0;">© {{ date('Y') }} BitChest. Tous droits réservés.</p>
        </div>
    </div>
</body>

</html>
