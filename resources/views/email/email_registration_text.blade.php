Hola {{ $user->name }},

Tu empresa fue aprobada y ya puedes acceder al panel.

Credenciales de acceso:

Correo electrónico: {{ $user->email }}
Contraseña temporal: {{ $plainPassword }}

Ingresa aquí: {{ $loginUrl }}

Por seguridad, te recomendamos actualizar tu contraseña al iniciar sesión.

© {{ date('Y') }} {{ config('app.name') }}. Todos los derechos reservados.
