<?php
// Rule-based SEO suggestions. They only advise; nothing here changes content.
require_once __DIR__ . '/seo.php';

function checklist_items(): array {
    return ['robots' => 'robots.txt checked on the real domain', 'sitemap' => 'Sitemap submitted in Google Search Console', 'canonical' => 'Canonical tags checked on the live site',
        'analytics' => 'Analytics added in Settings', 'search_console' => 'Search Console verified', 'redirects_old' => 'Redirects from the old site added',
        'real_phone' => 'Real phone number and email entered', 'real_content' => 'Placeholder pages written and published', 'gbp' => 'Google Business Profile claimed, same name, address and phone',
        'noindex_off' => '"Discourage search engines" switched off'];
}
function page_text(array $p): string {
    $t = [$p['h1']];
    foreach (page_sections($p) as $s) {
        if (!$s['visible']) continue;
        foreach ($s['data'] as $v) {
            if (is_string($v) && !preg_match('#^(img/|uploads/)#', $v)) $t[] = $v;
            elseif (is_array($v)) foreach ($v as $it) foreach ((array)$it as $x) if (is_string($x)) $t[] = $x;
        }
    }
    $t[] = $p['summary'];
    return trim(html_entity_decode(strip_tags(implode(' ', $t))));
}
function first_paragraph(array $p): string {
    foreach (page_sections($p) as $s) if ($s['visible'] && $s['type'] === 'body') { if (preg_match('#<p[^>]*>(.*?)</p>#is', $s['data']['html'], $m)) return strip_tags($m[1]); return strip_tags($s['data']['html']); }
    return page_text($p);
}
function body_html(array $p): string {
    $h = ''; foreach (page_sections($p) as $s) if ($s['visible'] && $s['type'] === 'body') $h .= $s['data']['html']; return $h;
}
function word_count(string $s): int { return str_word_count($s); }
function shingles(string $s): array {
    $w = preg_split('/\W+/', strtolower($s), -1, PREG_SPLIT_NO_EMPTY); $out = [];
    for ($i = 0; $i + 2 < count($w); $i++) $out[$w[$i] . ' ' . $w[$i + 1] . ' ' . $w[$i + 2]] = 1;
    return $out;
}
function similarity(string $a, string $b): float {
    $x = shingles($a); $y = shingles($b); if (!$x || !$y) return 0; $i = count(array_intersect_key($x, $y)); return $i / count($x + $y);
}

function compute_suggestions(): array {
    $out = []; $add = function (string $check, string $prio, string $page, string $what, string $why, string $fix, string $key = '') use (&$out) {
        $out[] = ['key' => md5($check . '|' . $key . '|' . $page), 'check' => $check, 'prio' => $prio, 'page' => $page, 'what' => $what, 'why' => $why, 'fix' => $fix];
    };
    $pages = array_values(array_filter(db()->query("SELECT * FROM pages WHERE status!='trash' ORDER BY id")->fetchAll(), fn($p) => page_live($p) || $p['status'] === 'draft'));
    $live = array_values(array_filter($pages, 'page_live'));
    $edit = fn($p, $tab = '') => "page_edit.php?id={$p['id']}" . ($tab ? "#$tab" : '');
    // site-wide
    if (c('discourage') === '1') $add('site_block', 'High', 'Whole site', 'Search engines are blocked.', 'Google is told not to index the site. Fine on staging, fatal after launch.', 'seo_tools.php');
    if (!trim(c('gsc_verify'))) $add('site_gsc', 'High', 'Whole site', 'No Search Console verification code.', 'Search Console shows how Google sees the site and lets you submit the sitemap.', 'seo_tools.php');
    if (!trim(c('ga4')) && !trim(c('gtm'))) $add('site_ga', 'High', 'Whole site', 'No analytics (GA4 or GTM) set up.', 'Without it you cannot see which pages bring enquiries.', 'settings.php');
    if (!db()->query("SELECT 1 FROM pages WHERE status!='trash' AND (slug LIKE '%privacy%')")->fetch()) $add('site_privacy', 'High', 'Whole site', 'No privacy policy page.', 'The enquiry form collects names and phone numbers, so a privacy policy is needed.', 'page_edit.php?new=page');
    if (!db()->query("SELECT done FROM checklist WHERE k='sitemap'")->fetchColumn()) $add('site_sitemap', 'High', 'Whole site', 'Sitemap not marked as submitted to Google.', 'Submitting /sitemap.xml helps new pages get found sooner.', 'index.php');
    if (preg_match('/555/', c('phone')) || str_contains(c('email'), 'example.com')) $add('site_placeholder', 'High', 'Whole site', 'The phone number or email is still a placeholder.', 'Customers and Google see wrong contact details. They also appear in the schema.', 'settings.php');
    if (!c('street') && !c('postal')) $add('site_address', 'Medium', 'Whole site', 'No street address or postal code in Settings.', 'Local SEO works best when the name, address and phone match your Business Profile. Leave blank if you hide your address.', 'settings.php');
    $n = (int)db()->query("SELECT COUNT(*) FROM leads WHERE status='new' AND created_at<'" . date('Y-m-d H:i:s', strtotime('-24 hours')) . "'")->fetchColumn();
    if ($n) $add('leads_old', 'High', 'Enquiries', "$n enquiries have waited over 24 hours.", 'Fast replies win jobs.', 'leads.php?status=new');
    $titles = []; $descs = []; $h1s = []; $kws = [];
    foreach ($live as $p) {
        if ($p['template'] === 'thanks') continue;
        $titles[strtolower(seo_page_title($p))][] = $p; $descs[strtolower($p['seo_desc'])][] = $p; $h1s[strtolower($p['h1'])][] = $p; if ($p['focus_kw']) $kws[strtolower($p['focus_kw'])][] = $p;
    }
    foreach ($live as $p) {
        if ($p['template'] === 'thanks') continue; $nm = $p['title'];
        $tl = mb_strlen(seo_page_title($p)); $dl = mb_strlen($p['seo_desc']);
        if (trim($p['seo_title']) === '') $add('title_missing', 'High', $nm, 'SEO title is missing.', 'It is the headline shown in Google.', $edit($p, 'seo'));
        if (trim($p['seo_desc']) === '') $add('desc_missing', 'High', $nm, 'Meta description is missing.', 'Google will invent a snippet that may not sell the page.', $edit($p, 'seo'));
        if (trim($p['h1']) === '') $add('h1_missing', 'High', $nm, 'The H1 is missing.', 'Every page needs one clear main heading.', $edit($p, 'content'));
        if (count($titles[strtolower(seo_page_title($p))] ?? []) > 1) $add('title_dup', 'High', $nm, 'Another page has the same SEO title.', 'Duplicate titles make pages compete with each other.', $edit($p, 'seo'));
        if ($p['seo_desc'] && count($descs[strtolower($p['seo_desc'])] ?? []) > 1) $add('desc_dup', 'High', $nm, 'Another page has the same description.', 'Each page should have its own snippet.', $edit($p, 'seo'));
        if ($p['h1'] && count($h1s[strtolower($p['h1'])] ?? []) > 1) $add('h1_dup', 'High', $nm, 'Another page has the same H1.', 'Each page should say what is unique about it.', $edit($p, 'content'));
        if ($tl > 60) $add('title_long', 'Medium', $nm, "SEO title is $tl characters (60 is the guide).", 'Google may cut the end off.', $edit($p, 'seo'));
        if ($p['seo_desc'] && ($dl > 160 || $dl < 110)) $add('desc_len', 'Medium', $nm, "Description is $dl characters (aim for 110 to 160).", $dl > 160 ? 'It will be cut off in results.' : 'Short snippets waste space in results.', $edit($p, 'seo'));
        if ($p['seo_desc'] && !preg_match('/[.!?]$/', trim($p['seo_desc'])) && $dl >= 150) $add('desc_cut', 'Medium', $nm, 'The description looks cut off mid sentence.', 'Visitors see a broken snippet.', $edit($p, 'seo'));
        foreach (images_in_page($p) as $im) { $m = media_get($im); if ($m && !$m['decorative'] && trim($m['alt']) === '') $add('alt_missing', 'Medium', $nm, "Image has no alt text: $im", 'Alt text helps image search and screen readers.', 'media.php?missing=1', $im); if ($m && $m['bytes'] > 400000) $add('img_big', 'Medium', $nm, "Image is large (" . round($m['bytes'] / 1024) . " KB): $im", 'Big images slow the page down.', 'media.php', $im); }
        // focus keyword
        if ($p['focus_kw']) {
            $kw = strtolower($p['focus_kw']); $miss = [];
            if (!str_contains(strtolower(seo_page_title($p)), $kw)) $miss[] = 'SEO title'; if (!str_contains(strtolower($p['h1']), $kw)) $miss[] = 'H1';
            if (!str_contains(strtolower(first_paragraph($p)), $kw)) $miss[] = 'first paragraph'; if (!str_contains($p['path'], slugify($kw)) && $p['template'] !== 'home') $miss[] = 'URL';
            if ($miss) $add('kw_missing', 'Medium', $nm, 'Focus keyword "' . $p['focus_kw'] . '" is missing from: ' . implode(', ', $miss) . '.', 'The main phrase should appear in the key places.', $edit($p, 'seo'));
            if (count($kws[$kw]) > 1) $add('kw_dup', 'Medium', $nm, 'Another page targets the same focus keyword.', 'Two pages for one phrase compete in Google.', $edit($p, 'seo'));
        }
        // thin
        $wc = word_count(page_text($p));
        if (in_array($p['template'], ['content', 'service', 'hub']) && $wc < ($p['type'] === 'service' ? 300 : 600)) $add('thin', 'Medium', $nm, "Only $wc words of text.", 'Very short pages rarely rank. Add useful detail.', $edit($p, 'content'));
        // schema / social
        if (seo_og_image($p) === '') $add('no_og', 'Medium', $nm, 'No share image set.', 'Links shared on social media will have no picture.', $edit($p, 'social'));
        if (trim($p['canonical']) !== '' && !preg_match('#^https?://#', $p['canonical'])) $add('canon_rel', 'Medium', $nm, 'Canonical is a relative address.', 'It must be a full URL.', $edit($p, 'seo'));
        // claims
        if (preg_match('/\b(guarantee[sd]?|100\s?%|cure[sd]?|risk[- ]free|number one|#1|best in (the )?(world|city|town|texas|houston)|never fail)/i', page_text($p), $m)) $add('claims', 'Medium', $nm, 'Wording that sounds like a guaranteed or absolute claim: "' . $m[0] . '".', 'Claims you cannot prove can mislead visitors and hurt trust.', $edit($p, 'content'), $m[0]);
        if ((strtotime($p['updated_at']) ?: time()) < strtotime('-6 months')) $add('stale', 'Low', $nm, 'Not updated for over 6 months.', 'Fresh pages tend to hold their rankings better.', $edit($p, 'content'));
        // orphan
        if ($p['template'] !== 'home' && !$p['system'] && !is_linked($p)) $add('orphan', 'High', $nm, 'No other page, menu or list links to this page.', 'Google finds pages through links. An orphan page is hard to discover.', 'menus.php');
        // link problems
        foreach (link_problems($p) as [$kind, $detail]) $add($kind, 'High', $nm, $detail, $kind === 'link_broken' ? 'Broken links frustrate visitors.' : 'Link straight to the final address.', $edit($p, 'content'), $detail);
        // opportunity
        foreach (link_opportunities($p, $live) as $o) $add('link_opp', 'Low', $nm, 'The text mentions "' . $o['title'] . '" but does not link to it.', 'An internal link helps visitors and ranking.', $edit($p, 'content'), $o['title']);
    }
    // area pages similarity
    $areas = array_values(array_filter($pages, fn($p) => $p['type'] === 'area'));
    for ($i = 0; $i < count($areas); $i++) for ($j = $i + 1; $j < count($areas); $j++) { $sim = similarity(page_text($areas[$i]), page_text($areas[$j])); if ($sim > 0.6) $add('area_similar', 'Medium', $areas[$j]['title'], 'Text is ' . round($sim * 100) . '% the same as the page for ' . $areas[$i]['title'] . '.', 'Near copy area pages are treated as doorway pages and can hurt the whole site.', "page_edit.php?id={$areas[$j]['id']}#content", $areas[$i]['id']); }
    $dis = array_column(db()->query("SELECT k FROM dismissed")->fetchAll(), 'k');
    $out = array_values(array_filter($out, fn($s) => !in_array($s['key'], $dis)));
    $ord = ['High' => 0, 'Medium' => 1, 'Low' => 2]; usort($out, fn($a, $b) => $ord[$a['prio']] <=> $ord[$b['prio']]);
    return $out;
}
function all_suggestions(): array { static $c = null; return $c ??= compute_suggestions(); }
function suggestion_count(): int { return count(array_filter(all_suggestions(), fn($s) => $s['prio'] === 'High')); }

function is_linked(array $p): bool {
    $id = (int)$p['id'];
    $q = db()->prepare("SELECT 1 FROM menus WHERE page_id=?"); $q->execute([$id]); if ($q->fetch()) return true;
    $q = db()->prepare("SELECT 1 FROM pages WHERE id!=? AND status!='trash' AND sections LIKE ?"); $q->execute([$id, '%page:' . $id . '"%']); if ($q->fetch()) return true;
    if ($p['type'] === 'service' && $p['listed']) return page_live(page_get(2) ?: $p);
    if ($p['type'] === 'area') return page_live($p) && !$p['placeholder'];
    if ($p['parent_id']) { $par = page_get((int)$p['parent_id']); if ($par && $par['template'] === 'hub' && page_live($par)) return true; }
    return false;
}
function internal_links(array $p): array {
    $h = body_html($p); $out = [];
    if (preg_match_all('/<a\b[^>]*href="([^"]+)"/i', $h, $m)) $out = $m[1];
    return $out;
}
function link_problems(array $p): array {
    $out = [];
    foreach (internal_links($p) as $href) {
        if (preg_match('/^page:(\d+)$/', $href, $m)) { $t = page_get((int)$m[1]); if (!$t || $t['status'] === 'trash') $out[] = ['link_broken', 'Link to a deleted page (id ' . $m[1] . ').']; elseif (!page_live($t)) $out[] = ['link_broken', 'Link to an unpublished page: ' . $t['title']]; }
        elseif (str_starts_with($href, '/') && !str_starts_with($href, '//')) {
            $path = norm_path($href); if (str_starts_with($path, '/img/') || str_starts_with($path, '/uploads/') || str_starts_with($path, '/assets/')) continue;
            $r = redirect_lookup($path); if ($r) { $out[] = ['link_redirected', 'Link to ' . $href . ' which now redirects.']; continue; }
            $t = page_by_path($path); if (!$t || !page_live($t)) $out[] = ['link_broken', 'Link to ' . $href . ' which does not exist.'];
        }
    }
    return $out;
}
function link_opportunities(array $p, array $live): array {
    $html = body_html($p); if (strlen($html) < 50) return []; $text = strtolower(strip_tags($html)); $out = [];
    foreach ($live as $o) {
        if ($o['id'] == $p['id'] || $o['template'] === 'home' || mb_strlen($o['title']) < 6 || $o['placeholder']) continue;
        if (str_contains($text, strtolower($o['title'])) && !str_contains($html, 'page:' . $o['id'] . '"') && !str_contains($html, page_href($o))) $out[] = $o;
    }
    return array_slice($out, 0, 3);
}
