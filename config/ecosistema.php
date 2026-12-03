<?php

declare(strict_types=1);

/*
 * Ecosistema Zona Oriente: el sistema de Tickets y el Dashboard se usan como uno solo
 * (selector de sistema, tema compartido y, en fases siguientes, inicio de sesion unico y
 * datos compartidos). Ver docs/ECOSISTEMA.md.
 */
return [

    // Este sistema dentro del ecosistema.
    'sistema' => 'tickets',

    // Direccion publica de cada sistema (sin diagonal final).
    'urls' => array_filter([
        'dashboard' => rtrim((string) env('ECOSISTEMA_DASHBOARD_URL', 'https://dashboard.zonaorientetm.tech'), '/'),
        'tickets' => rtrim((string) env('ECOSISTEMA_TICKETS_URL', 'https://tickets.zonaorientetm.tech'), '/'),
        // Oficios y correspondencia: apagado hasta definir ECOSISTEMA_OFICIOS_URL.
        'oficios' => env('ECOSISTEMA_OFICIOS_URL') ? rtrim((string) env('ECOSISTEMA_OFICIOS_URL'), '/') : null,
        // Portal (zonaorientetm.tech): si se define, es el origen del inicio y cierre de sesión únicos (en lugar del
        // otro sistema). Apagado por omisión: se activa cuando las cuentas ya están emparejadas con el portal.
        'portal' => env('ECOSISTEMA_PORTAL_URL') ? rtrim((string) env('ECOSISTEMA_PORTAL_URL'), '/') : null,
    ]),

    // Enlace de Oficios para el selector de sistemas (no participa en el inicio único).
    'oficios_enlace' => rtrim((string) env('ECOSISTEMA_OFICIOS_URL', 'https://oficios.zonaorientetm.tech'), '/'),

    // Destino del logo: el portal central. Independiente del inicio unico (ECOSISTEMA_PORTAL_URL).
    'portal_inicio' => rtrim((string) env('ECOSISTEMA_PORTAL_INICIO_URL', 'https://zonaorientetm.tech'), '/'),
    // Lo que abre el logo: el panel «Mis sistemas» del portal (/inicio), no su portada publica.
    'portal_panel' => rtrim((string) env('ECOSISTEMA_PORTAL_INICIO_URL', 'https://zonaorientetm.tech'), '/').'/inicio',

    // Inicio de sesion unico entre los dos sistemas (App\Services\Ecosystem\SingleSignOnService, decision 88).
    // ECOSISTEMA_SSO_SECRET: el MISMO valor en los .env de ambos sistemas (32+ caracteres aleatorios).
    // Sin el, cada sistema pide su propio login.
    'sso' => [
        'secreto' => env('ECOSISTEMA_SSO_SECRET'),
        // Vigencia de cada codigo firmado, en segundos.
        'vigencia' => 60,
        // Tras preguntarle al otro sistema, no se vuelve a preguntar en estos minutos (evita ciclos).
        'reintento_minutos' => 5,
    ],

    // Temayin IA (chatbot con los manuales; cada persona usa su propia clave de IA). El widget de Temayin le pregunta por el
    // servidor (nunca desde el navegador), firmado con TEMAYIN_PUENTE_SECRETO_TICKETS (el MISMO valor en el .env de Temayin;
    // 32+ caracteres). Sin secreto el widget solo muestra las preguntas frecuentes.
    'temayin' => [
        'url' => rtrim((string) env('ECOSISTEMA_TEMAYIN_URL', 'https://temayin.zonaorientetm.tech'), '/'),
        'puente_url' => rtrim((string) (env('ECOSISTEMA_PUENTE_TEMAYIN_URL') ?: env('ECOSISTEMA_TEMAYIN_URL', 'https://temayin.zonaorientetm.tech')), '/'),
        'secreto' => env('TEMAYIN_PUENTE_SECRETO_TICKETS'),
        // Debe superar el tiempo que Temayin espera a la IA del proveedor (60 s).
        'timeout' => 70,
        'limite_por_minuto' => 6,
    ],

    // Actividades que el Dashboard pide por el puente cuando ocurre algo alla (decision 92). La actividad la crea
    // el usuario de sistema «Dashboard (automatico)» y se asigna al COORDINADOR del equipo destino. El equipo lo
    // decide Tickets, nunca el Dashboard: sin equipo configurado para un evento NO se crea nada.
    //   equipo:  id o nombre EXACTO del equipo (`php artisan ecosystem:teams` los lista).
    //   alcance: `estacion` (puede tener equipo propio en `estaciones`, si no usa el general) o `zona`.
    //   dias:    plazo de la actividad desde hoy. prioridad: low|medium|high|urgent.
    'actividades' => [
        'usuario_sistema' => [
            'nombre' => 'Dashboard (automático)',
            'correo' => 'dashboard-automatico@sistema.invalid',
        ],
        'eventos' => [
            'insumos_observada' => ['alcance' => 'estacion', 'prioridad' => 'high', 'dias' => 3, 'equipo' => env('ECOSISTEMA_ACT_EQUIPO_INSUMOS_OBSERVADA')],
            'insumos_devuelta' => ['alcance' => 'estacion', 'prioridad' => 'high', 'dias' => 3, 'equipo' => env('ECOSISTEMA_ACT_EQUIPO_INSUMOS_DEVUELTA')],
            'factura_cancelada' => ['alcance' => 'zona', 'prioridad' => 'urgent', 'dias' => 2, 'equipo' => env('ECOSISTEMA_ACT_EQUIPO_FACTURA_CANCELADA')],
            'asistencia_pendiente' => ['alcance' => 'estacion', 'prioridad' => 'medium', 'dias' => 1, 'equipo' => env('ECOSISTEMA_ACT_EQUIPO_ASISTENCIA')],
            'mantenimiento_reporte' => ['alcance' => 'estacion', 'prioridad' => 'high', 'dias' => 3, 'equipo' => env('ECOSISTEMA_ACT_EQUIPO_MANTENIMIENTO')],
        ],
        // Codigo de estacion del Dashboard => equipo de Tickets (id o nombre exacto), para los eventos de alcance
        // `estacion`. JSON en el .env, p. ej. {"23":5,"24":"Estacion Tulum"}.
        // Tope de actividades NUEVAS por evento y hora (con el secreto del puente robado evita el spam). Lo ya creado
        // (mismo `ref`) no cuenta: se devuelve igual.
        'limite_por_hora' => (int) env('ECOSISTEMA_ACT_LIMITE_HORA', 60),
        'estaciones' => (array) (json_decode((string) env('ECOSISTEMA_ACT_ESTACIONES', '{}'), true) ?: []),
    ],

    // Subequipos por estacion («RH Tulum» bajo el equipo central de RRHH): las areas y estaciones comunes a Portal,
    // Dashboard y Tickets. `equipo` es el id o nombre EXACTO del equipo central de cada area (vacio = esa area no
    // genera subequipos). `php artisan ecosystem:sync-station-teams` los crea.
    'subequipos' => [
        'areas' => [
            'rh' => ['prefijo' => 'RH', 'equipo' => env('ECOSISTEMA_SUBEQ_RH')],
            'rm' => ['prefijo' => 'RM', 'equipo' => env('ECOSISTEMA_SUBEQ_RM')],
            'mantenimiento' => ['prefijo' => 'Mantenimiento', 'equipo' => env('ECOSISTEMA_SUBEQ_MANTENIMIENTO')],
            'seguridad' => ['prefijo' => 'Seguridad', 'equipo' => env('ECOSISTEMA_SUBEQ_SEGURIDAD')],
            'finanzas' => ['prefijo' => 'Finanzas', 'equipo' => env('ECOSISTEMA_SUBEQ_FINANZAS')],
            'administracion' => ['prefijo' => 'Administración', 'equipo' => env('ECOSISTEMA_SUBEQ_ADMINISTRACION')],
            'soporte' => ['prefijo' => 'Soporte', 'equipo' => env('ECOSISTEMA_SUBEQ_SOPORTE')],
        ],
        // Coordinacion (id) donde se crean los equipos centrales nuevos que llegan del Dashboard; vacio = la del primer equipo central.
        'coordinacion_nuevos' => env('ECOSISTEMA_COORD_EQUIPOS_NUEVOS'),
        // Estaciones que ya tenian coordinacion en Tickets: codigo de estacion => codigo de la coordinacion existente.
        'coordinaciones_existentes' => ['26' => 'COORD-TAE', '28' => 'CGGIF'],
        // Codigo de estacion del Dashboard => nombre.
        'estaciones' => [
            '23' => 'Puerto Morelos', '24' => 'Playa del Carmen', '25' => 'Tulum', '26' => 'Tulum Aeropuerto',
            '27' => 'Felipe Carrillo Puerto', '28' => 'Limones', '29' => 'Bacalar', '30' => 'Chetumal', '31' => 'Kohunlich',
        ],
    ],

    // Puente interno entre los dos servidores (decision 89): llamadas firmadas con HMAC, nunca desde el navegador.
    // Un secreto por direccion, el MISMO valor en los dos .env (32+ caracteres aleatorios cada uno):
    //   ECOSISTEMA_PUENTE_SECRETO_DASHBOARD firma lo que el Dashboard le pide a Tickets;
    //   ECOSISTEMA_PUENTE_SECRETO_TICKETS firma lo que Tickets le pide al Dashboard.
    // Sin secretos, el puente queda apagado (las rutas /interno responden 404) y nada cambia.
    'puente' => [
        'secreto_entrada' => env('ECOSISTEMA_PUENTE_SECRETO_DASHBOARD'),
        'secreto_salida' => env('ECOSISTEMA_PUENTE_SECRETO_TICKETS'),
        // Direccion con la que este servidor llama al otro (por omision, la publica).
        'url' => rtrim((string) (env('ECOSISTEMA_PUENTE_DASHBOARD_URL') ?: env('ECOSISTEMA_DASHBOARD_URL', 'https://dashboard.zonaorientetm.tech')), '/'),
        // IPs desde las que se aceptan llamadas (separadas por coma; vacio = cualquiera, solo vale la firma).
        'ips' => array_values(array_filter(array_map('trim', explode(',', (string) env('ECOSISTEMA_PUENTE_IPS', ''))))),
        // Diferencia maxima de reloj aceptada, en segundos.
        'ventana' => 300,
        'timeout' => 3,
        // Puente con el PORTAL (cuentas aprobadas alla, catalogo de equipos): un secreto propio, distinto del que
        // se usa con el Dashboard. Sin el, /interno/portal/* responde 404.
        'portal' => [
            'secreto' => env('ECOSISTEMA_PUENTE_SECRETO_PORTAL'),
            // Direccion con la que este servidor llama al portal (foto de perfil unica).
            'url' => rtrim((string) env('ECOSISTEMA_PORTAL_PUENTE_URL', 'https://zonaorientetm.tech'), '/'),
        ],
    ],

    // Por donde sale el push de Tickets: `local` (la PWA de Tickets, como hasta ahora) o `portal` (se manda el aviso al
    // portal por el puente firmado y es el PWA del portal quien lo entrega; la campana de Tickets no cambia). Se cambia a
    // `portal` cuando las personas ya tienen cuenta y dispositivo en el portal; volver a `local` es la reversa.
    'push' => [
        'destino' => env('ECOSISTEMA_PUSH_DESTINO', 'local'),
    ],

    // Herramientas del Dashboard que el MCP publica (decision 97): cuanto se guarda su lista y cuanto se espera una
    // consulta (las consultas a secciones grandes tardan mas que un aviso).
    'ia' => [
        'cache_minutos' => 10,
        'timeout' => 30,
    ],

];
