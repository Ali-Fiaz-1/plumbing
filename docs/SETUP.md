# Setup note

## Where things are

| Path | What |
|---|---|
| `public/` | The web root. Point the domain here. |
| `public/admin/` | The dashboard (`/admin/`) |
| `public/assets/site.css`, `site.js` | The design (Tidewater theme) and its motion |
| `inc/` | Code (not served). `bootstrap.php` has the database layer and default settings, `content.php` pages, redirects and the `{city}` tokens, `seo.php` head tags, schema, sitemap, robots, `suggest.php` the Suggestions rules, `sections.php` the default copy and services, `render.php` and `layout.php` the page markup, `seed.php` the first-run content |
| `data/site.db` | The SQLite database (pages, settings, enquiries, admin hash). Not served: `data/.htaccess` denies it and it is outside `public/` |
| `public/uploads/` | Pictures you upload. Scripts cannot run there |
| `public/img/` | The 16 starter photos (Pexels) |
| `bin/set_admin.php` | Creates or resets the one admin account |
| `tests/` | Automated checks (not part of the site, do not upload) |

There is no config file with secrets. The only secret is the admin password hash in the database.

## Create or reset the admin account

No admin account exists in this folder. On the machine that has PHP and the site folder:

```
php bin/set_admin.php
```

It asks for a username and a password (12 characters or more), stores only a hash, and replaces any existing account. This is also how you reset a lost password. There is no "forgot password" screen on purpose. Choose your own username and password and keep them out of chat, email and git.

No shell on the host? Run `php bin/set_admin.php --sql` on your own computer. It prints two SQL lines you paste into any SQLite tool.

## Running it locally

```
php -S 127.0.0.1:8100 -t public public/router.php
```

Then open http://127.0.0.1:8100/ and http://127.0.0.1:8100/admin/ .

The first request creates `data/site.db`, applies the schema and loads the starter content.

## Changing the city, brand and areas

Settings holds Business name, City, State, phone, email, hours and the area list (one per line). Page text, SEO titles, descriptions, FAQs and blocks use the tokens `{city}`, `{state}`, `{brand}` and `{phone}`. They are filled in when the page is shown, so changing the city in Settings changes the whole site and the SEO titles ("Plumber in {city}, {state} | {brand}"). The editor shows the raw tokens on purpose. Do not replace them with typed city names.

## Deploying (when you decide to)

1. Needs PHP 8.1 or newer with `pdo_sqlite`, `gd` (with WebP), `fileinfo`, `dom`, `mbstring`. Apache with `mod_rewrite` and `.htaccess` allowed (the rewrite rules are in `public/.htaccess`). On nginx, send every request that is not an existing file to `public/page.php`, `/robots.txt` to `robots.php` and `/sitemap.xml` to `sitemap.php`.
2. Upload the whole folder. Make `data/` and `public/uploads/` writable by PHP.
3. Run `bin/set_admin.php` once.
4. Sign in, open SEO tools, set the **public site address** (for example `https://plumbing.systematicitsolutions.com`) and, when ready to go live, switch off Discourage search engines.
5. Use HTTPS. The session cookie gets the Secure flag automatically on HTTPS.
6. Set the "Email that receives new enquiries" in Settings. PHP `mail()` must be configured on the host; the enquiry list shows whether each notice was sent.
7. The site needs internet access for Tailwind, GSAP, Lenis and Google Fonts (all loaded from CDNs). If a script fails, a 7 second fallback shows all content without animation.

## Backups

Dashboard, Backup, Download. Also copy `public/uploads/`. To restore, replace `data/site.db` with the downloaded file.

## If something breaks

* White page or error: read the PHP error log. Check `data/` is writable.
* Locked out after wrong passwords: wait 15 minutes, or run `php bin/set_admin.php` (it clears the lock).
* A page change does not show: nothing is cached by the CMS. Clear your browser cache or any CDN cache.
* Wrong content after an edit: Page editor, Advanced tab, Earlier versions, Restore.
* Site hidden from Google by mistake: SEO tools, untick Discourage search engines.
* Start again from the starter content: stop the server, delete `data/site.db`, open the site. (This also deletes the admin account, enquiries and edits.)
