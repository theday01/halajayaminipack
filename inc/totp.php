<?php
declare(strict_types=1);

/**
 * رموز TOTP (RFC 6238) لتطبيقات المصادقة مثل Google Authenticator.
 * تنفيذ مستقل بدون مكتبات خارجية.
 */

const TOTP_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

function base32_encode(string $bin): string
{
    $bits = '';
    for ($i = 0, $n = strlen($bin); $i < $n; $i++) {
        $bits .= str_pad(decbin(ord($bin[$i])), 8, '0', STR_PAD_LEFT);
    }

    $out = '';
    foreach (str_split($bits, 5) as $chunk) {
        $out .= TOTP_ALPHABET[bindec(str_pad($chunk, 5, '0', STR_PAD_RIGHT))];
    }

    return $out;
}

function base32_decode(string $b32): string
{
    $b32 = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $b32) ?? '');
    $bits = '';
    for ($i = 0, $n = strlen($b32); $i < $n; $i++) {
        $bits .= str_pad(decbin(strpos(TOTP_ALPHABET, $b32[$i])), 5, '0', STR_PAD_LEFT);
    }

    $out = '';
    foreach (str_split($bits, 8) as $byte) {
        if (strlen($byte) === 8) {
            $out .= chr(bindec($byte));
        }
    }

    return $out;
}

function totp_new_secret(int $bytes = 20): string
{
    return base32_encode(random_bytes($bytes));
}

function totp_at(string $secret, int $counter): string
{
    $key    = base32_decode($secret);
    $hash   = hash_hmac('sha1', pack('N*', 0, $counter), $key, true);
    $offset = ord($hash[19]) & 0x0F;
    $num    = ((ord($hash[$offset]) & 0x7F) << 24)
        | (ord($hash[$offset + 1]) << 16)
        | (ord($hash[$offset + 2]) << 8)
        | ord($hash[$offset + 3]);

    return str_pad((string) ($num % 1000000), 6, '0', STR_PAD_LEFT);
}

/** التحقق مع تسامح انحراف ساعة واحد قبل/بعد. */
function totp_check(string $secret, string $code, int $window = 1): bool
{
    $code = preg_replace('/\D/', '', $code) ?? '';
    if ($secret === '' || strlen($code) !== 6) {
        return false;
    }

    $now = intdiv(time(), 30);
    for ($i = -$window; $i <= $window; $i++) {
        if (hash_equals(totp_at($secret, $now + $i), $code)) {
            return true;
        }
    }

    return false;
}

function totp_uri(string $secret, string $account, string $issuer): string
{
    return 'otpauth://totp/' . rawurlencode($issuer . ':' . $account)
        . '?secret=' . $secret
        . '&issuer=' . rawurlencode($issuer)
        . '&algorithm=SHA1&digits=6&period=30';
}
