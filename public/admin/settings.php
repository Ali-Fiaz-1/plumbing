<?php require __DIR__ . '/_a.php';
$fields = [
 'Business' => [['brand', 'Business name'], ['phone', 'Phone (as shown to visitors)'], ['phone_raw', 'Phone for the call link, e.g. +17135550142'], ['whatsapp', 'WhatsApp number (optional)'], ['email', 'Public email'], ['notify_email', 'Email that receives new enquiries'], ['hours', 'Opening hours (as shown to visitors)'], ['hours_schema', 'Opening hours for Google, one per line, e.g. Mo-Fr 08:00-17:00']],
 'Address' => [['street', 'Street address (leave empty to hide it)'], ['city', 'City'], ['state', 'State'], ['postal', 'Postal code']],
 'Areas served' => [['areas', 'One city per line. These appear in the form, footer and schema.']],
 'Social and profiles' => [['facebook', 'Facebook address'], ['instagram', 'Instagram address'], ['google_profile', 'Google Business Profile address']],
 'Brand files' => [['logo', 'Logo (path from Media)'], ['favicon', 'Favicon (path from Media)']],
 'Tracking' => [['ga4', 'GA4 measurement ID (G-XXXX)'], ['gtm', 'Google Tag Manager ID (GTM-XXXX)'], ['fb_pixel', 'Facebook pixel ID (numbers)']],
 'Time' => [['tz', 'Time zone, e.g. America/Chicago']],
];
$longs = ['areas', 'hours_schema'];
if (a_post()) {
    $err = [];
    foreach ($fields as $g => $fl) foreach ($fl as [$k, $l]) { $v = trim((string)($_POST[$k] ?? '')); if ($k === 'tz' && !in_array($v, timezone_identifiers_list())) { $err[] = 'Unknown time zone.'; continue; }
        if ($k === 'ga4' && $v && !preg_match('/^G-[A-Z0-9]+$/', $v)) { $err[] = 'GA4 ID must look like G-ABC123.'; continue; } if ($k === 'gtm' && $v && !preg_match('/^GTM-[A-Z0-9]+$/', $v)) { $err[] = 'GTM ID must look like GTM-ABC123.'; continue; } if ($k === 'fb_pixel' && $v && !preg_match('/^\d+$/', $v)) { $err[] = 'Pixel ID must be numbers only.'; continue; }
        if (in_array($k, ['email', 'notify_email']) && $v && !filter_var($v, FILTER_VALIDATE_EMAIL)) { $err[] = "$l is not a valid email."; continue; }
        if ($k === 'brand' && $v === '') { $err[] = 'Business name cannot be empty.'; continue; }
        set_setting($k, $v); }
    set_setting('consent_required', !empty($_POST['consent_required']) ? '1' : '0');
    if ($err) a_flash('err', $err); else { log_act('settings_save'); a_flash('ok', 'Settings saved. The site is updated everywhere.'); }
    a_redirect('settings.php');
}
a_head('Settings', 'Settings'); ?>
<div class="top"><h1>Settings</h1></div><p class="muted">One place for company details. Changing them here updates the header, footer, contact page, forms and Google data.</p>
<form method="post"><?= a_csrf() ?>
<?php foreach ($fields as $g => $fl): ?><div class="card"><h2><?= e($g) ?></h2><div class="grid g2"><?php foreach ($fl as [$k, $l]): ?><label class="f" <?= in_array($k, $longs) ? 'style="grid-column:1/-1"' : '' ?>><?= e($l) ?><?= in_array($k, $longs) ? '<textarea name="' . $k . '" rows="5">' . e(c($k)) . '</textarea>' : '<input type="text" name="' . $k . '" value="' . e(c($k)) . '">' ?></label><?php endforeach; ?></div>
<?php if ($g === 'Tracking'): ?><label class="f" style="font-weight:400"><input type="checkbox" name="consent_required" value="1" <?= c('consent_required') === '1' ? 'checked' : '' ?>> Ask visitors to accept cookies before tracking loads (needed in some regions). Names, emails and phone numbers are never sent to trackers.</label><?php endif; ?></div><?php endforeach; ?>
<button class="btn b">Save settings</button></form><?php a_foot();
