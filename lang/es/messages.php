<?php

// Ubicación: lang/es/messages.php
// Uso: Notification::make()->title(__('messages.saved_successfully'))
// Para mensajes de éxito, error o confirmación que TÚ generas manualmente
// (Filament ya trae los suyos propios traducidos vía filament-panels).

return [

    'saved_successfully' => 'Guardado correctamente',
    'updated_successfully' => 'Actualizado correctamente',
    'deleted_successfully' => 'Eliminado correctamente',
    'error_occurred' => 'Ocurrió un error, inténtalo de nuevo',
    'no_permission' => 'No tienes permiso para realizar esta acción',
    'confirm_delete' => '¿Estás seguro de eliminar este registro?',
    'confirm_action' => '¿Estás seguro de continuar?',
    'action_cannot_be_undone' => 'Esta acción no se puede deshacer',

    'welcome_message' => 'Bienvenido a tu panel',
    'trial_ending_soon' => 'Tu periodo de prueba termina pronto',
    'subscription_expired' => 'Tu suscripción ha expirado',
    'payment_failed' => 'El pago no pudo procesarse',
    'payment_successful' => 'Pago procesado correctamente',
    'limit_reached' => 'Has alcanzado el límite de tu plan actual',
    'upgrade_plan_suggestion' => 'Considera mejorar tu plan para continuar',

    'invitation_sent' => 'Invitación enviada correctamente',
    'user_added' => 'Usuario agregado a la empresa',
    'user_removed' => 'Usuario eliminado de la empresa',
    'role_assigned' => 'Rol asignado correctamente',

    'empty_state_title' => 'No hay registros todavía',
    'empty_state_description' => 'Cuando agregues información, aparecerá aquí',
    'empty_value' => 'No registrado',

    'cannot_delete_title' => 'No se puede eliminar',
    'restrict_delete_body' => ":entity ':name' tiene registros o dependencias asociadas.",
    'cannot_delete_active_subscription' => "No se puede eliminar la suscripción ':name' porque se encuentra activa.",

    'attendance_marks' => [
        'on_time'     => 'Llegada puntual',
        'late'        => 'Llegada tarde',
        'absent'      => 'Inasistencia',
        'break_start' => 'Inicio de descanso',
        'break_end'   => 'Final de descanso',
        'check_out'   => 'Salida',
    ],

    'attendance_widget' => [
        'heading'  => 'Historial de Marcaciones de Hoy',
        'employee' => 'Empleado',
        'mark'     => 'Marcación',
        'time'     => 'Hora',
        'search'   => 'Buscar por nombre o código...',
        'empty'    => 'No hay registros de asistencia hoy.',
    ],
    'relative_time' => [
        'seconds_ago' => 'hace :count segundo|hace :count segundos',
        'minutes_ago' => 'hace :count minuto|hace :count minutos',
        'hours_minutes_ago' => 'hace :hours h y :minutes m',
    ],
    'welcome' => [
        'greeting'      => 'Bienvenido(a)',
        'logout'        => 'Cerrar sesión',
        'confirm_title' => '¿Cerrar sesión?',
        'confirm_text'  => 'Se cerrará tu sesión actual.',
        'cancel'        => 'Cancelar',
    ],
    'logout_modal' => [
        'heading'     => 'Cerrar sesión',
        'description' => '¿Seguro que deseas cerrar sesión?',
        'cancel'      => 'Cancelar',
        'confirm'     => 'Cerrar sesión',
    ],
];
