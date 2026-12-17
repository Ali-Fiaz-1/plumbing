<?php
// Turns a page row (with its sections) into the public HTML.
require_once __DIR__ . '/layout.php';

function render_page(array $p, bool $preview = false): void {
    $p['h1'] = tok((string)$p['h1']); $p['title'] = tok((string)$p['title']);
    if ($p['template'] === 'thanks') { render_thanks($p, $preview); return; }
    page_head($p, $preview);
    if ($p['template'] === 'home') render_loader();
    foreach (page_sections($p) as $s) {
        if (!$s['visible']) continue;
        $fn = 'sec_' . $s['type'];
        if (function_exists($fn)) $fn($p, tok_deep($s['data']));
    }
    page_foot();
}
function render_loader(): void { ?>
<div id="loader" class="fixed inset-0 z-[100] text-foam place-items-center" aria-hidden="true">
  <div class="text-center w-[min(480px,86vw)]">
    <svg class="ldrop mx-auto" viewBox="0 0 100 120" fill="none"><defs><clipPath id="ldClip"><rect id="ldFill" x="0" y="124" width="100" height="124"/></clipPath></defs>
      <path d="M50 6C50 6 12 50 12 78a38 38 0 0 0 76 0C88 50 50 6 50 6Z" stroke="rgba(255,255,255,.4)" stroke-width="2"/>
      <path d="M50 6C50 6 12 50 12 78a38 38 0 0 0 76 0C88 50 50 6 50 6Z" fill="#38C6D9" clip-path="url(#ldClip)"/></svg>
    <div class="overflow-hidden mt-8"><div id="loadName" class="disp text-3xl md:text-5xl font-medium tracking-[-.03em]"><?= e(c('brand')) ?></div></div>
    <div class="mt-6 flex justify-between text-[.62rem] tracking-[.3em] uppercase text-foam/55"><span><?= e(c('city')) ?>, <?= e(c('state')) ?></span><span id="loadNum">0%</span></div>
  </div>
</div>
<?php }

function sec_hero(array $p, array $d): void { hero_banner($p, $d); }

function sec_hero_home(array $p, array $d): void { $facts = array_slice((array)$d['facts'], 0, 3); ?>
<section id="hero" class="relative h-[100svh] min-h-[640px] overflow-hidden bg-abyss text-foam photo rounded-b-[2.5rem] md:rounded-b-[4rem]">
  <?= img($d['image'], 'absolute inset-0 w-full h-full object-cover object-[60%_center] md:object-center', ['eager' => true, 'attr' => ' id="heroBg"', 'sizes' => '100vw']) ?>
  <div class="absolute inset-0 bg-gradient-to-t from-abyss/90 via-deep/40 to-abyss/60"></div>
  <div class="absolute inset-0 bg-gradient-to-r from-abyss/75 via-abyss/20 to-transparent"></div>
  <div class="caustics"></div>
  <div id="bubbles" class="absolute inset-0 overflow-hidden" aria-hidden="true"></div>
  <div class="waves" aria-hidden="true"><?php wave_svgs(); ?></div>
  <div class="relative h-full max-w-[88rem] mx-auto px-5 md:px-10 grid lg:grid-cols-12 gap-8 items-end pb-24 md:pb-28 pt-24 md:pt-28">
    <div class="lg:col-span-8 self-center lg:self-end">
      <p class="hero-in inline-flex glass-dark !rounded-full px-5 py-2 lbl light"><?= e($d['kicker']) ?></p>
      <h1 data-words class="disp text-[clamp(2.15rem,6.2vw,5.9rem)] leading-[1.01] mt-6 md:mt-7 font-medium max-w-4xl"><?= words($p['h1']) ?></h1>
      <p class="hero-in mt-5 md:mt-7 text-[.98rem] md:text-lg text-foam/80 max-w-lg leading-relaxed"><?= e($d['sub']) ?></p>
      <div class="hero-in mt-7 md:mt-9 flex flex-wrap gap-3"><a data-magnet href="#list" class="btn btn-aqua"><?= e($d['btn']) ?> <span class="ar">&#8594;</span></a><a href="tel:<?= e(c('phone_raw')) ?>" class="btn btn-line">Call <?= e(c('phone')) ?></a></div>
    </div>
    <div class="hero-in hidden sm:grid lg:col-span-4 glass !rounded-[2rem] lg:!rounded-[2.6rem] grid-cols-3 lg:grid-cols-1 gap-2 lg:gap-5 px-6 lg:px-9 py-4 lg:py-8 text-[.6rem] tracking-[.22em] uppercase text-foam/75 sheen">
      <?php foreach ($facts as $f): ?><div class="lg:flex lg:items-end lg:justify-between lg:gap-4 lg:border-b lg:border-white/15 lg:pb-4 last:lg:border-0 last:lg:pb-0"><span><?= e($f[0]) ?></span><div class="disp normal-case tracking-[-.02em] text-lg lg:text-2xl lg:text-right lg:leading-tight text-foam mt-1 lg:mt-0 font-medium"><?= e($f[1]) ?></div></div><?php endforeach; ?>
    </div>
  </div>
</section>
<?php }

function sec_marquee(array $p, array $d): void { $t = service_titles(); if (!$t) return; ?>
<section class="bg-abyss py-5 overflow-hidden mx-2 md:mx-4 mt-2 md:mt-4 rounded-[2.5rem] md:rounded-full" aria-hidden="true">
  <div class="marquee"><?php for ($i = 0; $i < 2; $i++) foreach ($t as $x): ?><span class="chip"><?= e($x) ?></span><?php endforeach; ?></div>
</section>
<?php }

function sec_about_home(array $p, array $d): void { $city = c('city'); ?>
<section id="about" class="max-w-[88rem] mx-auto px-5 md:px-10 pt-28 md:pt-44 grid lg:grid-cols-12 gap-12 lg:gap-16 items-center">
  <div class="lg:col-span-5 relative photo max-w-md lg:max-w-none mx-auto w-full">
    <div data-mask class="arch overflow-hidden aspect-[4/5]"><?= img($d['image'], 'w-full h-full object-cover', ['attr' => ' data-zoom', 'sizes' => '(min-width:1024px) 40vw, 90vw']) ?></div>
    <div class="absolute right-1 md:-right-8 -bottom-8 w-32 h-32 md:w-40 md:h-40 rounded-full glass-light grid place-items-center">
      <svg class="spin absolute inset-2" viewBox="0 0 120 120" aria-hidden="true"><defs><path id="circ" d="M60 60m-46 0a46 46 0 1 1 92 0a46 46 0 1 1-92 0"/></defs><text font-size="7.4" fill="#0B5C70" font-family="DM Sans" font-weight="500"><textPath href="#circ" textLength="286" lengthAdjust="spacing"><?= e(strtoupper('Plumber in ' . $city)) ?> &#8226; <?= e(strtoupper('Plumber in ' . $city)) ?> &#8226;</textPath></svg>
      <span class="drop" aria-hidden="true"></span>
    </div>
    <p class="mt-14 md:mt-12 text-[.62rem] tracking-[.28em] uppercase text-ink/50"><?= e($d['caption']) ?></p>
  </div>
  <div class="lg:col-span-7">
    <p data-rise class="lbl"><?= e($d['label']) ?></p>
    <p class="scrub disp on-light text-[clamp(1.7rem,3.2vw,3rem)] leading-[1.15] mt-8 font-medium"><?= scrub_words($d['text']) ?></p>
    <a data-rise href="<?= e(url_for_id(3)) ?>" class="btn btn-line dark mt-10"><?= e($d['link']) ?> <span class="ar">&#8594;</span></a>
    <div class="mt-14 grid grid-cols-2 md:grid-cols-4 gap-3">
      <?php foreach ($d['stats'] as $s): ?>
      <div data-rise class="glass-light !rounded-[2rem] px-5 py-6 text-center"><div class="disp text-5xl font-medium text-tide"><span data-count="<?= e($s[0]) ?>"><?= e($s[0]) ?></span></div><div class="mt-2 text-[.62rem] tracking-[.2em] uppercase text-ink/60"><?= e($s[1]) ?></div></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php }

function sec_services_home(array $p, array $d): void { $svc = services_all(); ?>
<section id="services" class="relative mt-28 md:mt-44 py-20 md:py-32 mx-2 md:mx-4 rounded-[2.5rem] md:rounded-[4rem] bg-abyss text-foam overflow-hidden">
  <div class="caustics"></div>
  <div class="relative max-w-[88rem] mx-auto px-4 md:px-10">
    <div class="grid lg:grid-cols-12 gap-8 items-end mb-12 md:mb-16 px-1">
      <div class="lg:col-span-8"><p data-rise class="lbl light"><?= e($d['label']) ?></p><h2 data-rise class="disp text-[clamp(2.3rem,5.6vw,5.2rem)] leading-[1.02] mt-7 font-medium"><?= em($d['title']) ?></h2></div>
      <p data-rise class="lg:col-span-4 text-foam/65 leading-relaxed"><?= e($d['intro']) ?></p>
    </div>
    <div id="svcGrid" class="grid gap-3 md:gap-5 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
    <?php foreach ($svc as $i => $s): $live = !$s['placeholder'] && page_live($s); ?>
      <article data-rise class="svc glass-dark" data-job="<?= e(tok($s['title'])) ?>">
        <div class="sphoto"><?= img($s['image'], '', ['sizes' => '(min-width:1280px) 22vw, (min-width:768px) 45vw, 120px', 'alt' => ($m = media_get($s['image'])) && $m['alt'] ? $m['alt'] : $s['title']]) ?></div>
        <div class="sbody">
          <span class="text-[.62rem] tracking-[.24em] text-sea"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></span>
          <h3 class="disp text-[1.15rem] md:text-[1.4rem] leading-tight font-medium mt-1"><?= $live ? '<a href="' . e(page_href($s)) . '">' . e(tok($s['title'])) . '</a>' : e(tok($s['title'])) ?></h3>
          <p class="mt-2 mb-4 text-[.88rem] text-foam/60 leading-relaxed"><?= e(tok($s['summary'])) ?></p>
          <button type="button" class="add" aria-pressed="false" data-add="<?= e(tok($s['title'])) ?>"><span class="p text-base leading-none">+</span><span class="lbltxt">Add to my list</span></button>
        </div>
      </article>
    <?php endforeach; ?>
    </div>
  </div>
</section>
<?php }

function sec_why(array $p, array $d): void { ?>
<section id="why" class="max-w-[88rem] mx-auto px-5 md:px-10 pt-28 md:pt-44 grid lg:grid-cols-12 gap-10 lg:gap-16">
  <div class="lg:col-span-5"><div class="lg:sticky lg:top-28"><p data-rise class="lbl"><?= e($d['label']) ?></p><h2 data-rise class="disp on-light text-[clamp(2.3rem,5vw,4.6rem)] leading-[1.03] mt-7 font-medium"><?= em($d['title']) ?></h2>
  <a data-rise href="#list" class="btn mt-9">Request a quote <span class="ar">&#8594;</span></a></div></div>
  <div class="lg:col-span-7 pipeline"><div id="whyFill" aria-hidden="true"></div>
    <?php foreach ($d['items'] as $i => $w): ?>
    <div data-rise class="why"><span class="n"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></span><div><h3 class="disp text-2xl md:text-[1.9rem] font-medium leading-tight"><?= e($w[0]) ?></h3><p class="mt-2 text-ink/65 leading-relaxed max-w-xl"><?= e($w[1]) ?></p></div></div>
    <?php endforeach; ?>
  </div>
</section>
<?php }

function sec_band(array $p, array $d): void { ?>
<section id="band" class="relative mt-28 md:mt-44 h-[78svh] min-h-[460px] overflow-hidden photo mx-2 md:mx-4 rounded-[2.5rem] md:rounded-[4rem] bg-abyss">
  <?= img($d['image'], 'absolute inset-x-0 top-0 w-full h-[135%] object-cover', ['attr' => ' data-parallax="130"', 'sizes' => '100vw']) ?>
  <div class="absolute inset-0 bg-gradient-to-b from-deep/55 to-abyss/75"></div>
  <div class="rings" aria-hidden="true"><i></i><i></i><i></i></div>
  <div class="relative h-full grid place-items-center text-center px-5"><p class="band-text disp text-foam text-[clamp(2.8rem,9vw,8.6rem)] leading-[.95] font-medium"><?= nl2br(em($d['title'])) ?></p></div>
</section>
<?php }

function sec_process(array $p, array $d): void { ?>
<section id="process" class="max-w-[88rem] mx-auto px-5 md:px-10 pt-28 md:pt-44">
  <p data-rise class="lbl"><?= e($d['label']) ?></p>
  <h2 data-rise class="disp on-light text-[clamp(2.3rem,5vw,4.6rem)] leading-[1.03] mt-7 max-w-3xl font-medium"><?= em($d['title']) ?></h2>
  <div class="relative mt-14 md:mt-20">
    <div class="pro-track" aria-hidden="true"><div class="pro-fill" id="proFill"></div></div>
    <div class="grid gap-10 lg:grid-cols-4 lg:gap-8">
      <?php foreach ($d['steps'] as $i => $s): ?>
      <div data-rise class="step"><span class="num"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></span><h3 class="disp text-2xl md:text-[1.7rem] font-medium leading-tight"><?= e($s[0]) ?></h3><p class="mt-3 text-ink/65 leading-relaxed"><?= e($s[1]) ?></p></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php }

function sec_list(array $p, array $d): void { ?>
<section id="list" class="relative mt-28 md:mt-44 mx-2 md:mx-4 rounded-[2.5rem] md:rounded-[4rem] overflow-hidden bg-abyss text-foam photo">
  <?= img('img/wrench-wet-sink.jpg', 'absolute inset-0 w-full h-full object-cover opacity-30', ['sizes' => '100vw']) ?>
  <div class="absolute inset-0 bg-gradient-to-br from-deep/85 via-abyss/80 to-abyss"></div>
  <div class="caustics"></div>
  <div class="relative max-w-[88rem] mx-auto px-4 md:px-10 py-16 md:py-28 grid lg:grid-cols-12 gap-10 lg:gap-14">
    <div class="lg:col-span-6 px-1">
      <p data-rise class="lbl light"><?= e($d['label']) ?></p>
      <h2 data-rise class="disp text-[clamp(2.3rem,5vw,4.6rem)] leading-[1.03] mt-7 font-medium"><?= em($d['title']) ?></h2>
      <p data-rise class="mt-6 text-foam/70 max-w-md leading-relaxed"><?= e($d['intro']) ?></p>
      <div data-rise class="mt-9 flex flex-wrap gap-2.5" id="jobChips">
        <?php foreach (service_titles() as $t): ?><button type="button" class="jobchip" data-t="<?= e(tok($t)) ?>" aria-pressed="false"><span class="box"></span><?= e(tok($t)) ?></button><?php endforeach; ?>
      </div>
    </div>
    <div class="lg:col-span-6"><div class="lg:sticky lg:top-28 glass-dark !rounded-[2.2rem] md:!rounded-[3rem] p-6 md:p-12">
      <h3 class="disp text-3xl md:text-4xl font-medium"><?= e($d['form_title']) ?></h3>
      <p id="picked" class="text-[.68rem] tracking-[.2em] uppercase text-sea mt-3 mb-8">Tap the jobs you need done</p>
      <?php lead_form('home-list'); ?></div></div>
  </div>
</section>
<?php }

function sec_gallery(array $p, array $d): void {
    $rows = db()->query("SELECT * FROM projects WHERE visible=1 ORDER BY sort,id")->fetchAll(); ?>
<section id="gallery" class="pt-28 md:pt-44">
  <div class="max-w-[88rem] mx-auto px-5 md:px-10 grid lg:grid-cols-12 gap-8 items-end">
    <div class="lg:col-span-8"><p data-rise class="lbl"><?= e($d['label']) ?></p><h2 data-rise class="disp on-light text-[clamp(2.3rem,5vw,4.6rem)] leading-[1.03] mt-7 font-medium"><?= em($d['title']) ?></h2></div>
    <p data-rise class="lg:col-span-4 text-ink/65 leading-relaxed"><?= e($d['intro']) ?></p>
  </div>
  <div class="max-w-[88rem] mx-auto px-4 md:px-10 mt-12 md:mt-16 mosaic photo">
    <?php foreach ($rows as $g): ?><figure data-mask class="tile m-0"><?= img($g['image'], '', ['attr' => ' data-zoom', 'sizes' => '(min-width:1024px) 30vw, 50vw']) ?><figcaption class="glass-dark"><?= e($g['title']) ?></figcaption></figure><?php endforeach; ?>
  </div>
</section>
<?php }

function sec_tips(array $p, array $d): void { $icons = ['<path d="M12 2.5S5 10 5 14.5a7 7 0 0014 0C19 10 12 2.5 12 2.5z"/><path d="M9 15a3 3 0 003 3"/>', '<path d="M13 2L5 13.5h6L10 22l8-11.5h-6z"/>', '<path d="M12 3c1 3 4 5 4 9a4 4 0 01-8 0c0-2 1-3 2-4-.2 2 .8 3 2 3 0-3-1-5 0-8z"/>']; ?>
<section id="tips" class="relative mt-28 md:mt-44 mx-2 md:mx-4 rounded-[2.5rem] md:rounded-[4rem] overflow-hidden bg-abyss text-foam">
  <div class="caustics"></div>
  <div class="relative max-w-[88rem] mx-auto px-5 md:px-10 py-20 md:py-32">
    <p data-rise class="lbl light"><?= e($d['label']) ?></p>
    <h2 data-rise class="disp text-[clamp(2.2rem,5vw,4.4rem)] leading-[1.03] mt-7 font-medium max-w-4xl"><?= em($d['title']) ?></h2>
    <div class="mt-12 md:mt-16 grid md:grid-cols-3 gap-4 md:gap-5">
      <?php foreach ($d['items'] as $i => $v): $warn = $i === 2; ?>
      <div data-rise class="tipc <?= $warn ? 'warn' : '' ?> glass-dark !rounded-[2.2rem] md:!rounded-[2.8rem] p-7 md:p-10 flex flex-col min-h-[280px]">
        <span class="tipi" aria-hidden="true"><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><?= $icons[$i % 3] ?></svg></span>
        <h3 class="disp text-2xl md:text-3xl font-medium mt-auto pt-10"><?= e($v[0]) ?></h3>
        <p class="mt-3 text-foam/70 leading-relaxed"><?= e($v[1]) ?></p>
      </div>
      <?php endforeach; ?>
    </div>
    <?php if (!empty($d['foot'])): ?><p data-rise class="mt-8 text-xs tracking-[.14em] uppercase text-foam/45"><?= e($d['foot']) ?></p><?php endif; ?>
  </div>
</section>
<?php }

function sec_pricing(array $p, array $d): void { ?>
<section id="pricing" class="relative mt-28 md:mt-44 mx-2 md:mx-4 rounded-[2.5rem] md:rounded-[4rem] overflow-hidden bg-gradient-to-br from-mist via-foam to-mist">
  <div class="max-w-[88rem] mx-auto px-4 md:px-10 py-16 md:py-28">
    <div class="px-1"><p data-rise class="lbl"><?= e($d['label']) ?></p>
    <h2 data-rise class="disp on-light text-[clamp(2.3rem,5vw,4.6rem)] leading-[1.03] mt-7 font-medium max-w-3xl"><?= em($d['title']) ?></h2></div>
    <div class="mt-12 md:mt-16 grid lg:grid-cols-3 gap-4 md:gap-5 items-stretch">
      <?php foreach ($d['items'] as $i => $x): $dark = $i === 1; ?>
      <div data-rise class="pcard <?= $dark ? 'bg-abyss text-foam' : 'glass-light' ?> flex flex-col"><span class="pn"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></span><h3 class="disp text-3xl font-medium mt-6"><?= e($x[0]) ?></h3><p class="mt-4 leading-relaxed <?= $dark ? 'text-foam/70' : 'text-ink/65' ?>"><?= e($x[1]) ?></p><div class="mt-auto pt-9"><a href="#list" class="btn <?= $dark ? 'btn-aqua' : 'btn-line dark' ?>">Get my quote <span class="ar">&#8594;</span></a></div></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php }

function sec_areas(array $p, array $d): void {
    $live = []; foreach (db()->query("SELECT * FROM pages WHERE type='area' AND status!='trash'")->fetchAll() as $ap) if (page_live($ap)) $live[strtolower($ap['title'])] = $ap; ?>
<section id="areas" class="max-w-[88rem] mx-auto px-5 md:px-10 pt-28 md:pt-44">
  <p data-rise class="lbl"><?= e($d['label']) ?></p>
  <h2 data-rise class="disp on-light text-[clamp(2.3rem,5vw,4.6rem)] leading-[1.03] mt-7 max-w-4xl font-medium"><?= em($d['title']) ?></h2>
  <div class="mt-12 md:mt-16 grid sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3 md:gap-4">
    <?php foreach (areas_list() as $a): $href = isset($live[strtolower($a)]) ? page_href($live[strtolower($a)]) : '/contact.php?city=' . urlencode($a); ?><a href="<?= e($href) ?>" data-rise class="cityp"><span><?= e($a) ?></span><small><?= e(c('state')) ?></small></a><?php endforeach; ?>
  </div>
</section>
<?php }

function sec_faq(array $p, array $d): void { faq_block($d); }
function sec_cta(array $p, array $d): void { cta_band($d); }

function sec_svclist(array $p, array $d): void { $svc = services_all(); ?>
<section class="max-w-[88rem] mx-auto px-4 md:px-10 pt-16 md:pt-24 grid md:grid-cols-2 gap-x-5 gap-y-12 md:gap-y-16">
  <?php foreach ($svc as $i => $s): $live = !$s['placeholder'] && page_live($s); ?>
  <article class="group">
    <div class="photo relative"><div data-mask class="overflow-hidden aspect-[4/3] !rounded-[2.2rem] md:!rounded-[3rem]"><?= img($s['image'], 'w-full h-full object-cover transition-transform duration-[1400ms] group-hover:scale-105', ['attr' => ' data-zoom', 'alt' => ($m = media_get($s['image'])) && $m['alt'] ? $m['alt'] : tok($s['title']), 'sizes' => '(min-width:768px) 48vw, 100vw']) ?></div>
      <span class="absolute left-4 top-4 glass-dark !rounded-full px-4 py-1.5 text-[.66rem] tracking-[.24em] text-foam"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></span></div>
    <div class="px-3 md:px-5 pt-6">
      <h2 data-rise class="disp text-3xl md:text-[2.4rem] leading-[1.05] font-medium"><?= $live ? '<a href="' . e(page_href($s)) . '">' . e(tok($s['title'])) . '</a>' : e(tok($s['title'])) ?></h2>
      <p data-rise class="mt-4 text-ink/65 leading-relaxed max-w-md"><?= e(tok($s['summary'])) ?></p>
      <a data-rise href="/#list" class="btn btn-line dark mt-7">Add to my list <span class="ar">&#8594;</span></a>
    </div>
  </article>
  <?php endforeach; ?>
</section>
<?php }

function sec_note(array $p, array $d): void { ?>
<section class="max-w-[88rem] mx-auto px-4 md:px-10 pt-28 md:pt-40">
  <div data-rise class="glass-light !rounded-[2.4rem] md:!rounded-[4rem] px-7 md:px-14 py-10 md:py-12 grid md:grid-cols-12 gap-6 md:gap-8 items-center">
    <div class="md:col-span-5 flex items-center gap-4"><span class="drop" aria-hidden="true"></span><h2 class="disp on-light text-3xl md:text-4xl font-medium leading-tight"><?= em($d['title']) ?></h2></div>
    <p class="md:col-span-7 text-ink/70 text-lg leading-relaxed"><?= e($d['body']) ?></p>
  </div>
</section>
<?php }

function sec_story(array $p, array $d): void { $paras = paragraphs($d['body']); if (!$paras) return; ?>
<section class="max-w-5xl mx-auto px-5 md:px-10 pt-20 md:pt-36">
  <p class="scrub disp on-light text-[clamp(1.8rem,3.6vw,3.3rem)] leading-[1.15] font-medium"><?= scrub_words($paras[0]) ?></p>
  <div class="mt-14 grid md:grid-cols-2 gap-8 md:gap-12 text-ink/70 leading-relaxed text-lg"><?php foreach (array_slice($paras, 1) as $x): ?><p data-rise><?= nl2br(e($x)) ?></p><?php endforeach; ?></div>
</section>
<?php }

function sec_photos3(array $p, array $d): void { ?>
<section class="max-w-[88rem] mx-auto px-4 md:px-10 pt-24 md:pt-40 grid md:grid-cols-3 gap-4 md:gap-6 photo">
  <div data-mask class="overflow-hidden md:mt-16 aspect-[3/4] arch"><?= img($d['a'], 'w-full h-full object-cover', ['attr' => ' data-zoom', 'sizes' => '(min-width:768px) 33vw, 100vw']) ?></div>
  <div data-mask class="overflow-hidden aspect-[3/4] !rounded-[2.4rem]"><?= img($d['b'], 'w-full h-full object-cover', ['attr' => ' data-zoom', 'sizes' => '(min-width:768px) 33vw, 100vw']) ?></div>
  <div data-mask class="overflow-hidden md:mt-32 aspect-[3/4] arch"><?= img($d['c'], 'w-full h-full object-cover', ['attr' => ' data-zoom', 'sizes' => '(min-width:768px) 33vw, 100vw']) ?></div>
</section>
<?php }

function sec_values(array $p, array $d): void { ?>
<section class="max-w-[88rem] mx-auto px-5 md:px-10 pt-28 md:pt-44">
  <p data-rise class="lbl"><?= e($d['label']) ?></p><h2 data-rise class="disp on-light text-[clamp(2.3rem,5vw,4.6rem)] leading-[1.03] mt-7 font-medium"><?= em($d['title']) ?></h2>
  <div class="mt-12 grid md:grid-cols-3 gap-4 md:gap-5">
    <?php foreach ($d['items'] as $i => $v): ?>
    <div data-rise class="glass-light !rounded-[2.4rem] p-8 md:p-10 min-h-[260px] flex flex-col justify-between"><span class="disp text-6xl text-aqua font-medium"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></span><div><h3 class="disp text-2xl md:text-3xl font-medium"><?= e($v[0]) ?></h3><p class="mt-3 text-ink/65 leading-relaxed"><?= e($v[1]) ?></p></div></div>
    <?php endforeach; ?>
  </div>
</section>
<?php }

function sec_stats(array $p, array $d): void { ?>
<section class="max-w-[88rem] mx-auto px-4 md:px-10 pt-16 md:pt-24 grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-4">
  <?php foreach ($d['items'] as $s): ?>
  <div data-rise class="bg-abyss text-foam rounded-[2rem] md:rounded-full px-6 py-8 md:py-10 text-center"><div class="disp text-5xl md:text-6xl font-medium text-sea"><span data-count="<?= e($s[0]) ?>"><?= e($s[0]) ?></span></div><div class="mt-2 text-[.62rem] tracking-[.22em] uppercase text-foam/60"><?= e($s[1]) ?></div></div>
  <?php endforeach; ?>
</section>
<?php }

function sec_contact(array $p, array $d): void { ?>
<section class="max-w-[88rem] mx-auto px-4 md:px-10 pt-16 md:pt-28 grid lg:grid-cols-12 gap-10 lg:gap-14">
  <div class="lg:col-span-5 space-y-3">
    <?php if (c('phone')): ?><div data-rise class="crow"><span class="lbl">Phone</span><a class="disp text-4xl md:text-5xl font-medium" href="tel:<?= e(c('phone_raw') ?: c('phone')) ?>"><?= e(c('phone')) ?></a></div><?php endif; ?>
    <?php if (c('email')): ?><div data-rise class="crow"><span class="lbl">Email</span><a class="disp text-2xl md:text-3xl font-medium break-all" href="mailto:<?= e(c('email')) ?>"><?= e(c('email')) ?></a></div><?php endif; ?>
    <?php if (c('hours')): ?><div data-rise class="crow"><span class="lbl">Hours</span><span class="disp text-2xl md:text-3xl font-medium"><?= e(c('hours')) ?></span></div><?php endif; ?>
    <?php if (c('street')): ?><div data-rise class="crow"><span class="lbl">Address</span><span class="disp text-2xl md:text-3xl font-medium"><?= e(c('street')) ?>, <?= e(c('city')) ?>, <?= e(c('state')) ?> <?= e(c('postal')) ?></span></div><?php endif; ?>
    <?php $soc = social_links(); if ($soc): ?><div data-rise class="crow"><span class="lbl">Find us</span><div class="flex flex-wrap gap-2 mt-1"><?php foreach ($soc as $s): ?><a class="inline-flex items-center min-h-[2.75rem] px-4 rounded-full border border-ink/15 text-sm hover:bg-abyss hover:text-foam transition-colors" href="<?= e($s[1]) ?>" target="_blank" rel="noopener"><?= e($s[0]) ?></a><?php endforeach; ?></div></div><?php endif; ?>
    <div data-rise class="crow"><span class="lbl">Service area</span><div class="flex flex-wrap gap-2 mt-1"><?php foreach (areas_list() as $a): ?><a href="/contact.php?city=<?= urlencode($a) ?>" class="inline-flex items-center min-h-[2.75rem] px-4 rounded-full border border-ink/15 text-sm hover:bg-abyss hover:text-foam transition-colors"><?= e($a) ?></a><?php endforeach; ?></div></div>
    <div data-mask class="mt-3 overflow-hidden aspect-[4/3] photo !rounded-[2.2rem] md:!rounded-[3rem]"><?= img($d['image'], 'w-full h-full object-cover', ['attr' => ' data-zoom', 'sizes' => '(min-width:1024px) 40vw, 100vw']) ?></div>
  </div>
  <div class="lg:col-span-7"><div data-rise class="lg:sticky lg:top-28 relative overflow-hidden bg-abyss text-foam p-6 md:p-12 rounded-[2.2rem] md:rounded-[3rem]">
    <div class="caustics"></div>
    <div class="relative">
    <?php if (isset($_GET['err'])): ?><p class="mb-6 bg-red-500/20 text-red-100 px-5 py-3 rounded-full text-sm" role="alert">Please add your name and a working phone number.</p><?php endif; ?>
    <h2 class="disp text-3xl md:text-5xl font-medium mb-9"><?= e($d['form_title']) ?></h2>
    <?php lead_form('contact-page'); ?></div>
  </div></div>
</section>
<?php if (!empty($_GET['city'])): ?><script>document.addEventListener('DOMContentLoaded',function(){var s=document.querySelector('select[name=city]');if(s)for(var o of s.options)if(o.text==<?= json_encode((string)$_GET['city']) ?>)s.value=o.text})</script><?php endif; ?>
<?php }

function sec_body(array $p, array $d): void { ?>
<section class="max-w-3xl mx-auto px-5 md:px-10 pt-20 md:pt-32">
  <div class="rich text-ink/75 text-lg leading-relaxed"><?= render_rich($d['html']) ?></div>
</section>
<?php }

function sec_children(array $p, array $d): void {
    $q = db()->prepare("SELECT * FROM pages WHERE parent_id=? AND status!='trash' ORDER BY sort,title"); $q->execute([$p['id']]);
    $kids = array_filter($q->fetchAll(), fn($k) => page_live($k) && !$k['placeholder']); if (!$kids) return; ?>
<section class="max-w-[88rem] mx-auto px-5 md:px-10 pt-20">
  <h2 data-rise class="disp on-light text-3xl md:text-5xl font-medium"><?= e($d['title']) ?></h2>
  <div class="mt-10 grid sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3 md:gap-4"><?php foreach ($kids as $k): ?><a href="<?= e(page_href($k)) ?>" class="cityp"><span><?= e(tok($k['title'])) ?></span></a><?php endforeach; ?></div>
</section>
<?php }

function sec_related(array $p, array $d): void {
    $others = array_filter(services_all(true), fn($s) => $s['id'] != $p['id'] && !$s['placeholder']); if (!$others) return; ?>
<section class="max-w-[88rem] mx-auto px-5 md:px-10 pt-20">
  <h2 data-rise class="disp on-light text-3xl md:text-5xl font-medium"><?= e($d['title']) ?></h2>
  <div class="mt-10 grid sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3 md:gap-4"><?php foreach (array_slice($others, 0, 8) as $k): ?><a href="<?= e(page_href($k)) ?>" class="cityp"><span><?= e(tok($k['title'])) ?></span></a><?php endforeach; ?></div>
</section>
<?php }

function render_thanks(array $p, bool $preview): void {
    $d = tok_deep(page_sections($p)[0]['data'] ?? ['text' => '']);
    page_head($p, $preview); ?>
<section class="relative overflow-hidden min-h-[100svh] pt-24 pb-10 grid place-items-center px-5 text-center">
  <div class="absolute -top-24 -left-24 w-[26rem] h-[26rem] rounded-full bg-aqua/25 blur-3xl"></div>
  <div class="absolute bottom-0 right-0 w-[26rem] h-[26rem] rounded-full bg-tide/15 blur-3xl"></div>
  <canvas id="confetti" class="absolute inset-0 w-full h-full pointer-events-none" aria-hidden="true"></canvas>
  <div class="relative max-w-2xl">
    <svg class="mx-auto" width="130" height="150" viewBox="0 0 100 120" fill="none" aria-hidden="true"><path id="tkC" d="M50 6C50 6 12 50 12 78a38 38 0 0 0 76 0C88 50 50 6 50 6Z" stroke="#0B5C70" stroke-width="2.2"/><path id="tkP" d="M32 78l13 13 24-28" stroke="#38C6D9" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/></svg>
    <h1 data-words class="disp font-medium text-[clamp(2.8rem,7vw,5.6rem)] mt-8 leading-[1.02]"><?= words($p['h1']) ?></h1>
    <p class="hero-in mt-6 text-lg text-ink/65 max-w-md mx-auto"><?= e($d['text']) ?> <a class="inline-flex items-center min-h-[2.75rem] text-tide underline underline-offset-4" href="tel:<?= e(c('phone_raw')) ?>"><?= e(c('phone')) ?></a>.</p>
    <a data-magnet href="/" class="hero-in btn btn-line dark mt-10">Back to home</a>
  </div>
</section>
<script>
addEventListener('load',function(){
  if(!window.gsap) return;
  var c=document.getElementById('tkC'),p=document.getElementById('tkP');
  [c,p].forEach(function(el){var l=el.getTotalLength();el.style.strokeDasharray=l;el.style.strokeDashoffset=l;});
  gsap.to(c,{strokeDashoffset:0,duration:1.1,ease:'power2.inOut'});
  gsap.to(p,{strokeDashoffset:0,duration:.6,delay:.9,ease:'power2.out'});
  if(matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  var cv=document.getElementById('confetti'),x=cv.getContext('2d'),W,H,bits=[];
  function size(){W=cv.width=cv.offsetWidth;H=cv.height=cv.offsetHeight}size();
  var cols=['#38C6D9','#7FE0EA','#0B5C70','#E08A57'];
  for(var i=0;i<80;i++)bits.push({x:W/2,y:H*.36,vx:(Math.random()-.5)*13,vy:-Math.random()*12-3,r:Math.random()*5+3,c:cols[i%4],life:1});
  (function f(){x.clearRect(0,0,W,H);var alive=0;
    bits.forEach(function(b){b.vy+=.28;b.x+=b.vx;b.y+=b.vy;b.life-=.007;if(b.life>0&&b.y<H+20){alive++;x.globalAlpha=Math.max(b.life,0);x.beginPath();x.arc(b.x,b.y,b.r,0,6.3);x.fillStyle=b.c;x.fill();}});
    if(alive)requestAnimationFrame(f);})();
});
</script>
<?php page_foot(); }
