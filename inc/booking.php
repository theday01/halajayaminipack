<?php
declare(strict_types=1);

require_once __DIR__ . '/content.php';

/** إرجاع JSON وإنهاء الطلب. */
function json_out(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** تاريخ قابل للحجز: صيغة صحيحة، داخل الأجل، ويوم عمل مفتوح. */
function valid_date(string $date): bool
{
    return date_in_horizon($date) && day_is_open($date);
}

/** هل فات وقت هذا الموعد إن كان اليوم؟ */
function is_past(string $date, string $time): bool
{
    return $date === date('Y-m-d') && $time <= date('H:i');
}

function clean_cin(string $cin): string
{
    return strtoupper(preg_replace('/\s+/u', '', $cin) ?? '');
}

function clean_phone(string $phone): string
{
    return trim(preg_replace('/[^0-9+]/', '', $phone) ?? '');
}

function clean_name(string $name): string
{
    return trim(preg_replace('/\s+/u', ' ', $name) ?? '');
}
