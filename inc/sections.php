<?php
// Section registry: which sections each template has, their editable fields and default text.
// Field types: text, textarea, rich, image, list (with 'item' sub-fields).
// Any text may use {city} {state} {brand} {phone}; they are filled in when the page is shown.
function services_default(): array {
    return [
     ['Leak repair', 'Dripping taps, wet cabinets and weeping joints. We trace where the water comes from and fix that spot.', 'wrench-wet-sink'],
     ['Drain cleaning', 'Slow sinks, backed up tubs and gurgling drains cleared and checked afterwards.', 'drain-closeup'],
     ['Water heater repair and replacement', 'No hot water, odd noises or a damp tank, looked at and sorted.', 'bathroom-water-heater'],
     ['Toilet repair and replacement', 'Running, blocked or rocking toilets repaired, or swapped like for like.', 'toilet-check'],
     ['Faucet and fixture installation', 'New taps, showerheads and fixtures fitted, sealed and tested.', 'dripping-faucet'],
     ['Garbage disposal service', 'Jammed, humming or leaking disposals repaired, replaced or installed.', 'under-sink-fittings'],
     ['Sump pump repair and installation', 'Pumps and float switches tested, repaired or replaced before heavy rain arrives.', 'valve-run'],
     ['Pipe repair', 'Cracked, corroded or leaking sections of pipe repaired or replaced.', 'copper-pipe-bench'],
     ['Shower and tub repair', 'Leaky valves, weak flow and dripping spouts put right.', 'wrench-under-hood'],
     ['Shutoff valves and water lines', 'Stuck or leaking shutoff valves and supply lines replaced so you can stop the water fast.', 'hands-adjusting-pipe'],
     ['Outdoor taps and hose bibs', 'Dripping spigots and leaking hose bibs repaired or replaced.', 'tap-blue-pipe'],
     ['Repipe assessment', 'Thinking about replacing old pipes? We look at the options and flag what needs a licensed specialist.', 'grey-pipe-run'],
    ];
}

function section_types(): array {
    $why = [['Price before the wrench', 'Tell us the job and a few details and we explain the likely cost before anyone picks up a tool. If the job changes once a wall is open, you hear it first.'], ['Local to {city}', 'Every area has its own pipe materials, ground conditions and weather. We look for the cause of a problem, not only the symptom.'], ['Tidy and respectful', 'Floors protected, work area cleaned and the repair tested before we say we are done.'], ['Plain explanations', 'We show you the worn part, say what failed and why, and let you decide what happens next.'], ['Honest about limits', 'Gas line and major repipe work needs the proper licensed trade. We say so up front and point you the right way.'], ['Easy to reach', 'Call or use the form. Pick whatever suits you and we take it from there.']];
    $steps = [['Tell us what is wrong', 'Tick your jobs and add a short note. It takes about a minute.'], ['We confirm details', 'We read your request, ask any questions and explain the next step.'], ['Pick a time', 'Choose a window that suits you and we confirm it with you.'], ['Fixed and tidied', 'We repair it, test the work, clean up and walk you through what we did.']];
    $price = [['Fixed quote', 'When the job is clear, like a toilet swap or a new faucet, we agree the price before work starts.'], ['Diagnose first', 'For a hidden leak or a stubborn clog we find the cause first, then explain your options and the cost before we go on.'], ['Bundled visit', 'Several small jobs can share one visit instead of being booked one by one.']];
    $stats = [['{jobs}', 'Everyday jobs'], ['{areas}', 'Areas served'], ['4', 'Steps to done'], ['2', 'Ways to reach us']];
    $values = [['Straight talk', 'You hear what is wrong, what we suggest and what it costs before work begins.'], ['Respect for your home', 'We protect the area we work in and leave it tidy.'], ['Honest limits', 'When a job needs a different licensed trade we say so and point you the right way.']];
    $T = fn($k, $l, $d = '') => ['k' => $k, 'label' => $l, 'type' => 'text', 'default' => $d];
    $A = fn($k, $l, $d = '') => ['k' => $k, 'label' => $l, 'type' => 'textarea', 'default' => $d];
    $I = fn($k, $l, $d = '') => ['k' => $k, 'label' => $l, 'type' => 'image', 'default' => $d];
    $R = fn($k, $l, $d = '') => ['k' => $k, 'label' => $l, 'type' => 'rich', 'default' => $d];
    $L = fn($k, $l, $a, $b, $d) => ['k' => $k, 'label' => $l, 'type' => 'list', 'sub' => [$a, $b], 'default' => $d];
    return [
      'hero' => ['label' => 'Banner', 'fixed' => true, 'fields' => [$T('kicker', 'Small line above the headline', ''), $A('sub', 'Paragraph under the headline'), $I('image', 'Banner picture', 'img/copper-pipe-bench.jpg')]],
      'hero_home' => ['label' => 'Home banner', 'fixed' => true, 'fields' => [$T('kicker', 'Small line above the headline', 'Plumber in {city}, {state}'), $A('sub', 'Paragraph under the headline'), $I('image', 'Banner picture', 'img/hero-pipe-fitting.jpg'), $T('btn', 'Main button text', 'Request a quote'), $L('facts', 'Three facts in the glass panel', 'Label', 'Value', [['Serving', '{city} and nearby'], ['Request', 'Online or by phone'], ['Jobs', 'Big and small']])]],
      'marquee' => ['label' => 'Moving job strip (uses your services list)', 'fields' => []],
      'about_home' => ['label' => 'About teaser', 'fields' => [$T('label', 'Label', 'About us'), $A('text', 'Statement (lights up as you scroll)', 'Water problems never pick a good moment, and finding a plumber in {city} should not feel like a gamble. We keep it simple. We explain the problem plainly, agree the price before we start, protect your home while we work in it, and tell you honestly when a job needs a different licensed trade.'), $T('link', 'Link text', 'Our story'), $I('image', 'Picture', 'img/radiator-valve-check.jpg'), $T('caption', 'Picture caption', 'Serving {city} and nearby'), $L('stats', 'Numbers', 'Number', 'Label', $stats)]],
      'services_home' => ['label' => 'Services list', 'fields' => [$T('label', 'Label', 'Plumbing services'), $T('title', 'Heading (use *stars* for italic)', 'Everyday jobs, *one call*.'), $A('intro', 'Intro', 'Tap a job to add it to your list. Bundle as many as you like into a single visit.')]],
      'why' => ['label' => 'Why choose us', 'fields' => [$T('label', 'Label', 'Why locals call us'), $T('title', 'Heading', 'Plumbing that respects your *home*.'), $L('items', 'Reasons', 'Title', 'Text', $why)]],
      'band' => ['label' => 'Full width picture', 'fields' => [$T('title', 'Words on the picture (new line allowed)', "Small leaks.\n*Big relief.*"), $I('image', 'Picture', 'img/dripping-faucet.jpg')]],
      'process' => ['label' => 'How it works', 'fields' => [$T('label', 'Label', 'How it works'), $T('title', 'Heading', 'From first message to fixed in *four steps*.'), $L('steps', 'Steps', 'Title', 'Text', $steps)]],
      'list' => ['label' => 'Quote form with job list', 'fixed' => true, 'fields' => [$T('label', 'Label', 'Request a quote'), $T('title', 'Heading', 'Tick what *needs fixing*.'), $A('intro', 'Intro', 'Choose the jobs, add a few details and we reply with the next steps.'), $T('form_title', 'Form heading', 'Where do we send your quote?')]],
      'gallery' => ['label' => 'Photo gallery (uses Projects)', 'fields' => [$T('label', 'Label', 'On the job'), $T('title', 'Heading', 'Tools out. *Sleeves up*.'), $A('intro', 'Intro', 'Wrenches, fittings, pipe and patience all come with us. You do not need to buy a thing.')]],
      'pricing' => ['label' => 'Pricing', 'fields' => [$T('label', 'Label', 'How we price'), $T('title', 'Heading', 'How we price a *plumbing job*.'), $L('items', 'Options', 'Title', 'Text', $price)]],
      'tips' => ['label' => 'While you wait (safety tips)', 'fields' => [$T('label', 'Label', 'While you wait'), $T('title', 'Heading', 'Water everywhere? *Keep calm*, then do this.'), $L('items', 'Tips', 'Title', 'Text', [['Find the shutoff', 'Turn off the water at the valve under the fixture, or at the main shutoff for the house. Most valves close when turned clockwise.'], ['Mind the electrics', 'If water is near sockets, appliances or the fuse box, keep clear. Switch the power off only if you can reach the switch without standing in water.'], ['Smell gas? Leave.', 'If you smell gas, leave the house, do not use switches or flames, and call your gas utility or emergency services from outside.']]), $T('foot', 'Small print', 'General safety information only. It does not replace advice from a qualified professional.')]],
      'areas' => ['label' => 'Service areas', 'fields' => [$T('label', 'Label', 'Where we work'), $T('title', 'Heading', 'Plumber in {city}, {state} *and nearby*.')]],
      'faq' => ['label' => 'Questions and answers', 'fields' => [$T('title', 'Heading', 'Plumbing questions, *answered*.')]],
      'cta' => ['label' => 'Call to action (edit once under Blocks)', 'fields' => [$T('title', 'Heading for this page only (leave empty to use the shared block)', '')]],
      'svclist' => ['label' => 'Services rows (uses your services list)', 'fields' => []],
      'note' => ['label' => 'Note box', 'fields' => [$T('title', 'Heading', 'What needs a *licensed specialist*.'), $A('body', 'Text', 'Gas line work and major repipe projects need the properly licensed trade. If your job falls in that group we say so straight away, and we are glad to point you the right way.')]],
      'story' => ['label' => 'Our story', 'fields' => [$A('body', 'Text (blank line starts a new paragraph, first paragraph is large)', "Plumbing is the part of the house you only think about when it stops working. We want that moment to be as calm as possible for you.\n\nYou get a plain explanation of what is wrong, the options for fixing it and the cost before work starts. We protect floors and furniture, test the repair before we leave and clean up after ourselves.\n\nEvery home in {city} has its own pipes, its own age and its own quirks, so we look for the cause of a problem and not only the symptom.\n\nSome work, such as gas line work and major repipe projects, belongs to the properly licensed trade. When your job falls in that group we say so and point you the right way.")]],
      'photos3' => ['label' => 'Three photos', 'fields' => [$I('a', 'Photo 1', 'img/plumber-portrait.jpg'), $I('b', 'Photo 2', 'img/hands-adjusting-pipe.jpg'), $I('c', 'Photo 3', 'img/plumber-goggles.jpg')]],
      'values' => ['label' => 'Principles', 'fields' => [$T('label', 'Label', 'Principles'), $T('title', 'Heading', 'What we *stand for*.'), $L('items', 'Principles', 'Title', 'Text', $values)]],
      'stats' => ['label' => 'Numbers', 'fields' => [$L('items', 'Numbers', 'Number', 'Label', $stats)]],
      'contact' => ['label' => 'Contact details and form', 'fixed' => true, 'fields' => [$T('form_title', 'Form heading', 'Request your quote'), $I('image', 'Picture', 'img/plumber-goggles.jpg')]],
      'body' => ['label' => 'Main text', 'fixed' => true, 'fields' => [$R('html', 'Content', '')]],
      'children' => ['label' => 'List of child pages', 'fields' => [$T('title', 'Heading', 'Pages in this section')]],
      'related' => ['label' => 'Related services', 'fields' => [$T('title', 'Heading', 'Other plumbing jobs we do')]],
      'thanks' => ['label' => 'Thank you message', 'fixed' => true, 'fields' => [$A('text', 'Message', 'We will be in touch soon. If it is urgent, ring the number below.')]],
    ];
}

function template_sections(): array {
    return [
      'home' => ['hero_home', 'marquee', 'about_home', 'services_home', 'why', 'band', 'process', 'list', 'gallery', 'pricing', 'tips', 'areas', 'faq', 'cta'],
      'services' => ['hero', 'svclist', 'note', 'faq', 'cta'],
      'about' => ['hero', 'story', 'photos3', 'values', 'stats', 'cta'],
      'contact' => ['hero', 'contact', 'faq'],
      'thanks' => ['thanks'],
      'content' => ['hero', 'body', 'faq', 'cta'],
      'service' => ['hero', 'body', 'faq', 'related', 'cta'],
      'hub' => ['hero', 'body', 'children', 'cta'],
    ];
}
function template_label(string $t): string {
    return ['home' => 'Home', 'services' => 'Services hub', 'about' => 'About', 'contact' => 'Contact', 'thanks' => 'Thank you', 'content' => 'Standard page', 'service' => 'Service page', 'hub' => 'Section hub'][$t] ?? $t;
}

function section_default_data(string $type): array {
    $out = [];
    foreach (section_types()[$type]['fields'] ?? [] as $f) $out[$f['k']] = $f['default'];
    return $out;
}

/** Merge stored sections with the template list: keeps order, fills defaults, ignores unknown types. */
function page_sections(array $page): array {
    $types = section_types(); $order = template_sections()[$page['template']] ?? ['hero', 'body'];
    $stored = json_decode($page['sections'] ?: '[]', true) ?: [];
    $byType = []; $seq = [];
    foreach ($stored as $s) { if (isset($types[$s['type'] ?? '']) && in_array($s['type'], $order, true) && !isset($byType[$s['type']])) { $byType[$s['type']] = $s; $seq[] = $s['type']; } }
    foreach ($order as $t) if (!isset($byType[$t])) { $byType[$t] = ['type' => $t, 'visible' => true, 'data' => []]; $seq[] = $t; }
    $res = [];
    foreach ($seq as $t) {
        $s = $byType[$t];
        $d = array_merge(section_default_data($t), array_filter((array)($s['data'] ?? []), fn($v) => $v !== null));
        $vis = !empty($types[$t]['fixed']) ? true : (($s['visible'] ?? true) !== false);
        $res[] = ['type' => $t, 'visible' => $vis, 'data' => $d];
    }
    return $res;
}
