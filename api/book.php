<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/booking.php';

/* حجز موعد: يمنع تكرار الوقت وتكرار رقم البطاقة الوطنية لمواعيد قادمة */

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_out(['ok' => false, 'code' => 'method'], 405);
}

$raw = file_get_contents('php://input');
$in  = json_decode($raw !== false && $raw !== '' ? $raw : 'null', true);
if (!is_array($in)) {
    $in = $_POST;
}

$name  = clean_name((string) ($in['name'] ?? ''));
$phone = clean_phone((string) ($in['phone'] ?? ''));
$cin   = clean_cin((string) ($in['cin'] ?? ''));
$date  = trim((string) ($in['date'] ?? ''));
$time  = trim((string) ($in['time'] ?? ''));

$nameLen = mb_strlen($name, 'UTF-8');
if ($nameLen < 3 || $nameLen > 80) {
    json_out(['ok' => false, 'code' => 'invalid', 'field' => 'name'], 422);
}
if (mb_strlen($phone, 'UTF-8') < 9 || mb_strlen($phone, 'UTF-8') > 15) {
    json_out(['ok' => false, 'code' => 'invalid', 'field' => 'phone'], 422);
}
if (!preg_match('/^[A-Z]{1,2}\d{5,6}$/', $cin)) {
    json_out(['ok' => false, 'code' => 'invalid', 'field' => 'cin'], 422);
}
if (!valid_date($date)) {
    json_out(['ok' => false, 'code' => 'invalid', 'field' => 'date'], 422);
}
if (!in_array($time, slots_for($date), true) || is_past($date, $time)) {
    json_out(['ok' => false, 'code' => 'invalid', 'field' => 'time'], 422);
}

$pdo = db();

/* قفل على نفس رقم البطاقة حتى لا يسجّل زائران حجزين متزامنين بنفس الرقم */
$lockName = 'hala_' . substr(sha1($cin), 0, 32);
$locked   = false;
try {
    $lk = $pdo->prepare('SELECT GET_LOCK(?, 5)');
    $lk->execute([$lockName]);
    $locked = ((int) $lk->fetchColumn()) === 1;
} catch (PDOException $e) {
    /* ميزة القفل قد تكون معطّلة على بعض الاستضافات؛ نكمل بدونها */
    $locked = false;
}

$releaseLock = static function () use ($pdo, $lockName, $locked): void {
    if (!$locked) {
        return;
    }
    try {
        $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$lockName]);
    } catch (Throwable $e) {
        /* يُحرَّر تلقائيًا عند إغلاق الاتصال */
    }
};

try {
    $pdo->beginTransaction();

    $prev = $pdo->prepare(
        'SELECT bdate, btime FROM bookings
         WHERE cin = ? AND bdate >= CURRENT_DATE
         ORDER BY bdate, btime LIMIT 1'
    );
    $prev->execute([$cin]);
    if ($row = $prev->fetch()) {
        $pdo->rollBack();
        $releaseLock();
        json_out([
            'ok'   => false,
            'code' => 'duplicate',
            'prev' => ['date' => $row['bdate'], 'time' => $row['btime']],
        ], 409);
    }

    $ins = $pdo->prepare(
        'INSERT INTO bookings (name, phone, cin, bdate, btime) VALUES (?, ?, ?, ?, ?)'
    );
    $ins->execute([$name, $phone, $cin, $date, $time]);
    $id = (int) $pdo->lastInsertId();

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $releaseLock();
    /* 1062 = خرق القيد الفريد: الوقت حُجز للتوّ */
    if (db_is_duplicate_error($e)) {
        json_out(['ok' => false, 'code' => 'taken'], 409);
    }
    json_out(['ok' => false, 'code' => 'server'], 500);
}

$releaseLock();

json_out([
    'ok'      => true,
    'booking' => ['id' => $id, 'date' => $date, 'time' => $time],
], 201);
