<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demande rejetée - BitChest</title>
</head>

<body style="font-family: Arial, sans-serif; color: #333; line-height: 1.6; margin: 0; padding: 0; background-color: #f5f5f5;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
        <div style="background: linear-gradient(135deg, #ff6b6b, #ff4444); color: white; padding: 20px; border-radius: 8px; text-align: center; margin-bottom: 20px;">
            <h1 style="margin: 0; font-size: 28px;">🪙 BITCHEST</h1>
            <p style="margin: 10px 0 0 0;">Statut de votre demande</p>
        </div>

        <div style="background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
            <h2 style="color: #1a1a2e; margin-top: 0;">Bonjour {{ $name }}</h2>
            <p>Malheureusement, votre demande d'inscription sur BitChest a été <strong style="color: #ff6b6b;">rejetée</strong>.</p>

            @if($reason)
            <div style="background: #f0f0f0; padding: 15px; border-left: 4px solid #ff6b6b; margin: 20px 0; border-radius: 4px;">
                <strong>Raison du rejet:</strong>
                <p style="margin: 10px 0 0 0;">{{ $reason }}</p>
            </div>
            @endif

            <p>Si vous pensez qu'il y a une erreur, vous pouvez contacter notre équipe support pour plus d'informations.</p>

            <p style="margin-top: 30px; color: #666; font-size: 14px;">
                {{ config('mail.from.address', 'support@bitchest.com') }}
            </p>
        </div>

        <div style="text-align: center; color: #999; font-size: 12px; padding-top: 20px; border-top: 1px solid #eee;">
            <p style="margin: 0;">© {{ date('Y') }} BitChest. Tous droits réservés.</p>
        </div>
    </div>
</body>

</html>
