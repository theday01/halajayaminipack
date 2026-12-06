<?php
declare(strict_types=1);

/**
 * سجل الأيقونات المشترك بين الموقع العام ولوحة الإدارة.
 * كل أيقونة: تسمية عربية واضحة + رسم SVG (24×24، خطوط فقط).
 */
function icon_registry(): array
{
    static $icons = null;
    if ($icons !== null) {
        return $icons;
    }

    $icons = [
        'user' => [
            'label' => 'شخص / جلسة فردية',
            'body'  => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        ],
        'people' => [
            'label' => 'مجموعة أشخاص',
            'body'  => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        ],
        'smile' => [
            'label' => 'وجه مبتسم',
            'body'  => '<circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2M9 9h.01M15 9h.01"/>',
        ],
        'wind' => [
            'label' => 'هواء / تنفّس',
            'body'  => '<path d="M9.59 4.59A2 2 0 1 1 11 8H2m10.59 11.41A2 2 0 1 0 14 16H2m15.73-8.27A2.5 2.5 0 1 1 19.5 12H2"/>',
        ],
        'refresh' => [
            'label' => 'دورة / تجديد',
            'body'  => '<path d="M23 4v6h-6M1 20v-6h6"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/>',
        ],
        'eye' => [
            'label' => 'عين / وعي',
            'body'  => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        ],
        'flame' => [
            'label' => 'لهب / طاقة',
            'body'  => '<path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.07-2.14-.22-4.05 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.15.43-2.29 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>',
        ],
        'moon' => [
            'label' => 'قمر / ليل ونوم',
            'body'  => '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>',
        ],
        'zap' => [
            'label' => 'برق / تركيز',
            'body'  => '<path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/>',
        ],
        'compass' => [
            'label' => 'بوصلة / اتجاه',
            'body'  => '<circle cx="12" cy="12" r="10"/><path d="m16.24 7.76-2.12 6.36-6.36 2.12 2.12-6.36 6.36-2.12z"/>',
        ],
        'heart' => [
            'label' => 'قلب / دعم نفسي',
            'body'  => '<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>',
        ],
        'brain' => [
            'label' => 'دماغ / صحة نفسية',
            'body'  => '<path d="M12 5a3 3 0 0 0-3-3 3 3 0 0 0-2.9 3.8A3 3 0 0 0 4 8.5 3 3 0 0 0 4.6 14a3 3 0 0 0 1.6 4.4A3 3 0 0 0 12 21z"/><path d="M12 5a3 3 0 0 1 3-3 3 3 0 0 1 2.9 3.8A3 3 0 0 1 20 8.5 3 3 0 0 1 19.4 14a3 3 0 0 1-1.6 4.4A3 3 0 0 1 12 21z"/><path d="M12 5v16"/>',
        ],
        'leaf' => [
            'label' => 'ورقة / نمو وهدوء',
            'body'  => '<path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>',
        ],
        'target' => [
            'label' => 'هدف / تركيز',
            'body'  => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
        ],
        'anchor' => [
            'label' => 'مرساة / ثبات',
            'body'  => '<circle cx="12" cy="5" r="3"/><path d="M12 22V8"/><path d="M5 12H2a10 10 0 0 0 20 0h-3"/>',
        ],
        'feather' => [
            'label' => 'ريشة / خفّة',
            'body'  => '<path d="M20.24 12.24a6 6 0 0 0-8.49-8.49L5 10.5V19h8.5z"/><path d="M16 8 2 22"/><path d="M17.5 15H9"/>',
        ],
        'message' => [
            'label' => 'فقاعة حوار',
            'body'  => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        ],
        'home' => [
            'label' => 'بيت / أسرة',
            'body'  => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/>',
        ],
        'baby' => [
            'label' => 'طفل / صغير',
            'body'  => '<path d="M9 12h.01M15 12h.01"/><path d="M10 16c.5.3 1.2.5 2 .5s1.5-.2 2-.5"/><path d="M19 6.3a9 9 0 0 1 1.8 3.9 2 2 0 0 1 0 3.6 9 9 0 0 1-17.6 0 2 2 0 0 1 0-3.6A9 9 0 0 1 12 3c2 0 3.5 1.1 3.5 2.5s-.9 2.5-2 2.5c-.8 0-1.5-.4-1.5-1"/>',
        ],
        'graduation' => [
            'label' => 'دراسة / تعلّم',
            'body'  => '<path d="M21.42 10.92a1 1 0 0 0-.02-1.84L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.83l8.57 3.91a2 2 0 0 0 1.66 0z"/><path d="M22 10v6"/><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/>',
        ],
        'briefcase' => [
            'label' => 'عمل / مهنة',
            'body'  => '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
        ],
        'activity' => [
            'label' => 'نبض / حيوية',
            'body'  => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
        ],
        'puzzle' => [
            'label' => 'لغز / حلّ المشكلات',
            'body'  => '<path d="M4 7h4V5a2 2 0 1 1 4 0v2h4v4h2a2 2 0 1 1 0 4h-2v4h-4v-2a2 2 0 1 0-4 0v2H4v-4H2a2 2 0 1 1 0-4h2z"/>',
        ],
        'cloud' => [
            'label' => 'سحابة ومطر / حزن',
            'body'  => '<path d="M16 13v8M8 13v8M12 15v8"/><path d="M20 16.58A5 5 0 0 0 18 7h-1.26A8 8 0 1 0 4 15.25"/>',
        ],
        'sparkles' => [
            'label' => 'بريق / أمل',
            'body'  => '<path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3Z"/><path d="M5 3v4M19 17v4M3 5h4M17 19h4"/>',
        ],
        'book' => [
            'label' => 'كتاب / معرفة',
            'body'  => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
        ],
    ];

    return $icons;
}

/** مفاتيح الأيقونات المتاحة. */
function icon_keys(): array
{
    return array_keys(icon_registry());
}

/** تسمية عربية لأيقونة (أو المفتاح إن كان غير معروف). */
function icon_label(string $key): string
{
    return icon_registry()[$key]['label'] ?? $key;
}

/** رموز SVG للموقع العام، مع تخطّي الأيقونات المعرّفة يدويًا داخل الصفحة. */
function icon_symbols(array $skip = []): string
{
    $html = '';
    foreach (icon_registry() as $key => $icon) {
        if (in_array($key, $skip, true)) {
            continue;
        }
        $html .= '<symbol id="i-' . htmlspecialchars($key) . '" viewBox="0 0 24 24">' . $icon['body'] . '</symbol>';
    }

    return $html;
}

/** شبكة اختيار الأيقونة (أزرار راديو مع معاينة وتسمية عربية). */
function icon_picker(string $selected = 'heart'): string
{
    $html = '<div class="iconpick" role="radiogroup" aria-label="اختيار الأيقونة">';
    foreach (icon_registry() as $key => $icon) {
        $checked = $key === $selected ? ' checked' : '';
        $html .= '<label class="icopt" title="' . htmlspecialchars($icon['label']) . '">'
            . '<input type="radio" name="icon" value="' . htmlspecialchars($key) . '"' . $checked . '>'
            . '<span class="icv">' . icon_svg($key) . '</span>'
            . '<span class="icl">' . htmlspecialchars($icon['label']) . '</span>'
            . '</label>';
    }

    return $html . '</div>';
}

/** أيقونة مستقلة (للمعاينة داخل لوحة الإدارة). */
function icon_svg(string $key, string $class = 'ico'): string
{
    $body = icon_registry()[$key]['body'] ?? icon_registry()['heart']['body'];

    return '<svg class="' . htmlspecialchars($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor"'
        . ' stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
}
