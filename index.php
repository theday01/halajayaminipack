<?php
declare(strict_types=1);

/**
 * الواجهة العامة لمنصة مركز الدعم النفسي والاجتماعي.
 * هذا المشروع مصمم ومطوّر خصيصًا للسيدة هالة جاية، مع خالص الشكر والامتنان
 * للأستاذ ياسين جاية والسيدة هالة جاية على ثقتهما الكريمة ودعمهما المتواصل.
 */

require_once __DIR__ . '/inc/content.php';
require_once __DIR__ . '/inc/icons.php';

if (!is_installed()) {
    setup_required_page();
}

try {
    $content = site_content();
} catch (Throwable $e) {
    setup_required_page();
}
?>
<?php
/* اللغة المختارة سابقًا تُحفظ في كوكي، فلا يُسأل الزائر عنها في كل زيارة */
$savedLang = (string) ($_COOKIE['lang'] ?? '');
if (!in_array($savedLang, languages(), true)) {
    $savedLang = '';
}
$htmlLang = $savedLang === 'fr' ? 'fr' : ($savedLang === 'da' ? 'ar-MA' : 'ar');
$htmlDir  = $savedLang === 'fr' ? 'ltr' : 'rtl';
?>
<!DOCTYPE html>
<html lang="<?= $htmlLang ?>" dir="<?= $htmlDir ?>" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= SITE_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="assets/style.css">
<link rel="stylesheet" href="assets/mobile.css">
</head>
<body>

<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
<symbol id="i-phone" viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.9.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/></symbol>
<symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></symbol>
<symbol id="i-pin" viewBox="0 0 24 24"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/></symbol>
<symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></symbol>
<symbol id="i-video" viewBox="0 0 24 24"><path d="m22 8-6 4 6 4V8z"/><rect x="2" y="6" width="14" height="12" rx="2"/></symbol>
<symbol id="i-cal" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></symbol>
<symbol id="i-menu" viewBox="0 0 24 24"><path d="M3 6h18M3 12h18M3 18h18"/></symbol>
<symbol id="i-x" viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></symbol>
<symbol id="i-moon" viewBox="0 0 24 24"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></symbol>
<symbol id="i-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/></symbol>
<symbol id="i-chat" viewBox="0 0 24 24"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></symbol>
<symbol id="i-people" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></symbol>
<symbol id="i-user" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></symbol>
<symbol id="i-smile" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2M9 9h.01M15 9h.01"/></symbol>
<symbol id="i-wind" viewBox="0 0 24 24"><path d="M9.59 4.59A2 2 0 1 1 11 8H2m10.59 11.41A2 2 0 1 0 14 16H2m15.73-8.27A2.5 2.5 0 1 1 19.5 12H2"/></symbol>
<symbol id="i-refresh" viewBox="0 0 24 24"><path d="M23 4v6h-6M1 20v-6h6"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></symbol>
<symbol id="i-eye" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></symbol>
<symbol id="i-flame" viewBox="0 0 24 24"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.07-2.14-.22-4.05 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.15.43-2.29 1-3a2.5 2.5 0 0 0 2.5 2.5z"/></symbol>
<symbol id="i-zap" viewBox="0 0 24 24"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/></symbol>
<symbol id="i-compass" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="m16.24 7.76-2.12 6.36-6.36 2.12 2.12-6.36 6.36-2.12z"/></symbol>
<symbol id="i-heart" viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></symbol>
<symbol id="i-check" viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></symbol>
<symbol id="i-chev" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></symbol>
<symbol id="i-globe" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></symbol>
<symbol id="i-up" viewBox="0 0 24 24"><path d="m18 15-6-6-6 6"/></symbol>
<symbol id="i-share" viewBox="0 0 24 24"><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="m16 6-4-4-4 4"/><path d="M12 2v13"/></symbol>
<?= icon_symbols(['user', 'people', 'smile', 'wind', 'refresh', 'eye', 'flame', 'moon', 'zap', 'compass', 'heart']) ?>
</defs></svg>
<div class="util">
  <div class="wrap">
    <div class="info">
      <a href="tel:+212676494005"><svg class="ic" aria-hidden="true"><use href="#i-phone"/></svg><span class="ltr">+212 676 494 005</span></a>
      <span class="hh"><svg class="ic" aria-hidden="true"><use href="#i-clock"/></svg><span data-i="hrs"></span></span>
    </div>
    <div class="lang" id="lang">
      <button class="lbtn" id="lbtn" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="lmenu">
        <svg class="ic" aria-hidden="true"><use href="#i-globe"/></svg>
        <span id="lcur">العربية</span>
        <svg class="ic chev" aria-hidden="true"><use href="#i-chev"/></svg>
      </button>
      <ul class="lmenu" id="lmenu" role="listbox" aria-label="اللغة / Langue" hidden>
        <li role="none"><button type="button" role="option" data-l="ar" aria-selected="true"><span>العربية</span><small>Arabic</small><svg class="ic ck" aria-hidden="true"><use href="#i-check"/></svg></button></li>
        <li role="none"><button type="button" role="option" data-l="fr" aria-selected="false"><span>Français</span><small>French</small><svg class="ic ck" aria-hidden="true"><use href="#i-check"/></svg></button></li>
        <li role="none"><button type="button" role="option" data-l="da" aria-selected="false"><span>الدارجة</span><small>المغربية</small><svg class="ic ck" aria-hidden="true"><use href="#i-check"/></svg></button></li>
      </ul>
    </div>
  </div>
</div>

<header class="nb" id="nb">
  <div class="wrap nav">
    <a class="brand" href="#top"><span class="logo"><img src="<?= htmlspecialchars($content['media']['logo']) ?>" alt=""></span><span class="bt"><b data-i="brand"></b><small data-i="bsub"></small></span></a>
    <nav class="links" id="links" aria-label="Main">
      <a href="#about" data-i="n1"></a>
      <a href="#services" data-i="n2"></a>
      <a href="#faq" data-i="n3"></a>
      <a href="#contact" data-i="n4"></a>
    </nav>
    <div class="acts">
      <button class="ibtn th" id="th" type="button"><svg class="ic moon" aria-hidden="true"><use href="#i-moon"/></svg><svg class="ic sun" aria-hidden="true"><use href="#i-sun"/></svg></button>
      <a class="btn nbtn" href="#booking"><svg class="ic" aria-hidden="true"><use href="#i-cal"/></svg><span data-i="nb"></span></a>
      <button class="ibtn bg" id="bg" type="button" aria-expanded="false" aria-controls="links"><svg class="ic" aria-hidden="true"><use href="#i-menu"/></svg></button>
    </div>
  </div>
</header>

<main id="top">
<section class="hero">
  <div class="wrap hg">
    <div class="ht">
      <h1 data-i="h1"></h1>
      <p data-i="hp"></p>
      <div class="row">
        <a class="btn" href="#booking"><svg class="ic" aria-hidden="true"><use href="#i-cal"/></svg><span data-i="nb"></span></a>
        <a class="btn ghost" href="https://wa.me/212676494005" target="_blank" rel="noopener"><svg class="ic" aria-hidden="true"><use href="#i-chat"/></svg><span data-i="hw"></span></a>
      </div>
      <div class="tr">
        <span><svg class="ic" aria-hidden="true"><use href="#i-shield"/></svg><em style="font-style:normal" data-i="hm1"></em></span>
        <span><svg class="ic" aria-hidden="true"><use href="#i-clock"/></svg><em style="font-style:normal" data-i="hrs"></em></span>
      </div>
    </div>
    <div class="hv">
      <div class="arch a3" aria-hidden="true"></div>
      <div class="arch a2" aria-hidden="true"></div>
      <div class="arch a1">
        <img src="<?= htmlspecialchars($content['media']['doctor']) ?>" alt="هالة جاية" decoding="async">
      </div>
      <div class="chip c1"><i><svg class="ic" aria-hidden="true"><use href="#i-shield"/></svg></i><span><b data-i="hc1"></b><small data-i="hc1s"></small></span></div>
      <div class="chip c2"><i><svg class="ic" aria-hidden="true"><use href="#i-video"/></svg></i><span><b data-i="hc2"></b><small data-i="hc2s"></small></span></div>
    </div>
  </div>
</section>

<section id="about">
  <div class="wrap about">
    <div>
      <h2 data-i="ah"></h2>
      <p class="lead" data-i="ap"></p>
      <div class="cr">
        <div><b data-i="ac1t"></b><span data-i="ac1d"></span></div>
        <div><b data-i="ac2t"></b><span data-i="ac2d"></span></div>
        <div><b data-i="ac2t"></b><span data-i="ac3d"></span></div>
      </div>
      <div class="tags"><span data-i="at1"></span><span data-i="at2"></span><span data-i="at3"></span></div>
    </div>
    <figure class="qp">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9.5 5C5.9 6.2 3.5 9.3 3.5 13.2V19h6.3v-6.3H6.6c.1-2.4 1.4-4.2 3.6-5.2L9.5 5zm10 0c-3.6 1.2-6 4.3-6 8.2V19h6.3v-6.3h-3.2c.1-2.4 1.4-4.2 3.6-5.2L19.5 5z"/></svg>
      <blockquote data-i="aq"></blockquote>
      <figcaption data-i="ah"></figcaption>
    </figure>
  </div>
</section>

<section id="services">
  <div class="wrap">
    <div class="sh">
      <div><h2 data-i="sh"></h2><p class="sub" data-i="ss"></p></div>
      <div class="arrows">
        <button class="ibtn" id="sp" type="button"><svg class="ic" aria-hidden="true"><use href="#i-chev"/></svg></button>
        <button class="ibtn nx" id="sn" type="button"><svg class="ic" aria-hidden="true"><use href="#i-chev"/></svg></button>
      </div>
    </div>
    <div class="rail" id="rail" tabindex="0" role="region"></div>
    <div class="prog" aria-hidden="true"><i id="pg"></i></div>
  </div>
</section>

<section id="booking">
  <div class="wrap">
    <h2 data-i="bh"></h2>
    <p class="sub" data-i="bs"></p>
    <div class="book">
      <div>
        <h3 data-i="b1"></h3>
        <div class="days" id="days"></div>
        <h3 data-i="b2"></h3>
        <div class="times" id="times"></div>
        <div class="legend"><span><i></i><em style="font-style:normal" data-i="av"></em></span><span><i class="b"></i><em style="font-style:normal" data-i="bk"></em></span></div>
      </div>
      <div class="f">
        <h3 data-i="b3"></h3>
        <div class="sum" id="sum">-</div>
        <label for="nm" data-i="nl"></label>
        <input id="nm" autocomplete="name">
        <label for="ph" data-i="pl"></label>
        <input id="ph" type="tel" inputmode="tel" placeholder="06 00 00 00 00" dir="ltr" style="text-align:left" autocomplete="tel">
        <label for="cin" data-i="cl"></label>
        <input id="cin" dir="ltr" style="text-align:left;text-transform:uppercase" maxlength="8" placeholder="AB123456" autocomplete="off" spellcheck="false">
        <div class="res" id="res" role="status" aria-live="polite"></div>
        <button class="btn" id="go" disabled data-i="go"></button>
        <a class="btn" id="wago" href="#" target="_blank" rel="noopener" hidden data-i="wab"></a>
        <p class="hint" id="hint"></p>
      </div>
    </div>
  </div>
</section>

<section id="faq">
  <div class="wrap">
    <h2 data-i="fh"></h2>
    <p class="sub" data-i="fs"></p>
    <div id="faqList"></div>
  </div>
</section>

<section id="contact">
  <div class="wrap">
    <h2 data-i="ch"></h2>
    <p class="sub" data-i="cs"></p>
    <div class="cards">
      <div class="c"><span class="ic2"><svg class="ic" aria-hidden="true"><use href="#i-chat"/></svg></span><h3 data-i="cw"></h3><p class="ltr">+212 676 494 005<button class="cpc" id="cpc" type="button" data-i="cp"></button><button class="cpc icb" id="shb" type="button" hidden aria-label="share"><svg class="ic" aria-hidden="true"><use href="#i-share"/></svg></button></p><a class="btn" href="https://wa.me/212676494005" target="_blank" rel="noopener" data-i="cwb"></a></div>
      <div class="c"><span class="ic2"><svg class="ic" aria-hidden="true"><use href="#i-pin"/></svg></span><h3><a href="https://www.google.com/maps/place/33%C2%B053'35.4%22N+6%C2%B018'50.3%22W/@33.893169,-6.3146111,237m/data=!3m2!1e3!4b1!4m13!1m8!3m7!1s0xda0ceb6ac75ef1b:0xcbccf252f4d75d31!2sTiflet!3b1!8m2!3d33.8954803!4d-6.3207151!16s%2Fm%2F03nsl61!3m3!8m2!3d33.893169!4d-6.313966!5m1!1e4" target="_blank" rel="noopener" data-i="ca" title="اعرض المكان في خرائط جوجل"></a></h3><p data-i="cav"></p></div>
      <div class="c"><span class="ic2"><svg class="ic" aria-hidden="true"><use href="#i-clock"/></svg></span><h3 data-i="co"></h3><p data-i="cov"></p></div>
    </div>
  </div>
</section>

</main>

<footer>
  <div class="wrap fg">
    <div>
      <a class="brand" href="#top"><span class="logo"><img src="<?= htmlspecialchars($content['media']['logo']) ?>" alt=""></span><span class="bt"><b data-i="brand"></b></span></a>
      <p class="fd" data-i="fd"></p>
      <a class="fbtn" href="https://wa.me/212676494005" target="_blank" rel="noopener"><svg class="ic" aria-hidden="true"><use href="#i-chat"/></svg><span data-i="cwb"></span> WhatsApp</a>
    </div>
    <div class="fl">
      <h4 data-i="n2"></h4>
      <div class="flg" id="flsv"></div>
    </div>
    <div class="fl">
      <h4 data-i="fl1"></h4>
      <a href="#about" data-i="n1"></a><a href="#booking" data-i="nb"></a><a href="#faq" data-i="n3"></a><a href="#contact" data-i="n4"></a>
    </div>
    <div>
      <h4 data-i="fl3"></h4>
      <div class="ci"><svg class="ic" aria-hidden="true"><use href="#i-phone"/></svg><span class="ltr">+212 676 494 005</span></div>
      <div class="ci"><svg class="ic" aria-hidden="true"><use href="#i-pin"/></svg><span data-i="cav"></span></div>
      <div class="ci"><svg class="ic" aria-hidden="true"><use href="#i-clock"/></svg><span data-i="hrs"></span></div>
    </div>
  </div>
  <div class="wrap fb"><span data-i="copy"></span><span class="dev">تصميم وتطوير الموقع: <?= htmlspecialchars(DEVELOPER) ?></span><span data-i="fn"></span></div>
</footer>

<button class="tbtn" id="tbtn" type="button"><svg class="ic" aria-hidden="true"><use href="#i-up"/></svg></button>
<div class="fab"><a class="w" href="https://wa.me/212676494005" target="_blank" rel="noopener"><i><svg class="ic" aria-hidden="true"><use href="#i-chat"/></svg></i><span data-i="fw"></span></a><a class="k" href="#booking"><i><svg class="ic" aria-hidden="true"><use href="#i-cal"/></svg></i><span data-i="fk"></span></a></div>

<div class="lg" id="lg" role="dialog" aria-modal="true" aria-labelledby="lgt" hidden>
  <div class="lgc">
    <span class="logo"><img src="<?= htmlspecialchars($content['media']['logo']) ?>" alt=""></span>
    <h2 class="lgh" id="lgt"><span lang="ar">اختر لغتك</span><span lang="fr" dir="ltr">Choisissez votre langue</span><span lang="ar-MA">ختار اللغة ديالك</span></h2>
    <div class="lgb">
      <button type="button" data-pick="ar"><b>العربية</b><small>Arabic</small></button>
      <button type="button" data-pick="fr"><b>Français</b><small>French</small></button>
      <button type="button" data-pick="da"><b>الدارجة</b><small>المغربية</small></button>
    </div>
  </div>
</div>

<script>window.HALA_CONTENT=<?= json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<script>
const MA=['يناير','فبراير','مارس','أبريل','ماي','يونيو','يوليوز','غشت','شتنبر','أكتوبر','نونبر','دجنبر'];
const DA=['الأحد','الاثنين','الثلاثاء','الأربعاء','الخميس','الجمعة','السبت'];
const L={
ar:{dir:'rtl',days:DA,months:MA,sep:'، ',
 msg:(d,t,n,p,c)=>'السلام عليكم، أريد حجز موعد يوم '+d+' على الساعة '+t+'.\nالاسم: '+n+'\nرقم البطاقة الوطنية: '+c+'\nالهاتف: '+p,
 t:{hrs:'من الاثنين إلى السبت، 9:00 – 18:00',brand:'مركز الدعم النفسي والاجتماعي',n1:'عن الطبيبة',n2:'الخدمات',n3:'الأسئلة',n4:'اتصل بنا',nb:'احجز موعدك',tm:'تبديل الوضع',
 h1:'مساحة هادئة تبدأ منها رحلة التعافي',hp:'جلسات نفسية سرّية مع هالة جاية، في المركز بتيفلت أو عبر مكالمة فيديو من منزلك.',hw:'راسلنا على واتساب',
 ah:'هالة جاية',ap:'حاصلة على ماستر في علم النفس الصحي الإكلينيكي، مع تدريبات ميدانية بالمستشفى العسكري في تخصص الطب النفسي، ومستشفى الرازي في تخصص طب الأطفال. متخصصة في المواكبة النفسية للأفراد والأسر، ومرافقتهم نحو التوازن والتعافي النفسي، بالاعتماد على مقاربات علاجية حديثة قائمة على أسس علمية، من بينها العلاج المعرفي السلوكي (CBT) والعلاج المتمركز حول الصدمات النفسية، ضمن فضاء مهني آمن يحترم السرية والخصوصية.',aq:'كل رحلة تعافٍ تبدأ بخطوة صغيرة، داخل مساحة آمنة تُسمع فيها دون حكم.',
 sh:'كيف يمكنني مساعدتك',ss:'مرّر أو اسحب لاكتشاف الخدمات والأسعار.',
 s1:'القلق والتوتر',d1:'فهم أسبابه وتعلّم أدوات عملية للتهدئة.',s2:'الاكتئاب وتقلّب المزاج',d2:'مرافقة تدريجية لاستعادة الطاقة والاهتمام.',s3:'الصدمات النفسية',d3:'مساحة آمنة للتعافي بإيقاعك الخاص.',
 s4:'العلاج المعرفي السلوكي',d4:'تغيير الأفكار والعادات التي تثقل يومك.',s5:'العلاقات والأسرة',d5:'تحسين التواصل ومعالجة الخلافات.',s6:'ضغوط العمل والدراسة',d6:'تنظيم الضغط ومنع الاحتراق النفسي.',
 bh:'احجز موعدك',bs:'اختر اليوم والوقت المتاح ثم أكّد حجزك.',b1:'1. اختر اليوم',b2:'2. اختر الوقت',b3:'3. موعدك',av:'متاح',bk:'محجوز',nl:'الاسم الكامل',pl:'رقم الهاتف',go:'تأكيد الحجز',
 h0:'اختر وقتًا متاحًا للمتابعة',h1x:'أدخل اسمك ورقم هاتفك ورقم بطاقتك الوطنية',h2x:'جاهز، اضغط للتأكيد عبر واتساب',
 fh:'أسئلة شائعة',fs:'إجابات سريعة قبل موعدك الأول.',
 
 ch:'يسعدنا سماعك',cs:'تواصل معنا بالطريقة التي تناسبك.',cw:'واتساب',cwb:'راسلنا',ca:'العنوان',cav:'إقامة النرجس، شقة 4، قرب طاكسيات الكاموني، تيفلت',co:'أوقات العمل',cov:'من الاثنين إلى السبت<br>من 9:00 إلى 18:00',
 bsub:'هالة جاية، تيفلت',mn:'القائمة',hm1:'سرّية تامة',hc1:'سرّية تامة',hc1s:'خصوصيتك مصونة بالكامل',hc2:'جلسة عبر الفيديو',hc2s:'من منزلك',ac1t:'ماستر',ac1d:'علم النفس الصحي الإكلينيكي',ac2t:'تدريب ميداني',ac2d:'المستشفى العسكري، الطب النفسي',ac3d:'مستشفى الرازي، طب الأطفال',at1:'العلاج المعرفي السلوكي (CBT)',at2:'العلاج المتمركز حول الصدمات',at3:'المواكبة النفسية للأفراد والأسر',fd:'فضاء للاستماع والمواكبة النفسية في تيفلت، بجلسات حضورية أو عن بُعد، في إطار مهني يحترم خصوصيتك.',fl1:'روابط سريعة',fl3:'تواصل معنا',fn:'في حالات الطوارئ النفسية، توجّه إلى أقرب مستعجلات.',
 cl:'رقم البطاقة الوطنية',okb:(d,t)=>'تم تسجيل حجزك فعليًا يوم '+d+' على الساعة '+t+'. أرسل الرسالة الجاهزة على واتساب ليصلك تأكيد الطبيبة.',dupb:(d,t)=>'رقم البطاقة الوطنية هذا مسجّل مسبقًا بحجز يوم '+d+' على الساعة '+t+'. إن أردت تغيير الموعد أو حجز موعد آخر، تواصل مع الطبيبة عبر واتساب.',tkb:'هذا الموعد حُجز للتوّ، اختر وقتًا آخر من فضلك.',err:'تعذّر إتمام الحجز الآن. تحقق من اتصالك بالإنترنت ثم حاول مرة أخرى.',wab:'تأكيد عبر واتساب',wat:'سيُفتح واتساب تلقائيًا بعد 5 ثوانٍ لإرسال رسالتك.',cp:'نسخ',copied:'تم نسخ الرقم',shr:'مشاركة',tt:'العودة للأعلى',
 copy:'© <?= date('Y') ?> مركز الدعم النفسي والاجتماعي',fw:'واتساب',fk:'احجز'}},
da:{dir:'rtl',days:DA,months:MA,sep:'، ',
 msg:(d,t,n,p,c)=>'سلام، بغيت نحجز موعد نهار '+d+' فالساعة '+t+'.\nالسمية: '+n+'\nرقم البطاقة الوطنية: '+c+'\nالتيليفون: '+p,
 t:{hrs:'من الاثنين للسبت، 9:00 – 18:00',brand:'مركز الدعم النفسي والاجتماعي',n1:'على الطبيبة',n2:'الخدمات',n3:'الأسئلة',n4:'تاصل بنا',nb:'احجز موعدك',tm:'بدّل الوضع',
 h1:'بلاصة هادئة تبدا منها رحلة الراحة',hp:'جلسات نفسية سرية مع هالة جاية، فالمركز ف تيفلت ولا بالفيديو من دارك.',hw:'كتب لينا فواتساب',
 ah:'هالة جاية',ap:'حاصلة على ماستر فعلم النفس الصحي الإكلينيكي، مع تداريب ميدانية فالمستشفى العسكري فتخصص الطب النفسي، ومستشفى الرازي فتخصص طب الأطفال. متخصصة فالمواكبة النفسية للأفراد والأسر، وكترافقهم نحو التوازن والتعافي النفسي، بالاعتماد على مقاربات علاجية حديثة قايمة على أسس علمية، من بينها العلاج المعرفي السلوكي (CBT) والعلاج المتمركز على الصدمات النفسية، فإطار مهني آمن كيحترم السرية والخصوصية.',aq:'كل رحلة تعافي كتبدا بخطوة صغيرة، فبلاصة آمنة كتتسمع فيها بلا حكم.',
 sh:'كيفاش نقدر نعاونك',ss:'جر ولا سحب باش تكتاشف الخدمات والأثمنة.',
 s1:'القلق والتوتر',d1:'نفهمو سباباه ونتعلمو وسائل عملية باش نهدّأو.',s2:'الاكتئاب وتقلب المزاج',d2:'مرافقة شوية بشوية باش ترجع ليك الطاقة.',s3:'الصدمات النفسية',d3:'بلاصة آمنة كتتعافى فيها بالإيقاع ديالك.',
 s4:'العلاج المعرفي السلوكي',d4:'نبدلو الأفكار والعادات اللي كتثقل عليك.',s5:'العلاقات والأسرة',d5:'نحسنو التواصل ونحلو المشاكل.',s6:'ضغوط الخدمة والقراية',d6:'ننظمو الضغط ونتفاداو الاحتراق النفسي.',
 bh:'احجز موعدك',bs:'اختار النهار والوقت المتاح ومن بعد أكد الحجز ديالك.',b1:'1. اختار النهار',b2:'2. اختار الوقت',b3:'3. موعدك',av:'متاح',bk:'محجوز',nl:'الاسم الكامل',pl:'رقم الهاتف',go:'تأكيد الحجز',
 h0:'اختار وقت متاح باش تكمل',h1x:'دخل السمية ورقم التيليفون ورقم البطاقة الوطنية',h2x:'واجد، كليكي باش تأكد فواتساب',
 fh:'أسئلة كتتعاود',fs:'أجوبة سريعة قبل الموعد الأول ديالك.',
 
 ch:'يسعدنا نسمعوك',cs:'تاصل بنا بالطريقة اللي كتناسبك.',cw:'واتساب',cwb:'كتب لينا',ca:'العنوان',cav:'إقامة النرجس، شقة 4، حدا طاكسيات الكاموني، تيفلت',co:'أوقات الخدمة',cov:'من الاثنين للسبت<br>من 9:00 حتى 18:00',
 bsub:'هالة جاية، تيفلت',mn:'القائمة',hm1:'سرية تامة',hc1:'سرية تامة',hc1s:'الخصوصية ديالك محفوظة',hc2:'جلسة بالفيديو',hc2s:'من دارك',ac1t:'ماستر',ac1d:'علم النفس الصحي الإكلينيكي',ac2t:'تداريب ميدانية',ac2d:'المستشفى العسكري، الطب النفسي',ac3d:'مستشفى الرازي، طب الأطفال',at1:'العلاج المعرفي السلوكي (CBT)',at2:'العلاج المتمركز على الصدمات',at3:'المواكبة النفسية للأفراد والأسر',fd:'بلاصة للسماع والمواكبة النفسية ف تيفلت، بجلسات حضورية ولا عن بعد، فإطار مهني كيحترم الخصوصية ديالك.',fl1:'روابط سريعة',fl3:'تاصل بنا',fn:'فحالات الطوارئ النفسية، سير لأقرب مستعجلات.',
 cl:'رقم البطاقة الوطنية',okb:(d,t)=>'تسجل الحجز ديالك فعليًا نهار '+d+' فالساعة '+t+'. صيفط الرسالة الواجدة فواتساب باش يجيك تأكيد الطبيبة.',dupb:(d,t)=>'رقم البطاقة الوطنية هادا مسجل من قبل بحجز نهار '+d+' فالساعة '+t+'. إلا بغيت تبدل الموعد ولا تحجز موعد آخر، تاصل بالطبيبة فواتساب.',tkb:'هاد الوقت تحجز دابا، اختار وقت آخر عافاك.',err:'ما قدرناش نسجلو الحجز دابا. تشيك على الكونيكسيون ديالك وعاود جرّب.',wab:'أكد عبر واتساب',wat:'واتساب غادي يفتح بوحدو من بعد 5 ثواني باش تصيفط الرسالة.',cp:'نسخ',copied:'تنسخ الرقم',shr:'شارك',tt:'عاود لفوق',
 copy:'© <?= date('Y') ?> مركز الدعم النفسي والاجتماعي',fw:'واتساب',fk:'احجز'}},
fr:{dir:'ltr',days:['dimanche','lundi','mardi','mercredi','jeudi','vendredi','samedi'],months:['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'],sep:', ',
 msg:(d,t,n,p,c)=>'Bonjour, je souhaite réserver un rendez-vous le '+d+' à '+t+'.\nNom : '+n+'\nCIN : '+c+'\nTéléphone : '+p,
 t:{hrs:'Du lundi au samedi, 9h00 – 18h00',brand:'Centre de soutien psychologique et social',n1:'À propos',n2:'Services',n3:'Questions',n4:'Contact',nb:'Prendre rendez-vous',tm:'Changer de thème',
 h1:'Un espace calme pour commencer à aller mieux',hp:'Séances psychologiques confidentielles avec Hala Jaya, au centre à Tiflet ou en visio depuis chez vous.',hw:'Écrire sur WhatsApp',
 ah:'Hala Jaya',ap:'Titulaire d’un master en psychologie de la santé clinique, avec des stages de terrain à l’hôpital militaire en psychiatrie et à l’hôpital Ar-Razi en pédiatrie. Spécialisée dans l’accompagnement psychologique des individus et des familles vers l’équilibre et le rétablissement, grâce à des approches thérapeutiques modernes fondées sur des bases scientifiques, notamment la thérapie cognitivo-comportementale (TCC) et la thérapie centrée sur les traumatismes psychiques, dans un cadre professionnel sûr qui respecte la confidentialité et la vie privée.',aq:'Chaque parcours de guérison commence par un petit pas, dans un espace sûr où l’on est écouté sans jugement.',
 sh:'Comment je peux vous aider',ss:'Faites défiler pour découvrir les services et les tarifs.',
 s1:'Anxiété et stress',d1:'Comprendre ses causes et apprendre des outils concrets d’apaisement.',s2:'Dépression et variations d’humeur',d2:'Un accompagnement progressif pour retrouver énergie et intérêt.',s3:'Traumatismes',d3:'Un espace sûr pour se reconstruire à votre rythme.',
 s4:'Thérapie cognitivo-comportementale',d4:'Changer les pensées et habitudes qui pèsent sur le quotidien.',s5:'Couple et famille',d5:'Améliorer la communication et apaiser les conflits.',s6:'Stress au travail et aux études',d6:'Gérer la pression et prévenir l’épuisement.',
 bh:'Prenez rendez-vous',bs:'Choisissez le jour et l’heure disponibles, puis confirmez.',b1:'1. Choisissez le jour',b2:'2. Choisissez l’heure',b3:'3. Votre rendez-vous',av:'Disponible',bk:'Réservé',nl:'Nom complet',pl:'Téléphone',go:'Confirmer la réservation',
 h0:'Choisissez une heure disponible pour continuer',h1x:'Saisissez votre nom, votre téléphone et votre CIN',h2x:'Prêt, confirmez via WhatsApp',
 fh:'Questions fréquentes',fs:'Réponses rapides avant votre premier rendez-vous.',
 
 ch:'Nous sommes à votre écoute',cs:'Contactez-nous comme vous préférez.',cw:'WhatsApp',cwb:'Écrire',ca:'Adresse',cav:'Résidence Narjis, appartement 4, près des taxis Kamouni, Tiflet',co:'Horaires',cov:'Du lundi au samedi<br>de 9h00 à 18h00',
 bsub:'Hala Jaya, Tiflet',mn:'Menu',hm1:'Confidentialité totale',hc1:'Confidentialité totale',hc1s:'Votre vie privée est protégée',hc2:'Séance en visio',hc2s:'depuis chez vous',ac1t:'Master',ac1d:'Psychologie de la santé clinique',ac2t:'Stage clinique',ac2d:'Hôpital militaire, psychiatrie',ac3d:'Hôpital Ar-Razi, pédiatrie',at1:'Thérapie cognitivo-comportementale (TCC)',at2:'Thérapie centrée sur les traumatismes',at3:'Accompagnement des individus et des familles',fd:'Un espace d’écoute et d’accompagnement psychologique à Tiflet, en séances au centre ou à distance, dans un cadre professionnel qui respecte votre vie privée.',fl1:'Navigation',fl3:'Contact',fn:'En cas d’urgence psychologique, rendez-vous aux urgences les plus proches.',
 cl:'Numéro de la carte nationale (CIN)',okb:(d,t)=>'Votre rendez-vous du '+d+' à '+t+' est bien enregistré. Envoyez le message pré-rempli sur WhatsApp pour recevoir la confirmation de la praticienne.',dupb:(d,t)=>'Ce numéro de CIN a déjà un rendez-vous le '+d+' à '+t+'. Pour modifier ce rendez-vous ou en prendre un autre, contactez la praticienne sur WhatsApp.',tkb:'Ce créneau vient d’être réservé, merci d’en choisir un autre.',err:'La réservation n’a pas pu être enregistrée. Vérifiez votre connexion puis réessayez.',wab:'Confirmer via WhatsApp',wat:'WhatsApp s’ouvrira automatiquement dans 5 secondes pour envoyer votre message.',cp:'Copier',copied:'Numéro copié',shr:'Partager',tt:'Haut de page',
 copy:'© <?= date('Y') ?> Centre de soutien psychologique et social',fw:'WhatsApp',fk:'Réserver'}}
};

const CONTENT=window.HALA_CONTENT||{faq:{},services:{},hours:{},closed:[],slots:[],horizon:21,media:{}};
const WA='<?= WHATSAPP ?>';
const SVC={ar:{min:'دقيقة',cur:'درهم',pv:'السابق',nx:'التالي',lbl:'الخدمات'},da:{min:'دقيقة',cur:'درهم',pv:'السابق',nx:'التالي',lbl:'الخدمات'},fr:{min:'min',cur:'MAD',pv:'Précédent',nx:'Suivant',lbl:'Services'}};
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const ICN=n=>'<svg class="ic" aria-hidden="true"><use href="#i-'+n+'"/></svg>';
const svcList=()=>CONTENT.services[lang]||[];
function renderServices(){
  const T=SVC[lang],rail=$('rail'),list=svcList();
  rail.setAttribute('aria-label',T.lbl);
  $('sp').setAttribute('aria-label',T.pv);$('sn').setAttribute('aria-label',T.nx);
  rail.innerHTML=list.map(x=>'<article class="sv"><div class="svt"><span class="svi">'+ICN(esc(x.icon))+'</span><span class="tag">'+esc(x.tag)+'</span></div>'
    +'<h3>'+esc(x.title)+'</h3><p>'+esc(x.desc)+'</p>'
    +'<div class="svb"><span class="dur">'+ICN('clock')+x.minutes+' '+T.min+'</span><span class="pr"><b>'+x.price+'</b><small>'+T.cur+'</small></span></div></article>').join('');
  railUpd();
}
function renderFaq(){
  const list=CONTENT.faq[lang]||[];
  $('faqList').innerHTML=list.map(x=>'<details><summary>'+esc(x.q)+'</summary><p>'+esc(x.a)+'</p></details>').join('');
}
function hoursText(){
  const H=CONTENT.hours||{},D=L[lang].days,order=[1,2,3,4,5,6,0],groups=[];
  for(let i=0;i<order.length;){
    const d=order[i],cfg=H[d];
    if(!cfg||!cfg.open){i++;continue}
    let j=i;
    while(j+1<order.length&&H[order[j+1]]&&H[order[j+1]].open&&H[order[j+1]].from===cfg.from&&H[order[j+1]].to===cfg.to)j++;
    const a=D[d],b=D[order[j]];
    const label=a===b?a:(lang==='fr'?'Du '+a+' au '+b:'من '+a+' إلى '+b);
    groups.push(label+' '+cfg.from+' – '+cfg.to);
    i=j+1;
  }
  return groups.join(' · ') || (lang === 'fr' ? 'Fermé' : 'مغلق');
}
function railUpd(){
  const r=$('rail'),max=r.scrollWidth-r.clientWidth,p=max>0?Math.min(1,Math.abs(r.scrollLeft)/max):0,w=r.scrollWidth?r.clientWidth/r.scrollWidth:1;
  $('pg').style.width=Math.max(12,w*100)+'%';$('pg').style.marginInlineStart=(p*(100-Math.max(12,w*100)))+'%';
  $('sp').disabled=p<=0.01;$('sn').disabled=p>=0.99;
}

const $=id=>document.getElementById(id);
const root=document.documentElement;
const store={get(k){try{return localStorage.getItem(k)}catch(e){return null}},set(k,v){try{localStorage.setItem(k,v)}catch(e){}}};
/* اللغة المحفوظة: كوكي يقرأه الخادم + localStorage كنسخة احتياطية */
const saveLang=v=>{store.set('lang',v);try{document.cookie='lang='+v+';path=/;max-age=31536000;SameSite=Lax'}catch(e){}};
const SAVED_LANG=<?= json_encode($savedLang, JSON_UNESCAPED_UNICODE) ?>;
let lang=SAVED_LANG||store.get('lang');
if(!L[lang])lang='';
const needPick=!lang;
if(needPick)lang='ar';
if(!SAVED_LANG&&!needPick)saveLang(lang);
let theme=store.get('theme');
if(theme!=='dark'&&theme!=='light')theme='light';
const p2=n=>String(n).padStart(2,'0');
const iso=d=>d.getFullYear()+'-'+p2(d.getMonth()+1)+'-'+p2(d.getDate());
let day=null,time=null,days=[],slots=(CONTENT.slots||[]).slice();
const d0=new Date(),closedDays=new Set(CONTENT.closed||[]);
for(let i=0;days.length<6&&i<(CONTENT.horizon||21);i++){const d=new Date(d0.getFullYear(),d0.getMonth(),d0.getDate()+i);if(!closedDays.has(iso(d)))days.push(d)}
/* الحجز الفعلي: المواعيد محفوظة على الخادم، والمدة والراحة من إعدادات الإدارة */
let taken=new Set(),slotReq=null;
function fmtISO(s){const a=s.split('-').map(Number),x=new Date(a[0],a[1]-1,a[2]);return L[lang].days[x.getDay()]+' '+a[2]+' '+L[lang].months[a[1]-1]}
async function loadSlots(){
  if(day===null){taken=new Set();slotReq=null;renderTimes();return}
  const ds=iso(days[day]);slotReq=ds;
  try{
    const r=await fetch('api/slots.php?date='+encodeURIComponent(ds),{headers:{'Accept':'application/json'},cache:'no-store'});
    const j=await r.json();
    if(slotReq!==ds)return;
    taken=new Set(j&&j.ok&&Array.isArray(j.taken)?j.taken:[]);
    if(j&&j.ok&&Array.isArray(j.slots)&&j.slots.length)slots=j.slots;
  }catch(e){if(slotReq!==ds)return;taken=new Set()}
  renderTimes();
}
function applyTheme(){root.dataset.theme=theme}
function applyLang(){
  const C=L[lang];
  root.lang=lang==='da'?'ar-MA':lang;root.dir=C.dir;
  document.querySelectorAll('[data-i]').forEach(e=>{e.innerHTML=C.t[e.dataset.i]});
  $('th').setAttribute('aria-label',C.t.tm);$('th').title=C.t.tm;$('bg').setAttribute('aria-label',C.t.mn);
  $('tbtn').setAttribute('aria-label',C.t.tt);$('tbtn').title=C.t.tt;
  document.title=C.t.brand;
  syncLangMenu();
  $('flsv').innerHTML=svcList().map(x=>'<a href="#services">'+esc(x.title)+'</a>').join('');
  const ht=hoursText();
  document.querySelectorAll('[data-i="hrs"]').forEach(e=>e.textContent=ht);
  const cov=$('cov');if(cov)cov.textContent=ht;
  renderFaq();renderDays();renderTimes();renderServices();upd();loadSlots();
}
function renderDays(){
  $('days').innerHTML='';
  days.forEach((d,i)=>{const b=document.createElement('button');b.className='day';b.setAttribute('aria-pressed',day===i);
    b.innerHTML=L[lang].days[d.getDay()]+'<b>'+d.getDate()+'</b>';
    b.onclick=()=>{day=i;time=null;hideRes();renderDays();renderTimes();upd();loadSlots()};$('days').appendChild(b)});
}
function renderTimes(){
  $('times').innerHTML='';
  const now=new Date(),ds=day===null?null:iso(days[day]),isToday=ds===iso(now),T=L[lang].t;
  slots.forEach(sl=>{
    const b=document.createElement('button');b.className='t';b.textContent=sl;
    const hm=sl.split(':').map(Number),past=!!isToday&&(hm[0]<now.getHours()||(hm[0]===now.getHours()&&hm[1]<=now.getMinutes()));
    const busy=!!ds&&taken.has(sl);
    b.disabled=day===null||past||busy;
    b.setAttribute('aria-pressed',time===sl);
    b.setAttribute('aria-label',sl+(busy?' — '+T.bk:''));
    b.onclick=()=>{time=sl;hideRes();renderTimes();upd()};
    $('times').appendChild(b);
  });
}
function label(){const C=L[lang],d=days[day];return C.days[d.getDay()]+' '+d.getDate()+' '+C.months[d.getMonth()]}
function showRes(kind,msg){const r=$('res');r.className='res show '+kind;r.textContent=msg}
function hideRes(){$('wago').hidden=true;const r=$('res');r.className='res';r.textContent=''}
function upd(){
  const C=L[lang],ok=day!==null&&time!==null,name=$('nm').value.trim(),ph=$('ph').value.replace(/\D/g,''),cin=$('cin').value.trim().toUpperCase();
  $('sum').textContent=ok?label()+C.sep+time:'-';
  const ready=ok&&name.length>1&&ph.length>=9&&/^[A-Z]{1,2}\d{5,6}$/.test(cin);
  $('go').disabled=!ready;
  $('hint').textContent=!ok?C.t.h0:ready?C.t.h2x:C.t.h1x;
}
$('nm').oninput=$('ph').oninput=$('cin').oninput=()=>{hideRes();upd()};
$('go').onclick=async()=>{
  if(day===null||time===null)return;
  const C=L[lang],name=$('nm').value.trim(),ph=$('ph').value.trim(),cin=$('cin').value.trim().toUpperCase(),ds=iso(days[day]),slot=time,dlabel=label();
  $('go').disabled=true;
  try{
    const r=await fetch('api/book.php',{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({name:name,phone:ph,cin:cin,date:ds,time:slot})});
    const j=await r.json();
    if(j&&j.ok){
      const wurl='https://wa.me/'+WA+'?text='+encodeURIComponent(C.msg(dlabel,slot,name,ph,cin));
      showRes('ok',C.t.okb(dlabel,slot)+' '+C.t.wat);
      const wg=$('wago');wg.href=wurl;wg.hidden=false;
      setTimeout(()=>{try{window.open(wurl,'_blank','noopener')}catch(e){}},5000);
      day=null;time=null;$('nm').value='';$('ph').value='';$('cin').value='';
      renderDays();upd();loadSlots();
      return;
    }
    if(j&&j.code==='duplicate'&&j.prev){showRes('warn',C.t.dupb(fmtISO(j.prev.date),j.prev.time))}
    else if(j&&j.code==='taken'){time=null;renderTimes();showRes('warn',C.t.tkb);loadSlots()}
    else{showRes('warn',C.t.err)}
  }catch(e){showRes('warn',C.t.err)}
  upd();
};
$('th').onclick=()=>{theme=theme==='dark'?'light':'dark';store.set('theme',theme);applyTheme()};
document.querySelectorAll('[data-l]').forEach(b=>b.onclick=()=>{lang=b.dataset.l;saveLang(lang);applyLang();closeLang()});
/* language dropdown */
const langBox=$('lang'),lbtn=$('lbtn'),lmenu=$('lmenu');
const LNAME={ar:'العربية',da:'الدارجة',fr:'Français'};
function syncLangMenu(){
  $('lcur').textContent=LNAME[lang]||LNAME.ar;
  lmenu.querySelectorAll('[data-l]').forEach(b=>b.setAttribute('aria-selected',b.dataset.l===lang));
}
function closeLang(toBtn){
  langBox.classList.remove('open');lbtn.setAttribute('aria-expanded','false');lmenu.hidden=true;
  if(toBtn)lbtn.focus();
}
lbtn.onclick=()=>{
  const open=!langBox.classList.contains('open');
  langBox.classList.toggle('open',open);lbtn.setAttribute('aria-expanded',open);lmenu.hidden=!open;
  if(open){const s=lmenu.querySelector('[aria-selected="true"]');if(s)s.focus()}
};
lmenu.addEventListener('keydown',e=>{
  const bs=[...lmenu.querySelectorAll('[data-l]')],i=bs.indexOf(document.activeElement);
  if(e.key==='Escape'){closeLang(true);return}
  if(e.key==='ArrowDown'||e.key==='ArrowUp'){const n=e.key==='ArrowDown'?(i+1)%bs.length:(i<=0?bs.length-1:i-1);bs[n].focus();e.preventDefault()}
});
document.addEventListener('click',e=>{if(!langBox.contains(e.target))closeLang()});
const nb=$('nb');
$('bg').onclick=()=>{const o=nb.classList.toggle('open');$('bg').setAttribute('aria-expanded',o)};
document.querySelectorAll('#links a').forEach(a=>a.addEventListener('click',()=>{nb.classList.remove('open');$('bg').setAttribute('aria-expanded','false')}));
const onScroll=()=>nb.classList.toggle('sc',scrollY>8);addEventListener('scroll',onScroll,{passive:true});onScroll();
if('IntersectionObserver' in window){
  const links=[...document.querySelectorAll('#links a')];
  const io=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){links.forEach(a=>a.setAttribute('aria-current',a.getAttribute('href')==='#'+e.target.id))}}),{rootMargin:'-40% 0px -55% 0px'});
  ['about','services','faq','contact'].forEach(id=>{const s=document.getElementById(id);if(s)io.observe(s)});
}

const rail=$('rail');
const stepW=()=>{const c=rail.querySelector('.sv');return (c?c.getBoundingClientRect().width:300)+16};
const rtl=()=>getComputedStyle(rail).direction==='rtl'?-1:1;
$('sn').onclick=()=>rail.scrollBy({left:rtl()*stepW(),behavior:'smooth'});
$('sp').onclick=()=>rail.scrollBy({left:-rtl()*stepW(),behavior:'smooth'});
rail.addEventListener('scroll',railUpd,{passive:true});addEventListener('resize',railUpd);
let dn=false,sx=0,sl=0;
rail.addEventListener('pointerdown',e=>{if(e.pointerType!=='mouse')return;dn=true;sx=e.clientX;sl=rail.scrollLeft;rail.classList.add('drag')});
addEventListener('pointermove',e=>{if(dn)rail.scrollLeft=sl-(e.clientX-sx)});
addEventListener('pointerup',()=>{if(dn){dn=false;rail.classList.remove('drag')}});

const lgEl=$('lg'),picks=[...lgEl.querySelectorAll('[data-pick]')];
function closeLg(l){lang=l;saveLang(l);applyLang();lgEl.hidden=true;document.body.style.overflow=''}
picks.forEach(b=>b.onclick=()=>closeLg(b.dataset.pick));
lgEl.addEventListener('keydown',e=>{
  if(e.key==='Escape'){closeLg(lang)}
  if(e.key==='Tab'){const i=picks.indexOf(document.activeElement);const n=e.shiftKey?(i<=0?picks.length-1:i-1):(i+1)%picks.length;picks[n].focus();e.preventDefault()}
});
/* لا يُطلب اختيار اللغة مرة أخرى إن كانت محفوظة من زيارة سابقة */
if(needPick){
  picks.forEach(b=>b.setAttribute('aria-pressed',b.dataset.pick===lang));
  lgEl.hidden=false;document.body.style.overflow='hidden';
  (picks.find(b=>b.dataset.pick===lang)||picks[0]).focus();
}
/* نسخ رقم الهاتف والمشاركة */
const PH='212676494005';
$('cpc').onclick=async()=>{
  try{await navigator.clipboard.writeText('+'+PH)}catch(e){
    const t=document.createElement('textarea');t.value='+'+PH;t.style.position='fixed';t.style.opacity='0';
    document.body.appendChild(t);t.select();
    try{document.execCommand('copy')}catch(_){}
    t.remove();
  }
  const b=$('cpc');b.textContent=L[lang].t.copied;
  setTimeout(()=>{b.textContent=L[lang].t.cp},1600);
};
if(navigator.share){
  const s=$('shb');s.hidden=false;s.setAttribute('aria-label',L[lang].t.shr);s.title=L[lang].t.shr;
  s.onclick=()=>{navigator.share({title:L[lang].t.brand,text:'+'+PH,url:location.href}).catch(()=>{})};
}
/* زر العودة للأعلى */
const tb=$('tbtn');
addEventListener('scroll',()=>tb.classList.toggle('show',scrollY>600),{passive:true});
tb.onclick=()=>scrollTo({top:0,behavior:'smooth'});
applyTheme();applyLang();
</script>
</body>
</html>
