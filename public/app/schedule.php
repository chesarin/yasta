<?php
declare(strict_types=1);

/**
 * ¿Se pueden hacer pedidos en línea en este momento?
 * Se puede pedir TODOS los días; lo que se limita son los días de entrega
 * (horario semanal + días cerrados en available_slots()).
 * Solo el interruptor "Recibir pedidos en línea" pausa la tienda.
 * Devuelve [bool, mensaje].
 */
function ordering_open_now(): array
{
    $s = settings();
    if (empty($s['accepting_orders'])) {
        return [false, t('closed_now')];
    }
    return [true, ''];
}

/**
 * Lista de fechas y horarios disponibles para recoger.
 * @return array<int, array{date:string,label:string,times:array<int,array{time:string,label:string}>}>
 */
function available_slots(): array
{
    [$open] = ordering_open_now();
    if (!$open) { return []; }

    $s = settings();
    $lead = max(0, (int)$s['min_lead_days']);
    $max = max($lead, (int)$s['max_advance_days']);
    $slot = max(10, (int)$s['slot_minutes']);
    $cap = max(0, (int)$s['max_orders_per_slot']);
    $blocked = array_flip((array)$s['blocked_dates']);

    // Pasada la hora límite, el "día siguiente" se recorre un día más.
    $cutoff = (string)($s['order_cutoff'] ?? '');
    if ($lead > 0 && preg_match('/^\d{2}:\d{2}$/', $cutoff) && date('H:i') >= $cutoff) {
        $lead++;
    }

    $today = new DateTimeImmutable('today');
    $counts = $cap > 0 ? slot_counts($today->modify("+$lead day")->format('Y-m-d'), $today->modify("+$max day")->format('Y-m-d')) : [];
    $nowTs = time() + max(0, (int)($s['min_lead_minutes'] ?? 0)) * 60;

    $out = [];
    for ($i = $lead; $i <= $max; $i++) {
        $d = $today->modify("+$i day");
        $ymd = $d->format('Y-m-d');
        $w = $d->format('w');
        $h = $s['hours'][$w] ?? null;
        if (!$h || empty($h['open']) || isset($blocked[$ymd])) { continue; }

        $times = [];
        $t = strtotime("$ymd {$h['start']}:00");
        $end = strtotime("$ymd {$h['end']}:00");
        while ($t !== false && $end !== false && $t + $slot * 60 <= $end) {
            $hm = date('H:i', $t);
            $full = $cap > 0 && ($counts["$ymd $hm"] ?? 0) >= $cap;
            if (!$full && $t > $nowTs) {
                $times[] = ['time' => $hm, 'label' => hora_12($hm) . ' – ' . hora_12(date('H:i', $t + $slot * 60))];
            }
            $t += $slot * 60;
        }
        if ($times) {
            $out[] = ['date' => $ymd, 'label' => fecha_larga($ymd), 'times' => $times];
        }
    }
    return $out;
}

/** Pedidos que ocupan cada horario (pagados o pendientes recientes). */
function slot_counts(string $from, string $to): array
{
    $rows = q(
        "SELECT pickup_date, DATE_FORMAT(pickup_time, '%H:%i') AS t, COUNT(*) AS n
           FROM orders
          WHERE pickup_date BETWEEN ? AND ?
            AND status <> 'cancelado'
            AND (payment_status = 'approved' OR payment_status = 'pending' OR created_at >= ?)
          GROUP BY pickup_date, t",
        [$from, $to, date('Y-m-d H:i:s', time() - 30 * 60)]
    )->fetchAll();
    $m = [];
    foreach ($rows as $r) { $m[$r['pickup_date'] . ' ' . $r['t']] = (int)$r['n']; }
    return $m;
}

function slot_is_available(string $date, string $time): bool
{
    foreach (available_slots() as $d) {
        if ($d['date'] !== $date) { continue; }
        foreach ($d['times'] as $t) {
            if ($t['time'] === $time) { return true; }
        }
    }
    return false;
}

/** Texto amigable del horario semanal, agrupando días con el mismo horario. */
function hours_summary(): array
{
    $s = settings();
    $order = ['1', '2', '3', '4', '5', '6', '0'];
    $lines = [];
    foreach ($order as $w) {
        $h = $s['hours'][$w] ?? ['open' => false];
        $lines[] = [
            'day' => day_name((int)$w),
            'text' => !empty($h['open']) ? t('from_to', ['a' => hora_12($h['start']), 'b' => hora_12($h['end'])]) : t('closed'),
            'open' => !empty($h['open']),
        ];
    }
    return $lines;
}
