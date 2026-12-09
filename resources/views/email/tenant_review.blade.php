<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuevo usuario bajo revisión</title>
</head>

<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #334155;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #f1f5f9; padding: 40px 15px;">
        <tr>
            <td align="center" valign="top">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width: 540px; background-color: #ffffff; border-radius: 16px; overflow: hidden; border: 1px solid #e2e8f0;">
                    <tr>
                        <td style="background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%); padding: 32px 30px;">
                            <h1 style="color: #ffffff; margin: 0; font-size: 22px; font-weight: 700;">
                                Nuevo usuario bajo revisión
                            </h1>
                            <p style="color: rgba(255, 255, 255, 0.85); margin: 8px 0 0 0; font-size: 14px;">
                                Se registró una nueva empresa y requiere aprobación.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 30px;">
                            <p style="margin: 0 0 20px 0; font-size: 14px; color: #475569; line-height: 1.6;">
                                Revisa los datos del solicitante y decide si se aprueba o rechaza el registro.
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px;">
                                <tr>
                                    <td style="padding-bottom: 6px; font-size: 12px; font-weight: 700; color: #94a3b8; text-transform: uppercase;">Empresa</td>
                                </tr>
                                <tr>
                                    <td style="padding-bottom: 14px; font-size: 15px; font-weight: 600; color: #0f172a;">{{ $tenant->name }}</td>
                                </tr>
                                <tr>
                                    <td style="padding-bottom: 6px; font-size: 12px; font-weight: 700; color: #94a3b8; text-transform: uppercase;">Solicitante</td>
                                </tr>
                                <tr>
                                    <td style="padding-bottom: 14px; font-size: 15px; color: #0f172a;">{{ $requester->name }}</td>
                                </tr>
                                <tr>
                                    <td style="padding-bottom: 6px; font-size: 12px; font-weight: 700; color: #94a3b8; text-transform: uppercase;">Correo</td>
                                </tr>
                                <tr>
                                    <td style="padding-bottom: 14px; font-size: 15px; color: #0f172a;">{{ $requester->email }}</td>
                                </tr>
                                <tr>
                                    <td style="padding-bottom: 6px; font-size: 12px; font-weight: 700; color: #94a3b8; text-transform: uppercase;">País / Zona horaria</td>
                                </tr>
                                <tr>
                                    <td style="font-size: 15px; color: #0f172a;">{{ $tenant->country ?? '-' }} / {{ $tenant->timezone ?? '-' }}</td>
                                </tr>
                            </table>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin-top: 26px;">
                                <tr>
                                    <td align="center">
                                        <a href="{{ $reviewUrl }}" style="background-color: #4f46e5; color: #ffffff; text-decoration: none; padding: 13px 28px; border-radius: 10px; font-size: 15px; font-weight: 600; display: inline-block;">
                                            Revisar en el panel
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
