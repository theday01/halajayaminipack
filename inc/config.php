<?php
declare(strict_types=1);

/**
 * منصة مركز الدعم النفسي والاجتماعي — مصممة خصيصًا للسيدة هالة جاية (Hala Jaya).
 * كل الشكر والتقدير للأستاذ ياسين جاية والسيدة هالة جاية على ثقتهما الغالية وتعاونهما الكريم.
 *
 * إعدادات الموقع العامة.
 * بيانات اتصال قاعدة البيانات تُكتب في inc/local.php بواسطة install.php.
 */

date_default_timezone_set('Africa/Casablanca');

const SITE_NAME  = 'مركز الدعم النفسي والاجتماعي';
const WHATSAPP   = '212676494005';
const DEVELOPER  = 'حمزة سعدي';

/* القيم الافتراضية للحجز (يمكن تغييرها من لوحة الإدارة) */
const SESSION_MINUTES_DEFAULT = 60;
const BREAK_MINUTES_DEFAULT   = 30;
const HORIZON_DAYS_DEFAULT    = 21;

/* رفع الصور */
const MAX_IMAGE_BYTES = 4 * 1024 * 1024;
const UPLOAD_DIR      = __DIR__ . '/../storage/uploads';
const UPLOAD_URL      = 'storage/uploads';

/** بيانات اتصال MySQL كما كتبها المثبّت. */
function config_db(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $file = __DIR__ . '/local.php';
        $cfg  = is_file($file) ? (array) require $file : [];
    }

    return $cfg;
}

/** هل تم تثبيت الموقع وربطه بقاعدة البيانات؟ */
function is_installed(): bool
{
    $c = config_db();

    return ($c['name'] ?? '') !== '';
}
