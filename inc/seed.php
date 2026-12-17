<?php
// One time setup: fills an empty database with the starting pages, services, FAQs, menus, gallery and media.
// All text may use {city} {state} {brand} {phone}, which are filled in when the page is shown.
require_once __DIR__ . '/sections.php';
require_once __DIR__ . '/content.php';

function seed_all(PDO $p): void {
    if ($p->query("SELECT COUNT(*) FROM pages")->fetchColumn() > 0) return;
    $now = date('Y-m-d H:i:s');
    $ins = $p->prepare("INSERT INTO pages(type,template,system,slug,path,title,h1,status,seo_title,seo_desc,robots_index,in_sitemap,summary,image,sections,sort,listed,placeholder,parent_id,created_at,updated_at,published_at) VALUES(:type,:template,:system,:slug,:path,:title,:h1,:status,:seo_title,:seo_desc,:ri,:sm,:summary,:image,:sections,:sort,:listed,:ph,:parent,:now,:now,:now)");
    $add = function (array $a) use ($ins, $now) {
        $ins->execute($a + [':type' => 'page', ':system' => 0, ':summary' => '', ':image' => '', ':sections' => '[]', ':sort' => 0, ':listed' => 1, ':ph' => 0, ':parent' => null, ':ri' => 1, ':sm' => 1, ':status' => 'published', ':now' => $now]);
    };
    $sec = fn(array $over) => json_encode($over, JSON_UNESCAPED_UNICODE);
    $add([':template' => 'home', ':system' => 1, ':slug' => '', ':path' => 'index.php', ':title' => 'Home',
        ':h1' => 'Water where it belongs. Plumbing fixed *properly* across {city}.',
        ':seo_title' => 'Plumber in {city}, {state} | {brand}',
        ':seo_desc' => 'Need a plumber in {city}, {state}? Leak repair, drain cleaning, water heaters, toilets and faucets. Request a quote and tell us what is going on.',
        ':sections' => $sec([['type' => 'hero_home', 'visible' => true, 'data' => ['sub' => 'From a dripping faucet to a slow drain or a water heater that has given up, tell us what is going on and a local plumber gets back to you.']]])]);
    $add([':template' => 'services', ':system' => 1, ':slug' => 'services', ':path' => 'services.php', ':title' => 'Services', ':h1' => 'Plumbing services in {city} and nearby.',
        ':seo_title' => 'Plumbing Services in {city}, {state} | {brand}',
        ':seo_desc' => 'Leak repair, drain cleaning, water heaters, toilets, faucets, disposals and sump pumps across {city}, {state} and nearby areas.',
        ':sections' => $sec([['type' => 'hero', 'visible' => true, 'data' => ['kicker' => 'Services', 'sub' => 'Everyday plumbing jobs, bundled into one visit whenever you like.', 'image' => 'img/copper-pipe-bench.jpg']]])]);
    $add([':template' => 'about', ':system' => 1, ':slug' => 'about', ':path' => 'about.php', ':title' => 'About', ':h1' => 'Local plumbers who explain the problem before they fix it.',
        ':seo_title' => 'About | {brand}, Plumber in {city}, {state}',
        ':seo_desc' => 'Meet the local plumbing team behind {brand}. Plain explanations, tidy work and honest advice for {city} homes.',
        ':sections' => $sec([['type' => 'hero', 'visible' => true, 'data' => ['kicker' => 'About us', 'sub' => '', 'image' => 'img/plumber-wrench.jpg']], ['type' => 'cta', 'visible' => true, 'data' => ['title' => 'Got a plumbing problem on your list?']]])]);
    $add([':template' => 'contact', ':system' => 1, ':slug' => 'contact', ':path' => 'contact.php', ':title' => 'Contact', ':h1' => 'Tell us what is leaking, clogged or broken.',
        ':seo_title' => 'Contact | {brand}, Plumber in {city}, {state}',
        ':seo_desc' => 'Request a plumbing quote in {city}, {state} and nearby. Call or send a few details and we will get back to you.',
        ':sections' => $sec([['type' => 'hero', 'visible' => true, 'data' => ['kicker' => 'Contact', 'sub' => 'Call, or fill in the form and we will come back to you.', 'image' => 'img/dripping-faucet.jpg']]])]);
    $add([':template' => 'thanks', ':system' => 1, ':slug' => 'thanks', ':path' => 'thanks.php', ':title' => 'Thank you', ':h1' => 'Got it. We are on it.', ':seo_title' => 'Thank you | {brand}', ':seo_desc' => 'We got your request.', ':ri' => 0, ':sm' => 0]);
    $add([':template' => 'hub', ':slug' => 'areas', ':path' => '/areas/', ':title' => 'Areas we cover', ':h1' => 'Areas we cover', ':status' => 'draft', ':ph' => 1, ':ri' => 0, ':seo_title' => '', ':seo_desc' => '']);
    // services as pages (hidden placeholders until the owner writes real content)
    $svc = $p->prepare("INSERT INTO pages(type,template,slug,path,title,h1,status,placeholder,robots_index,in_sitemap,summary,image,sort,listed,parent_id,seo_title,seo_desc,created_at,updated_at) VALUES('service','service',?,?,?,?, 'draft',1,0,1,?,?,?,1,2,?,?,?,?)");
    foreach (services_default() as $i => $s) {
        $slug = slugify($s[0]);
        $svc->execute([$slug, "/services/$slug/", $s[0], $s[0] . ' in {city}, {state}', $s[1], 'img/' . $s[2] . '.jpg', $i + 1,
            $s[0] . ' in {city}, {state} | {brand}', $s[0] . ' in {city}, {state}. ' . $s[1] . ' Tell us what is wrong and we will get back to you.', $now, $now]);
    }
    // FAQs
    $faq = [
        ['What should I do first if a pipe is leaking?', 'Turn off the water at the shutoff valve under the fixture, or at the main shutoff for the house. Most homes have the main near the water meter or where the line enters the house. Move belongings away from the wet area, then get in touch.'],
        ['How do you price plumbing work?', 'When the job is clear we agree the price before we start. If we have to find the cause first, such as a hidden leak, we explain what we found and your options before anything else happens. If the job changes once work begins, you hear about it first.'],
        ['Which jobs need a licensed specialist?', 'Gas line work and major repipe projects need the properly licensed trade. We tell you straight away if your job falls in that group and point you the right way. It is always sensible to check the licence details of anyone you hire.'],
        ['Can you clear a drain without damaging the pipes?', 'We start with the gentlest method that is likely to work and explain what we are doing. If a clog keeps coming back we look for the reason, such as a damaged section of pipe, instead of clearing it again and again.'],
        ['My water heater is not making hot water. What can I check?', 'Look for a tripped breaker, a pilot light that has gone out on a gas unit, or water around the base of the tank. If the tank is leaking, shut off the water supply to it and get in touch. If you ever smell gas, leave the house and call your gas utility or emergency services.'],
        ['Which areas do you cover?', 'We cover {city} and the nearby areas listed on this page. If your area is not listed, send a message and ask.'],
        ['Can I ask for more than one job at once?', 'Yes. Tick every job you need on the quote form and we will look at them together. Several small jobs can share one visit.'],
    ];
    $fi = $p->prepare("INSERT INTO faqs(q,a,sort,owner_page_id) VALUES(?,?,?,1)"); $fp = $p->prepare("INSERT OR IGNORE INTO faq_pages(faq_id,page_id) VALUES(?,?)");
    foreach ($faq as $i => $f) { $fi->execute([$f[0], $f[1], $i]); $id = $p->lastInsertId(); foreach ([1, 2, 4] as $pg) $fp->execute([$id, $pg]); }
    // menus
    $mi = $p->prepare("INSERT INTO menus(location,label,page_id,url,sort,col) VALUES(?,?,?,?,?,?)");
    foreach ([['header', 'Services', null, 'index.php#services'], ['header', 'About', 3, ''], ['header', 'FAQ', null, 'index.php#faq'], ['header', 'Contact', 4, ''], ['footer', 'Home', 1, ''], ['footer', 'Services', 2, ''], ['footer', 'About', 3, ''], ['footer', 'Contact', 4, '']] as $i => $m)
        $mi->execute([$m[0], $m[1], $m[2], $m[3], $i, $m[0] === 'footer' ? 'Explore' : '']);
    // projects (gallery). Last number is the tile shape: 0 standard, 1 tall, 2 wide.
    $pj = $p->prepare("INSERT INTO projects(title,image,sort,col) VALUES(?,?,?,?)");
    foreach ([['Fitting pipe under a sink', 'img/under-sink-fittings.jpg', 0, 2], ['Plumber with a pipe wrench', 'img/plumber-portrait.jpg', 1, 1], ['Working copper pipe at the bench', 'img/copper-pipe-bench.jpg', 2, 0], ['Adjusting a brass valve fitting', 'img/hands-adjusting-pipe.jpg', 3, 0], ['Pipe wrench ready for the job', 'img/plumber-wrench.jpg', 4, 2], ['Tightening pipework with a wrench', 'img/wrench-under-hood.jpg', 5, 0], ['Safety gear on and ready', 'img/plumber-goggles.jpg', 6, 0], ['Neat run of pipe on a wall', 'img/grey-pipe-run.jpg', 7, 1]] as $r) $pj->execute($r);
    // blocks
    $b = $p->prepare("INSERT INTO blocks(k,label,data) VALUES(?,?,?)");
    $b->execute(['cta', 'Call to action band (before the footer)', json_encode(['kicker' => 'Start here', 'title' => 'A small drip is *easier* to fix than a big flood.', 'btn' => 'Request a quote'])]);
    $b->execute(['footer', 'Footer heading and blurb', json_encode(['title' => 'Plumbing that *flows*.', 'blurb' => 'Local plumbers for {city} homes. Plain explanations, tidy work and straight answers about what needs a licensed specialist.'])]);
    // media: register the pictures already on the site (alt text written for each)
    $alts = [
        'hero-pipe-fitting' => 'Gloved plumber threading a steel fitting onto a pipe beside blue pipe tools',
        'under-sink-fittings' => 'Plumber\'s hands tightening brass and steel pipe fittings under a sink',
        'hands-adjusting-pipe' => 'Person turning a brass valve fitting on a pipe in a utility space',
        'copper-pipe-bench' => 'Plumber holding a copper pipe in a bench vise while working on a fitting',
        'plumber-portrait' => 'Plumber in a yellow hard hat and hi vis vest holding a pipe wrench indoors',
        'radiator-valve-check' => 'Tradesperson checking a radiator valve and pipe beside a bright window',
        'plumber-wrench' => 'Plumber in a yellow hard hat and red gloves holding a pipe wrench',
        'plumber-goggles' => 'Plumber in a white hard hat, safety glasses and orange vest looking to one side',
        'wrench-under-hood' => 'Gloved hands using an adjustable wrench on pipework under a metal hood',
        'wrench-wet-sink' => 'Metal wrench resting in a stainless steel sink covered in water droplets',
        'dripping-faucet' => 'Water dripping from a kitchen faucet into a dark sink',
        'grey-pipe-run' => 'Run of grey plastic pipes with neat bends clipped to a white wall',
        'bathroom-water-heater' => 'Bright bathroom with a vanity and tap and a wall mounted water heater reflected in the mirror',
        'drain-closeup' => 'Close up of a chrome sink drain with a few drops of water',
        'tap-blue-pipe' => 'Chrome outdoor tap fitted to a wall with a blue pipe',
        'valve-run' => 'Metal pipe run with shutoff valves along a dark wall',
        'toilet-check' => 'Man in a white polo shirt kneeling beside a toilet to check the bathroom floor',
    ];
    $mm = $p->prepare("INSERT OR IGNORE INTO media(path,orig_name,alt,w,h,bytes,mime,created_at) VALUES(?,?,?,?,?,?,?,?)");
    foreach (glob(__DIR__ . '/../public/img/*.jpg') as $f) {
        $n = basename($f, '.jpg'); if (preg_match('/-(480|960)$/', $n)) continue; $sz = @getimagesize($f);
        $mm->execute(["img/$n.jpg", "$n.jpg", $alts[$n] ?? '', $sz[0] ?? 0, $sz[1] ?? 0, filesize($f), 'image/jpeg', $now]);
        if (function_exists('imagewebp') && !is_file(preg_replace('/\.jpg$/', '.webp', $f))) media_make_variants("img/$n.jpg");
    }
    $cl = $p->prepare("INSERT OR IGNORE INTO checklist(k,done) VALUES(?,0)");
    foreach (['robots', 'sitemap', 'canonical', 'analytics', 'search_console', 'redirects_old', 'real_phone', 'real_content', 'gbp', 'noindex_off'] as $k) $cl->execute([$k]);
}
