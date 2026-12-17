<?php
require_once __DIR__ . '/seo.php';

/** Start a public page. $p is the page row. */
function page_head(array $p, bool $preview = false): void {
    global $__faqs; $__faqs = tok_deep(faqs_for_page((int)$p['id']));
    $solid = ($p['template'] === 'thanks');
    ?><!DOCTYPE html>
<html lang="<?= e(substr($p['locale'] ?: 'en-US', 0, 2)) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script>document.documentElement.className+=' js';setTimeout(function(){if(!window.__ready)document.documentElement.classList.add('fallback')},7000)</script>
<?= seo_head_tags($p, $preview, $__faqs) ?>
<meta name="theme-color" content="#031820">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,300..700&family=DM+Sans:wght@300;400;500&family=Instrument+Serif:ital@0;1&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = { theme: { extend: {
  colors: { abyss:'#031820', deep:'#06303D', tide:'#0B5C70', aqua:'#38C6D9', sea:'#7FE0EA', foam:'#EDF6F7', mist:'#D6E9EC', copper:'#E08A57', copperd:'#9C4F25', ink:'#06202B' },
  fontFamily: { disp:['Bricolage Grotesque','sans-serif'], ser:['Instrument Serif','serif'], body:['DM Sans','sans-serif'] }
}}}
</script>
<link rel="stylesheet" href="/assets/site.css">
</head>
<body class="bg-foam text-ink font-body font-light antialiased">
<?php if ($preview): ?><div style="position:fixed;bottom:12px;left:50%;transform:translateX(-50%);z-index:9999;background:#E08A57;color:#031820;padding:8px 18px;border-radius:99px;font:500 12px 'DM Sans',sans-serif;letter-spacing:.12em;text-transform:uppercase">Preview, not public</div><?php endif; ?>
<?php if (c('discourage') === '1' && is_admin()): ?><div style="position:fixed;top:0;left:0;right:0;z-index:9999;background:#b91c1c;color:#fff;text-align:center;padding:6px;font:500 12px 'DM Sans',sans-serif">Search engines are discouraged for this site (set in SEO tools).</div><?php endif; ?>
<header id="hdr" class="fixed top-0 inset-x-0 z-50 <?= $solid ? 'solid' : '' ?>" data-solid="<?= $solid ? 1 : 0 ?>">
  <div class="hin">
    <a href="/" class="brandmark hlink leading-none whitespace-nowrap" aria-label="<?= e(c('brand')) ?> home">
      <?= brand_mark() ?>
      <span><span class="disp text-[.95rem] md:text-base font-medium tracking-[-.01em] normal-case block"><?= e(c('brand')) ?></span><span class="hidden md:block text-[.54rem] tracking-[.3em] uppercase opacity-70 mt-1"><?= e(c('city')) ?>, <?= e(c('state')) ?></span></span>
    </a>
    <nav class="navlinks hidden lg:flex items-center gap-1 hlink" aria-label="Main">
      <?php foreach (menu_items('header') as $m): ?><a href="<?= e($m['href']) ?>"><?= e($m['label']) ?></a><?php endforeach; ?>
    </nav>
    <div class="flex items-center gap-3">
      <a href="tel:<?= e(c('phone_raw')) ?>" class="hlink hidden xl:inline-flex items-center min-h-[2.75rem] !tracking-[.08em] whitespace-nowrap px-2"><?= e(c('phone')) ?></a>
      <a href="/#list" class="hbtn hidden lg:inline-flex" data-magnet>Request a quote</a>
      <button id="burger" class="lg:hidden" aria-label="Open menu" aria-expanded="false" aria-controls="mobileMenu"><span class="bars"><span></span><span></span></span></button>
    </div>
  </div>
</header>
<nav id="mobileMenu" class="lg:hidden fixed inset-0 z-40 px-5 pt-24 pb-8 overflow-y-auto" aria-label="Mobile">
  <?php foreach (menu_items('header') as $m): ?><a class="mlink" href="<?= e($m['href']) ?>"><?= e($m['label']) ?><span class="text-sea text-lg">&#8594;</span></a><?php endforeach; ?>
  <div class="mt-auto pt-8 grid gap-3">
    <a href="tel:<?= e(c('phone_raw')) ?>" class="btn btn-line w-full">Call <?= e(c('phone')) ?></a>
    <a href="/#list" class="btn btn-aqua w-full mlq">Request a quote</a>
  </div>
</nav>
<div id="level" aria-hidden="true"><i></i></div>
<div id="cursor" class="hidden md:block fixed top-0 left-0 z-[90] pointer-events-none -translate-x-1/2 -translate-y-1/2" aria-hidden="true"></div>
<main>
<?php }

function page_foot(): void {
    $fb = tok_deep(block_get('footer')); $cols = [];
    foreach (db()->query("SELECT DISTINCT col FROM menus WHERE location='footer' ORDER BY sort,id")->fetchAll(PDO::FETCH_COLUMN) as $col) $cols[$col ?: 'Explore'] = [];
    foreach (menu_items('footer') as $m) $cols[$m['col'] ?: 'Explore'][] = $m;
    $consent = c('consent_required') === '1' && (trim(c('ga4')) || trim(c('gtm')) || trim(c('fb_pixel')));
    ?>
</main>
<div id="pickbar" class="glass-dark" role="status" aria-live="polite"><span><b id="pickn">0</b> <span id="pickl">jobs</span> on your list</span><a href="/#list" class="btn btn-aqua !min-h-[2.75rem] !py-2 !px-5 !text-[.74rem]">Request a quote</a></div>
<footer class="relative bg-abyss text-foam mt-28 md:mt-40 overflow-hidden photo mx-2 md:mx-4 mb-2 md:mb-4 rounded-[2.5rem] md:rounded-[4rem]">
  <?= img('img/valve-run.jpg', 'absolute inset-0 w-full h-full object-cover opacity-30', ['sizes' => '100vw']) ?>
  <div class="absolute inset-0 bg-gradient-to-b from-abyss via-abyss/75 to-abyss/95"></div>
  <div class="caustics"></div>
  <div class="relative max-w-[88rem] mx-auto px-5 md:px-10 pt-20 md:pt-28 pb-6 md:pb-8">
    <div class="grid lg:grid-cols-12 gap-8 items-end mb-12">
      <p class="lg:col-span-8 disp text-[clamp(2.3rem,5vw,4.6rem)] leading-[1.02] font-medium"><?= em($fb['title'] ?? 'Plumbing that *flows*.') ?></p>
      <div class="lg:col-span-4 lg:text-right"><a href="/#list" class="btn btn-aqua">Request a quote <span class="ar">&#8594;</span></a></div>
    </div>
    <div class="glass-dark !rounded-[2rem] md:!rounded-[3rem] p-7 md:p-12 grid md:grid-cols-12 gap-10 text-sm">
      <div class="md:col-span-4">
        <div class="flex items-center gap-3"><?= brand_mark() ?><div class="disp text-2xl font-medium tracking-[-.02em]"><?= e(c('brand')) ?></div></div>
        <div class="text-[.6rem] tracking-[.35em] uppercase text-sea mt-3"><?= e(c('city')) ?>, <?= e(c('state')) ?></div>
        <p class="mt-6 text-foam/70 leading-relaxed max-w-xs"><?= e($fb['blurb'] ?? '') ?></p>
      </div>
      <?php foreach ($cols as $title => $items): ?>
      <div class="md:col-span-2"><div class="lbl light mb-6"><?= e($title) ?></div><ul class="space-y-1 text-foam/80"><?php foreach ($items as $m): ?><li><a class="inline-flex items-center min-h-[2.75rem] hover:text-sea transition-colors" href="<?= e($m['href']) ?>"><?= e($m['label']) ?></a></li><?php endforeach; ?></ul></div>
      <?php endforeach; ?>
      <div class="md:col-span-3"><div class="lbl light mb-6">Get in touch</div>
        <ul class="space-y-4 text-foam/85">
          <?php if (c('email')): ?><li><span class="block text-[.6rem] tracking-[.25em] uppercase text-foam/45 mb-1">Email</span><a class="inline-flex items-center min-h-[2.75rem] hover:text-sea transition-colors break-all" href="mailto:<?= e(c('email')) ?>"><?= e(c('email')) ?></a></li><?php endif; ?>
          <?php if (c('phone')): ?><li><span class="block text-[.6rem] tracking-[.25em] uppercase text-foam/45 mb-1">Phone</span><a class="inline-flex items-center min-h-[2.75rem] hover:text-sea transition-colors" href="tel:<?= e(c('phone_raw') ?: c('phone')) ?>"><?= e(c('phone')) ?></a></li><?php endif; ?>
          <?php if (c('hours')): ?><li><span class="block text-[.6rem] tracking-[.25em] uppercase text-foam/45 mb-1">Hours</span><?= e(c('hours')) ?></li><?php endif; ?>
          <?php if (c('street')): ?><li><span class="block text-[.6rem] tracking-[.25em] uppercase text-foam/45 mb-1">Address</span><?= e(c('street')) ?>, <?= e(c('city')) ?>, <?= e(c('state')) ?> <?= e(c('postal')) ?></li><?php endif; ?>
        </ul>
        <?php $soc = social_links(); if ($soc): ?><div class="flex flex-wrap gap-2 mt-3"><?php foreach ($soc as $s): ?><a class="soc" href="<?= e($s[1]) ?>" target="_blank" rel="noopener"><?= e($s[0]) ?></a><?php endforeach; ?></div><?php endif; ?>
      </div>
      <div class="md:col-span-3"><div class="lbl light mb-6">Service area</div><ul class="grid grid-cols-2 gap-x-4 text-foam/80"><?php foreach (areas_list() as $a): ?><li><a class="inline-flex items-center min-h-[2.75rem] hover:text-sea transition-colors" href="/contact.php?city=<?= urlencode($a) ?>"><?= e($a) ?></a></li><?php endforeach; ?></ul></div>
    </div>
    <div class="glass-dark !rounded-[2rem] md:!rounded-full mt-4 px-6 md:px-9 py-4 flex flex-wrap items-center justify-between gap-3 text-xs tracking-wider text-foam/65">
      <span>&copy; <?= date('Y') ?> <?= e(c('brand')) ?>. All rights reserved. Designed and developed by <a href="https://systematicitsolutions.com/" target="_blank" rel="noopener" class="inline-flex items-center min-h-[2.75rem] text-sea hover:text-foam underline underline-offset-4 transition-colors">Systematic IT Solutions</a></span>
      <a href="#" onclick="window.scrollTo({top:0,behavior:'smooth'});return false;" class="inline-flex items-center min-h-[2.75rem] hover:text-sea transition-colors tracking-[.2em] uppercase">Back to top &#8593;</a>
    </div>
  </div>
</footer>
<?php if ($consent): ?><div id="consent" style="display:none;position:fixed;left:12px;right:12px;bottom:12px;z-index:9998;max-width:520px;margin:auto" class="glass-dark !rounded-[2rem] px-6 py-4 text-sm text-foam"><span>We use analytics cookies to improve this site.</span> <button type="button" onclick="localStorage.setItem('cookie_ok','1');window.__loadTracking&&window.__loadTracking();document.getElementById('consent').remove()" class="ml-3 underline text-sea min-h-[44px]">Accept</button> <button type="button" onclick="localStorage.setItem('cookie_ok','0');document.getElementById('consent').remove()" class="ml-2 underline min-h-[44px]">Decline</button></div><script>if(localStorage.getItem('cookie_ok')===null)document.getElementById('consent').style.display='block'</script><?php endif; ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/lenis@1.1.13/dist/lenis.min.js"></script>
<script src="/assets/site.js"></script>
</body></html>
<?php }

/** Split a heading into words for the reveal animation. *word* pairs become italic accents. */
function words(string $s): string {
    $out = []; $it = false;
    foreach (explode(' ', $s) as $x) {
        $open = str_starts_with($x, '*'); $close = str_ends_with($x, '*') && strlen($x) > 1;
        if ($open) $it = true;
        $t = trim($x, '*'); if ($t === '') continue;
        $out[] = '<span class="word-wrap"><span class="w inline-block">' . ($it ? '<em>' . e($t) . '</em>' : e($t)) . '</span></span>';
        if ($close) $it = false;
    }
    return implode(' ', $out);
}
function scrub_words(string $s): string { return implode(' ', array_map(fn($w) => '<span class="sw">' . e($w) . '</span>', explode(' ', $s))); }

function lead_form(string $source): void { ?>
<form action="/contact.php" method="post" class="space-y-6" id="leadform">
  <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
  <input type="hidden" name="source" value="<?= e($source) ?>">
  <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">
  <input type="hidden" name="tasks" id="tasksField">
  <div class="grid sm:grid-cols-2 gap-x-6 gap-y-6">
    <label class="fld">Name<input required name="name" class="inp" autocomplete="name"></label>
    <label class="fld">Phone<input required name="phone" type="tel" class="inp" autocomplete="tel"></label>
    <label class="fld">Email (optional)<input name="email" type="email" class="inp" autocomplete="email"></label>
    <label class="fld">City<select name="city" class="inp"><?php foreach (areas_list() as $a): ?><option><?= e($a) ?></option><?php endforeach; ?><option>Other nearby area</option></select></label>
  </div>
  <label class="fld">What is going on?<textarea name="message" rows="3" class="inp" placeholder="Where the water shows up, how long it has been happening, the best days for a visit"></textarea></label>
  <button class="btn btn-aqua w-full !justify-between">Send my request <span class="ar">&#8594;</span></button>
  <p class="text-xs text-foam/60 leading-relaxed">We only use your details to reply about this request.</p>
</form>
<?php }

function hero_banner(array $p, array $d): void {
    $img = $d['image'] ?? ''; ?>
<section class="relative min-h-[68svh] md:min-h-[72svh] bg-abyss text-foam overflow-hidden flex items-end photo rounded-b-[2.5rem] md:rounded-b-[4rem]">
  <?= img($img, 'absolute inset-0 w-full h-[118%] object-cover', ['eager' => true, 'attr' => ' data-parallax="70"', 'sizes' => '100vw']) ?>
  <div class="absolute inset-0 bg-gradient-to-t from-abyss/95 via-deep/55 to-abyss/60"></div>
  <div class="caustics"></div>
  <div class="waves" aria-hidden="true"><?php wave_svgs(); ?></div>
  <div class="relative w-full max-w-[88rem] mx-auto px-5 md:px-10 pb-20 md:pb-28 pt-40">
    <p class="hero-in inline-flex glass-dark !rounded-full px-5 py-2 lbl light"><?= e(($d['kicker'] ?? '') !== '' ? $d['kicker'] : $p['title']) ?></p>
    <h1 data-words class="disp text-[clamp(2.3rem,5.4vw,5rem)] mt-7 leading-[1.02] font-medium max-w-4xl"><?= words($p['h1']) ?></h1>
    <?php if (!empty($d['sub'])): ?><p class="hero-in mt-7 text-base md:text-lg text-foam/80 max-w-xl leading-relaxed"><?= e($d['sub']) ?></p><?php endif; ?>
  </div>
</section>
<?php }

function wave_svgs(): void { ?>
<svg class="w3" viewBox="0 0 2400 200" preserveAspectRatio="none"><path fill="rgba(56,198,217,.10)" d="M0 90 C150 30 300 150 450 90 S750 30 900 90 1050 150 1200 90 1350 30 1500 90 1650 150 1800 90 S2100 30 2250 90 2400 90 2400 200 H0Z"/></svg>
<svg class="w2" viewBox="0 0 2400 200" preserveAspectRatio="none"><path fill="rgba(127,224,234,.14)" d="M0 110 C200 50 400 170 600 110 S1000 50 1200 110 1400 170 1600 110 S2000 50 2200 110 2400 110 2400 200 H0Z"/></svg>
<svg class="w1" viewBox="0 0 2400 200" preserveAspectRatio="none"><path fill="rgba(237,246,247,.2)" d="M0 150 C100 120 200 180 300 150 S500 120 600 150 800 180 900 150 1100 120 1200 150 1300 180 1400 150 S1700 120 1800 150 2000 180 2100 150 2300 120 2400 150 V200 H0Z"/></svg>
<?php }

function cta_band(array $own = []): void {
    $b = tok_deep(block_get('cta')); $title = trim($own['title'] ?? '') !== '' ? $own['title'] : ($b['title'] ?? 'A small drip is *easier* to fix than a big flood.'); ?>
<section class="relative mt-28 md:mt-40 bg-abyss text-foam overflow-hidden photo mx-2 md:mx-4 rounded-[2.5rem] md:rounded-[4rem]">
  <?= img('img/under-sink-fittings.jpg', 'absolute inset-0 w-full h-full object-cover opacity-35', ['attr' => ' data-zoom', 'sizes' => '100vw']) ?>
  <div class="absolute inset-0 bg-gradient-to-br from-deep/80 via-abyss/70 to-abyss/90"></div>
  <div class="rings" aria-hidden="true"><i></i><i></i><i></i></div>
  <div class="relative max-w-[88rem] mx-auto px-4 md:px-10 py-16 md:py-32"><div class="glass-dark !rounded-[2.2rem] md:!rounded-[3.5rem] px-5 py-16 md:py-28 text-center">
    <p data-rise class="lbl light justify-center"><?= e($b['kicker'] ?? 'Start here') ?></p>
    <h2 data-rise class="disp text-[clamp(2.4rem,6vw,5.6rem)] leading-[1.02] mt-8 max-w-4xl mx-auto font-medium"><?= em($title) ?></h2>
    <div data-rise class="mt-12 flex flex-wrap justify-center gap-3"><a href="/#list" class="btn btn-aqua"><?= e($b['btn'] ?? 'Request a quote') ?> <span class="ar">&#8594;</span></a><a href="tel:<?= e(c('phone_raw')) ?>" class="btn btn-line">Call <?= e(c('phone')) ?></a></div>
  </div></div>
</section>
<?php }

function faq_block(array $d = []): void {
    global $__faqs; if (empty($__faqs)) return; ?>
<section id="faq" class="max-w-[88rem] mx-auto px-5 md:px-10 pt-28 md:pt-44 grid lg:grid-cols-12 gap-10 lg:gap-14">
  <div class="lg:col-span-4"><div class="lg:sticky lg:top-28"><p data-rise class="lbl">FAQ</p><h2 data-rise class="disp on-light text-[clamp(2.3rem,4.4vw,4rem)] leading-[1.04] mt-6 font-medium"><?= em($d['title'] ?? 'Plumbing questions, *answered*.') ?></h2>
  <a data-rise href="tel:<?= e(c('phone_raw')) ?>" class="btn btn-line dark mt-8">Prefer to talk? <?= e(c('phone')) ?></a></div></div>
  <div class="lg:col-span-8 space-y-3">
    <?php foreach ($__faqs as $i => $f): ?>
    <div data-rise class="faq"><button class="faq-q w-full grid grid-cols-[2.2rem_1fr_auto] items-center gap-3 text-left px-5 md:px-7 py-3" aria-expanded="false"><span class="text-xs tracking-widest text-tide"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></span><span class="disp text-[1.1rem] md:text-[1.45rem] leading-snug font-medium"><?= e($f['q']) ?></span><span class="plus" aria-hidden="true">+</span></button><div class="faq-a h-0 overflow-hidden"><p class="px-5 md:px-7 pb-7 pl-[3.9rem] md:pl-[4.6rem] text-ink/70 max-w-2xl leading-relaxed"><?= nl2br(e($f['a'])) ?></p></div></div>
    <?php endforeach; ?>
  </div>
</section>
<?php }

/** Logo from Settings if one is set, otherwise the water drop mark. */
function brand_mark(): string {
    $l = trim((string)c('logo'));
    if ($l === '') return '<span class="drop" aria-hidden="true"></span>';
    return '<img src="/' . e(ltrim($l, '/')) . '" alt="" class="brandlogo" height="32" decoding="async">';
}
/** WhatsApp and social links that the owner filled in under Settings. Empty ones are skipped. */
function social_links(): array {
    $out = [];
    $w = preg_replace('/\D+/', '', (string)c('whatsapp')); if ($w !== '') $out[] = ['WhatsApp', 'https://wa.me/' . $w];
    foreach ([['Facebook', 'facebook'], ['Instagram', 'instagram'], ['Google profile', 'google_profile']] as [$n, $k]) {
        $u = trim((string)c($k)); if ($u !== '' && preg_match('#^https?://#i', $u)) $out[] = [$n, $u];
    }
    return $out;
}