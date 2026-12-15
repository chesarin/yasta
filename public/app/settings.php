<?php
declare(strict_types=1);

function settings_defaults(): array
{
    return [
        // Horario de entrega por día de la semana (0 = domingo ... 6 = sábado)
        'hours' => [
            '0' => ['open' => true, 'start' => '09:00', 'end' => '21:00'],
            '1' => ['open' => true, 'start' => '08:00', 'end' => '21:00'],
            '2' => ['open' => true, 'start' => '08:00', 'end' => '21:00'],
            '3' => ['open' => true, 'start' => '08:00', 'end' => '21:00'],
            '4' => ['open' => true, 'start' => '08:00', 'end' => '21:00'],
            '5' => ['open' => true, 'start' => '08:00', 'end' => '21:00'],
            '6' => ['open' => true, 'start' => '09:00', 'end' => '21:00'],
        ],
        'accepting_orders'   => true,
        'min_lead_days'      => 0,    // se puede pedir para hoy
        'min_lead_minutes'   => 30,   // tiempo mínimo de preparación (25-30 min)
        'max_advance_days'   => 7,   // hasta cuántos días adelante se puede reservar
        'slot_minutes'       => 15,
        'max_orders_per_slot'=> 6,    // 0 = sin límite
        'order_cutoff'       => '22:00', // hora límite para pedir para el día siguiente
        'no_orders_weekdays' => [],   // obsoleto: ya no se usa (se puede pedir todos los días)
        'blocked_dates'      => [],   // días cerrados (vacaciones, etc.) YYYY-MM-DD
        'store_name'         => 'Lógica Café',
        'tagline'            => 'Café y cultura · Preparado al momento',
        'whatsapp'           => '',
        'address'            => 'Lógica Café, Puebla, Pue.',
        'maps_url'           => 'https://maps.app.goo.gl/Useo7USm4teATePG9',
        'pickup_note'        => 'Pide en línea y recoge en Lógica Café a la hora que elijas. Todo se prepara al momento (25-30 minutos).',
        // Puntos de entrega que el cliente puede elegir (uno por línea en el panel)
        'delivery_points'    => ['Lógica Café (recoger en sucursal)'],
        'allow_custom_point' => false, // permite escribir otro punto cercano
        'announcement'       => '',
        'announcement_en'    => '',
        'tagline_en'         => 'Coffee & culture · Made to order',
        'address_en'         => 'Lógica Café, Puebla',
        'pickup_note_en'     => 'Order online and pick it up at Lógica Café at the time you choose. Everything is made to order (25-30 minutes).',
        // Verificación de buscadores (Google Search Console / Bing Webmaster)
        'google_site_verification' => '',
        'bing_site_verification' => '',
        // Promociones y premios
        'web_discount_pct'   => 0,   // % de descuento comprando en la tienda en línea
        'uber_eats_url'      => '',
        'loyalty_every'      => 8,    // cada N pedidos pagados = 1 galleta estilo New York gratis
        'game_points_reward' => 1000, // puntos del juego para una galletita de 10 g
        'instagram'          => '',
        'facebook'           => '',
    ];
}

function settings(): array
{
    static $cache = null;
    if ($cache !== null) { return $cache; }
    $s = settings_defaults();
    try {
        foreach (q('SELECT k, v FROM settings')->fetchAll() as $row) {
            $val = json_decode($row['v'], true);
            if (json_last_error() === JSON_ERROR_NONE) { $s[$row['k']] = $val; }
        }
    } catch (Throwable $e) {
        app_log('settings: ' . $e->getMessage());
    }
    $cache = $s;
    return $s;
}

function setting(string $k)
{
    return settings()[$k] ?? null;
}

function save_setting(string $k, $v): void
{
    q('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)',
        [$k, json_encode($v, JSON_UNESCAPED_UNICODE)]);
}
