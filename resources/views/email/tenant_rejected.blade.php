<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitud de registro rechazada</title>
</head>

<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #334155;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #f1f5f9; padding: 40px 15px;">
        <tr>
            <td align="center" valign="top">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width: 540px; background-color: #ffffff; border-radius: 16px; overflow: hidden; border: 1px solid #e2e8f0;">
                    <tr>
                        <td style="background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%); padding: 32px 30px;">
                            <h1 style="color: #ffffff; margin: 0; font-size: 22px; font-weight: 700;">
                                Solicitud de registro rechazada
                            </h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 30px;">
                            <p style="margin: 0 0 16px 0; font-size: 15px; color: #1e293b; font-weight: 600;">
                                Hola {{ $user->name }},
                            </p>
                            <p style="margin: 0 0 20px 0; font-size: 14px; color: #475569; line-height: 1.6;">
                                Lamentamos informarte que la solicitud de registro de la empresa <strong>{{ $tenant->name }}</strong> no fue aprobada.
                            </p>

                            @if (! empty($reason))
                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #fef2f2; border: 1px solid #fecaca; border-left: 4px solid #dc2626; border-radius: 12px; padding: 16px; margin-bottom: 22px;">
                                    <tr>
                                        <td style="font-size: 12px; font-weight: 700; color: #991b1b; text-transform: uppercase; padding-bottom: 6px;">Motivo</td>
                                    </tr>
                                    <tr>
                                        <td style="font-size: 14px; color: #7f1d1d;">{{ $reason }}</td>
                                    </tr>
                                </table>
                            @endif

                            <p style="margin: 0 0 24px 0; font-size: 14px; color: #475569; line-height: 1.6;">
                                Si consideras que esto es un error o deseas más información, comunícate con nuestro equipo de soporte.
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td align="center">
                                        <a href="{{ $supportUrl }}" style="background-color: #dc2626; color: #ffffff; text-decoration: none; padding: 13px 28px; border-radius: 10px; font-size: 15px; font-weight: 600; display: inline-block;">
                                            Contactar soporte
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color: #f8fafc; border-top: 1px solid #f1f5f9; padding: 18px 30px; text-align: center;">
                            <p style="margin: 0; font-size: 11px; color: #cbd5e1;">
                                &copy; {{ date('Y') }} {{ config('app.name') }}. Todos los derechos reservados.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>
