<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * حفظ صورة مرفوعة داخل storage/uploads والتحقق من نوعها فعليًا.
 * يعيد المسار النسبي للصورة، أو يرمي استثناءً برسالة عربية.
 */
function save_image_upload(string $field, string $prefix): string
{
    $file = $_FILES[$field] ?? null;
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('لم يتم اختيار صورة.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('تعذّر رفع الصورة، حاول مرة أخرى.');
    }
    if ((int) $file['size'] > MAX_IMAGE_BYTES) {
        throw new RuntimeException('حجم الصورة يجب ألا يتجاوز 4 ميغابايت.');
    }

    $info = @getimagesize((string) $file['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if ($info === false || !isset($types[$info[2]])) {
        throw new RuntimeException('الصيغة غير مدعومة. استعمل JPG أو PNG أو WebP.');
    }

    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0775, true) && !is_dir(UPLOAD_DIR)) {
        throw new RuntimeException('تعذّر إنشاء مجلد الصور.');
    }

    $name = $prefix . '-' . bin2hex(random_bytes(6)) . '.' . $types[$info[2]];
    if (!move_uploaded_file((string) $file['tmp_name'], UPLOAD_DIR . '/' . $name)) {
        throw new RuntimeException('تعذّر حفظ الصورة على الخادم.');
    }

    return UPLOAD_URL . '/' . $name;
}

/** حذف صورة قديمة مرفوعة (وليس أصلية في assets). */
function delete_upload(?string $path): void
{
    if (!$path || !str_starts_with($path, UPLOAD_URL . '/')) {
        return;
    }

    $full = UPLOAD_DIR . '/' . basename($path);
    if (is_file($full)) {
        @unlink($full);
    }
}
