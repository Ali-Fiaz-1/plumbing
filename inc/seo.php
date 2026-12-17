<?php
// SEO engine: head tags, schema, sitemap, robots.txt.
require_once __DIR__ . '/content.php';

const ROBOTS_PROTECTED = ["Disallow: /admin/", "Disallow: /api/", "Disallow: /cart/", "Disallow: /checkout/", "Disallow: /account/"];

function seo_page_title(array $p): string {
    $t = trim($p['seo_title']) !== '' ? $p['seo_title'] : ($p['h1'] ?: $p['title']);
    return tok($t . (c('title_suffix') !== '' ? ' ' . c('title_suffix') : ''));
}
function seo_description(array $p): string { return tok(trim($p['seo_desc']) !== '' ? $p['seo_desc'] : c('default_desc')); }
function seo_noindex(array $p, bool $preview = false): bool {
    return $preview || !$p['robots_index'] || $p['placeholder'] || !page_live($p) || c('discourage') === '1';
}
function seo_canonical(array $p): string { return trim($p['canonical']) !== '' ? $p['canonical'] : abs_url(canon_path($p)); }
function seo_og_image(array $p): string {
    foreach ([$p['og_image'], $p['image'] ?? '', c('default_og')] as $i) if (trim((string)$i) !== '') return abs_url($i);
    return '';
}
function page_breadcrumbs(array $p): array {
    $crumbs = [['Home', '/']]; $chain = []; $cur = $p; $guard = 0;
    while ($cur && $guard++ < 6) { $chain[] = $cur; $cur = $cur['parent_id'] ? page_get((int)$cur['parent_id']) : null; }
    foreach (array_reverse($chain) as $c) if ($c['template'] !== 'home') $crumbs[] = [$c['title'], page_href($c)];
    return $crumbs;
}
function business_schema(): array {
    $s = ['@context' => 'https://schema.org', '@type' => 'Plumber', '@id' => abs_url('/#business'), 'name' => c('brand'), 'url' => abs_url('/'),
        'telephone' => c('phone_raw') ?: c('phone'), 'email' => c('email')];
    if (c('logo')) $s['logo'] = abs_url(c('logo'));
    $s['image'] = abs_url(c('default_og') ?: 'img/hero-pipe-fitting.jpg');
    $s['areaServed'] = array_map(fn($a) => ['@type' => 'City', 'name' => $a . ', ' . c('state')], areas_list());
    $addr = ['@type' => 'PostalAddress', 'addressLocality' => c('city'), 'addressRegion' => c('state'), 'addressCountry' => 'US'];
    if (c('street')) $addr['streetAddress'] = c('street'); if (c('postal')) $addr['postalCode'] = c('postal');
    $s['address'] = $addr;
    if (trim(c('hours_schema')) !== '') $s['openingHours'] = array_values(array_filter(array_map('trim', preg_split('/\R/', c('hours_schema')))));
    $same = array_values(array_filter([c('facebook'), c('instagram'), c('google_profile')])); if ($same) $s['sameAs'] = $same;
    return $s;
}
function page_schema(array $p, array $faqs): array {
    $out = [business_schema()];
    $out[] = ['@context' => 'https://schema.org', '@type' => 'WebSite', '@id' => abs_url('/#website'), 'url' => abs_url('/'), 'name' => c('brand'), 'publisher' => ['@id' => abs_url('/#business')]];
    if ($p['template'] !== 'home') {
        $items = []; foreach (page_breadcrumbs($p) as $i => $cr) $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $cr[0], 'item' => abs_url($cr[1])];
        $out[] = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }
    if ($p['type'] === 'service') {
        $out[] = ['@context' => 'https://schema.org', '@type' => 'Service', 'name' => tok($p['title']), 'description' => seo_description($p), 'url' => abs_url(page_href($p)),
            'provider' => ['@id' => abs_url('/#business')], 'areaServed' => array_map(fn($a) => ['@type' => 'City', 'name' => $a . ', ' . c('state')], areas_list())];
    }
    $own = array_values(array_filter($faqs, fn($f) => (int)$f['owner_page_id'] === (int)$p['id']));
    if ($own) $out[] = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]], $own)];
    if (trim((string)$p['custom_jsonld']) !== '' && json_decode($p['custom_jsonld']) !== null) $out[] = json_decode($p['custom_jsonld'], true);
    return $out;
}
function tracking_head(): string {
    $h = ''; $consent = c('consent_required') === '1';
    $ga = trim(c('ga4')); $gtm = trim(c('gtm')); $fb = trim(c('fb_pixel'));
    if (!$ga && !$gtm && !$fb) return '';
    $load = '';
    if ($gtm && preg_match('/^GTM-[A-Z0-9]+$/', $gtm)) $load .= "(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s);j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','$gtm');";
    if ($ga && preg_match('/^G-[A-Z0-9]+$/', $ga)) $load .= "var s=document.createElement('script');s.async=true;s.src='https://www.googletagmanager.com/gtag/js?id=$ga';document.head.appendChild(s);window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config','$ga');";
    if ($fb && preg_match('/^\d+$/', $fb)) $load .= "!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src='https://connect.facebook.net/en_US/fbevents.js';s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script');fbq('init','$fb');fbq('track','PageView');";
    if ($load === '') return '';
    if ($consent) return "<script>window.__loadTracking=function(){if(window.__tl)return;window.__tl=1;$load};if(localStorage.getItem('cookie_ok')==='1')window.__loadTracking();</script>\n";
    return "<script>$load</script>\n";
}
function seo_head_tags(array $p, bool $preview, array $faqs): string {
    $title = seo_page_title($p); $desc = seo_description($p); $canon = seo_canonical($p); $img = seo_og_image($p);
    $robots = []; $robots[] = seo_noindex($p, $preview) ? 'noindex' : 'index'; $robots[] = $p['robots_follow'] ? 'follow' : 'nofollow';
    $ogt = tok(trim($p['og_title']) !== '' ? $p['og_title'] : $title); $ogd = tok(trim($p['og_desc']) !== '' ? $p['og_desc'] : $desc);
    $twt = tok(trim($p['tw_title']) !== '' ? $p['tw_title'] : $ogt); $twd = tok(trim($p['tw_desc']) !== '' ? $p['tw_desc'] : $ogd);
    $twi = trim($p['tw_image']) !== '' ? abs_url($p['tw_image']) : $img;
    $t = '<title>' . e($title) . "</title>\n";
    $t .= '<meta name="description" content="' . e($desc) . "\">\n";
    $t .= '<meta name="robots" content="' . implode(', ', $robots) . "\">\n";
    $t .= '<link rel="canonical" href="' . e($canon) . "\">\n";
    $t .= '<meta property="og:type" content="' . ($p['type'] === 'service' ? 'article' : 'website') . "\">\n";
    $t .= '<meta property="og:site_name" content="' . e(c('brand')) . "\">\n";
    $t .= '<meta property="og:title" content="' . e($ogt) . "\">\n";
    $t .= '<meta property="og:description" content="' . e($ogd) . "\">\n";
    $t .= '<meta property="og:url" content="' . e($canon) . "\">\n";
    if ($img) $t .= '<meta property="og:image" content="' . e($img) . "\">\n";
    $t .= '<meta property="og:locale" content="' . e(str_replace('-', '_', $p['locale'] ?: 'en-US')) . "\">\n";
    $t .= '<meta name="twitter:card" content="summary_large_image">' . "\n";
    $t .= '<meta name="twitter:title" content="' . e($twt) . "\">\n";
    $t .= '<meta name="twitter:description" content="' . e($twd) . "\">\n";
    if ($twi) $t .= '<meta name="twitter:image" content="' . e($twi) . "\">\n";
    if (c('gsc_verify')) $t .= '<meta name="google-site-verification" content="' . e(c('gsc_verify')) . "\">\n";
    if (c('bing_verify')) $t .= '<meta name="msvalidate.01" content="' . e(c('bing_verify')) . "\">\n";
    if (c('favicon')) $t .= '<link rel="icon" href="/' . e(ltrim(c('favicon'), '/')) . "\">\n";
    else $t .= '<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 32 32%27%3E%3Cpath d=%27M16 2C16 2 6 13.5 6 20a10 10 0 0020 0C26 13.5 16 2 16 2z%27 fill=%27%2338C6D9%27/%3E%3Cpath d=%27M11 20a5 5 0 005 5%27 stroke=%27%23fff%27 stroke-width=%272%27 fill=%27none%27 stroke-linecap=%27round%27/%3E%3C/svg%3E">' . "\n";
    foreach (page_schema($p, $faqs) as $s) $t .= '<script type="application/ld+json">' . json_encode($s, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . "</script>\n";
    $t .= tracking_head();
    if (trim((string)$p['head_code']) !== '') $t .= $p['head_code'] . "\n";
    return $t;
}

// ---------- sitemap ----------
function sitemap_pages(): array {
    $out = [];
    foreach (db()->query("SELECT * FROM pages WHERE status!='trash' ORDER BY id")->fetchAll() as $p) {
        if (!page_live($p) || !$p['in_sitemap'] || !$p['robots_index'] || $p['placeholder'] || trim($p['redirect_to']) !== '') continue;
        if (trim($p['canonical']) !== '' && rtrim($p['canonical'], '/') !== rtrim(abs_url(canon_path($p)), '/')) continue;
        $out[] = $p;
    }
    return $out;
}
function sitemap_xml(): string {
    $x = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
    foreach (sitemap_pages() as $p) {
        $x .= "<url><loc>" . e(abs_url(canon_path($p))) . "</loc><lastmod>" . e(substr(str_replace(' ', 'T', $p['updated_at']), 0, 10)) . "</lastmod>";
        foreach (images_in_page($p) as $im) { $m = media_get($im); $x .= "<image:image><image:loc>" . e(abs_url($im)) . "</image:loc>" . ($m && $m['alt'] ? "<image:title>" . e($m['alt']) . "</image:title>" : '') . "</image:image>"; }
        $x .= "</url>\n";
    }
    return $x . "</urlset>\n";
}
function robots_txt(): string {
    if (c('discourage') === '1') return "User-agent: *\nDisallow: /\n";
    $t = "User-agent: *\nAllow: /\n" . implode("\n", ROBOTS_PROTECTED) . "\n";
    $extra = trim(c('robots_extra'));
    if ($extra !== '') {
        $lines = array_filter(array_map('trim', preg_split('/\R/', $extra)), fn($l) => $l !== '' && !preg_match('#^(allow|disallow):\s*/?\s*$#i', $l) && !preg_match('#^user-agent:\s*\*\s*$#i', $l) && !preg_match('#^sitemap:#i', $l));
        if ($lines) $t .= implode("\n", $lines) . "\n";
    }
    return $t . "\nSitemap: " . abs_url('/sitemap.xml') . "\n";
}
