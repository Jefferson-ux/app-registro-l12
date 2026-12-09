Hola {{ $user->name }},

Lamentamos informarte que la solicitud de registro de la empresa {{ $tenant->name }} no fue aprobada.

@if (! empty($reason))
Motivo: {{ $reason }}

@endif
Si consideras que esto es un error o deseas más información, comunícate con nuestro equipo de soporte:
{{ $supportUrl }}

© {{ date('Y') }} {{ config('app.name') }}. Todos los derechos reservados.
