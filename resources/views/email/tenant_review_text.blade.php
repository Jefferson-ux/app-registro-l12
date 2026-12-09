Nuevo usuario bajo revisión

Se registró una nueva empresa y requiere aprobación.

Empresa: {{ $tenant->name }}
Solicitante: {{ $requester->name }}
Correo: {{ $requester->email }}
País / Zona horaria: {{ $tenant->country ?? '-' }} / {{ $tenant->timezone ?? '-' }}

Revisa la solicitud en el panel:
{{ $reviewUrl }}

© {{ date('Y') }} {{ config('app.name') }}. Todos los derechos reservados.
