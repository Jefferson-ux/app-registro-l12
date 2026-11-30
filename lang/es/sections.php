<?php

return [
    "basic_information" => [
        "title" => "Información Básica",
        "description" => "Datos generales de la oferta del plan",
    ],

    "pricing_and_billing" => [
        "title" => "Precios y Facturación",
        "description" => "Detalles de precios y facturación del plan",
    ],

    'subscription_info' => [
        'title' => 'Información de la Suscripción',
        'description' => 'Empresa, plan asignado y estado de la suscripción',
    ],

    'validity_cancellation' => [
        'title' => 'Vigencia y Cancelación',
        'description' => 'Fechas de inicio, vencimiento y cancelación de la suscripción',
    ],

    'role_form' => [
        'title' => 'Información de Rol',
        'description' => 'Formulario para crear o editar un rol',
    ],

    // Stats
    'mrr' => [
        'title' => 'MRR (Ingresos Mensuales Recurrentes)',
        'description' => 'Recurrencia estimada en Soles',
    ],

    'active_tenants' => [
        'title' => 'Tenants Activos',
        'description' => 'Empresas registradas en la plataforma',
    ],

    'upcoming_expirations' => [
        'title' => 'Suscripciones por Vencer',
        'description' => 'Vencen en los próximos 7 días',
    ],

    'trial_conversions' => [
        'title' => 'Conversión de Trial',
        'description' => 'Clientes que pasaron a planes de pago',
    ],

    'cancellation_rate' => [
        'title' => 'Tasa de Cancelación',
        'description' => 'Pérdida de clientes vs activos',
    ],

    'lifetime_value' => [
        'title' => 'Valor de Vida del Cliente (LTV)',
        'description' => 'Ingreso proyectado por cada empresa',
    ],

    "helpers" => [
        "status_plan_helper" => "Los planes inactivos no se mostrarán como opción de compra para nuevos Tenants",
        "select_all_global" => "Seleccionar todos los permisos",
        "select_all" => "Seleccionar todo"
    ],

    "placeholder" => [
        "not_assigned" => "No asignado"
    ],

    "employee_count" => [
        "title" => "Número de Empleados",
    ],

    "attendance_absent" => [
        "title" => "Inasistencias del día",
    ],
    "attendance_late" => [
        "title" => "Tardanzas del día",
    ],
    "attendance_present" => [
        "title" => "Asistencias puntuales del día",
    ],
    "attendance_incomplete" => [
        "title" => "Jornadas incompletas del día",
    ],
    "attendance_leave" => [
        "title" => "Salidas permitidas del día",
    ],

    'work_schedule' => [
        'tab_general'           => 'General',
        'tab_schedule'          => 'Horario',
        'apply_to_working_days' => 'Aplicar el mismo horario a todos los días laborables',
        'working_day'           => 'Es laborable',
        'check_in'              => 'Entrada',
        'break_start'           => 'Inicio de descanso',
        'break_end'             => 'Final de descanso',
        'check_out'             => 'Salida',
        'break_start_short'     => 'I. Descanso',
        'break_end_short'       => 'F. Descanso',
        'minutes'               => 'min',
        'no_absences_recorded' => 'No se registran inasistencias',
    ],

    // Secciones en Infolists y Formularios
    'general' => 'General',
    'personal_data' => 'Datos personales',
    'company_data'  => 'Datos de empresa',
    'qr_audit'      => 'QR y auditoría',
    'audit'      => 'Auditoría',
    'summary' => 'Resumen',
    'punches' => 'Marcaciones',
    'minutes' => 'Minutos',
    'schedule_times' => 'Horarios',
    'tolerances' => 'Tolerancias',
    'tolerances_and_audit' => 'Tolerancias y Auditoría',
    'validity' => 'Vigencia',
    'method'   => 'Método',
    'location' => 'Ubicación',
    'resolution' => 'Resolución',
    'access' => 'Acceso',
    'organization' => 'Organización',
    'additional' => 'Adicional',
];
