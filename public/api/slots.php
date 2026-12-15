<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

[$open, $msg] = ordering_open_now();
$dates = $open ? available_slots() : [];
if ($open && !$dates) { $msg = t('no_slots'); }
json_out(['dates' => $dates, 'message' => $msg]);
