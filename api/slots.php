<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/booking.php';

/* أوقات يوم معيّن: تُستخدم لتعطيل المحجوز والمغلق في الموقع */

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_out(['ok' => false, 'code' => 'method'], 405);
}

$date = isset($_GET['date']) ? trim((string) $_GET['date']) : '';

if (!date_in_horizon($date)) {
    json_out(['ok' => false, 'code' => 'invalid_date'], 400);
}

if (!day_is_open($date)) {
    json_out([
        'ok'    => false,
        'code'  => 'closed',
        'date'  => $date,
        'slots' => [],
        'taken' => [],
    ]);
}

json_out([
    'ok'    => true,
    'date'  => $date,
    'taken' => taken_times($date),
    'slots' => slots_for($date),
]);
