<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Recuperar contraseña</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f4f4f5; padding: 24px; color: #18181b;">
    <div style="max-width: 520px; margin: 0 auto; background: #ffffff; border-radius: 16px; padding: 32px; border: 1px solid #e4e4e7;">
        <h1 style="margin: 0 0 8px; font-size: 22px; color: #18181b;">Recuperación de contraseña</h1>
        <p style="margin: 0 0 20px; font-size: 14px; color: #52525b;">
            Hola {{ $nombre }}, recibimos una solicitud para restablecer la contraseña de tu cuenta en SteamCup Cafetería.
        </p>

        <div style="background: #fef3c7; border: 1px solid #fcd34d; border-radius: 12px; padding: 18px; text-align: center; margin-bottom: 24px;">
            <p style="margin: 0 0 6px; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; color: #92400e; font-weight: bold;">
                Tu código de verificación
            </p>
            <p style="margin: 0; font-size: 32px; font-weight: 900; letter-spacing: 6px; color: #18181b;">
                {{ $codigo }}
            </p>
        </div>

        <p style="margin: 0 0 20px; font-size: 14px; color: #52525b;">
            Ingresa este código en la pantalla de recuperación o haz clic en el siguiente botón para crear tu nueva contraseña:
        </p>

        <div style="text-align: center; margin-bottom: 24px;">
            <a href="{{ $resetUrl }}"
               style="display: inline-block; background: #18181b; color: #ffffff; text-decoration: none; font-weight: bold; padding: 12px 24px; border-radius: 10px; font-size: 14px;">
                Restablecer contraseña
            </a>
        </div>

        <p style="margin: 0; font-size: 12px; color: #71717a;">
            Este código y enlace vencen en 15 minutos. Si no solicitaste este cambio, puedes ignorar este mensaje.
        </p>
    </div>
</body>
</html>
