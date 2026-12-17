# Test report, additions and what was not verified

Run on the local site (PHP 8.2 built-in server, port 8100, Windows). Final run after the last code change: round trip **62 of 62**, security and quality **31 of 31**. Scripts: `tests/cms_test.php` and `tests/quality_test.php`; raw results are written to `tests/last_result.json` and `tests/last_quality.json`. The tests were adapted from the handyman site (new texts, session cookie `plsess`, port 8100, time zone America/Chicago). Test data (pages, enquiries, uploads) is removed by the scripts. The temporary admin used for the runs was deleted afterwards: there is no admin account in the database.

## 1. Round trip tests (dashboard change, then the public HTML source)

| # | Change | Result |
|---|---|---|
| 1 | H1 and paragraph | Pass. New text in the source, old text gone, undo restores it |
| 2 | Bold, italic, H3, list, table | Pass. `<strong> <em> <h3> <ul> <table>`; a pasted `<script>` is stripped |
| 3 | Internal link, then slug change | Pass. Link follows the new address; old URL (and the child's old URL) 301 |
| 4 | External link new tab and nofollow | Pass. `target="_blank"` and `rel="nofollow noopener"` |
| 5 | SEO title and description | Pass. `<title>`, description, Open Graph and Twitter all match |
| 6 | Canonical, noindex, untick sitemap | Pass |
| 7 | Upload image, replace, alt rule | Pass. WebP and 480/960 sizes made; replace keeps id, path and alt; publish blocked without alt; PHP, SVG and HTML uploads refused |
| 8 | Hide, show, reorder section | Pass |
| 9 | Menu item and footer | Pass |
| 10 | Phone, hours, address in Settings | Pass. Header, footer, contact page and schema |
| 11 | FAQ edit | Pass. On the page and in FAQPage schema only on the owning page |
| 12 | Schedule | Pass. Hidden and out of the sitemap before the time, live after, with no action |
| 13 | 410, 301, delete, restore | Pass |
| 14 | New page under a parent | Pass. Nested URL, breadcrumb schema, sitemap, link picker |
| 15 | Restore older revision | Pass |
| 16 | Redirect manager | Pass. Chain flattened, loop refused, CSV import, 404 logged |
| 17 | robots.txt and discourage switch | Pass. Protected lines stay, warning bar shows |
| 18 | Custom JSON-LD | Pass. Valid output, invalid JSON refused |
| extra | Two editors on one page | Pass. The stale save is refused with a warning |

Business pack: new service page, new area page (starts hidden, noindex, 404 publicly), project, quote form to enquiry (with the picked jobs), status change, form without a CSRF token refused. All pass. Product pack: not applicable (no shop, no Orders area).

Brand and city change (tests 10c to 10f, added in the second pass): the test changes brand, city, state, area list, email, WhatsApp and Facebook in Settings, then reads the home, services, about, contact, thank you and 404 pages. Every page shows the new brand and city and none of the old brand, old city or old areas. The title reads `Plumber in Dallas, TX | Zeta Pipeworks`, schema name and locality follow, the stats count equals the number of areas (`{areas}` token), WhatsApp and Facebook buttons appear. Undoing restores everything. The same check was also made once by editing the database directly and crawling all pages. The `{city}` `{state}` `{brand}` `{phone}` tokens are expanded only when the page is shown and are never stored expanded.

## 2. Quality tests

| Area | Result |
|---|---|
| Signed out access | Every admin page redirects to login; signed out POSTs and JSON endpoints refused |
| Login | Same message for wrong user and wrong password; locked after 5 wrong tries; session expiry; logout |
| CSRF | Every admin POST without a token returns 400 and changes nothing |
| SQL injection, XSS | Payloads in search boxes, login, titles, rich text and the public form are escaped, stripped or do nothing |
| Uploads | `.php`, double extension, fake GIF with PHP, SVG, HTML, path traversal all refused |
| Direct access | Database, `inc/`, `tests/`, `bin/`, README not downloadable |
| Schema | Every JSON-LD block parses; every URL inside is absolute; business type is `Plumber` |
| Links and images | No broken internal links or images; every `img` has alt; one H1 per page |
| Admin sweep | 16 admin screens return 200 with no PHP warnings or notices, no em or en dashes (the checklist URL is a save-and-redirect action) |

## 3. Responsive checks (built-in browser, emulated widths)

Method: a script measured horizontal overflow, grid children cut off by the viewport, tap targets under 44 px and the number of service columns.

| Width | Pages | Result |
|---|---|---|
| 375 | Home, Services, About, Contact, Thank you, 404 | No sideways scroll (scrollWidth equals 375). Cards stack to one column. No tap target under 44 px after fixes (brand link, contact links and footer links were fixed) |
| 768 | The five pages | No overflow, two service columns |
| 1024 | The five pages | No overflow, three service columns. Nav links and header button fixed to 44 px. Footer phone, email and credit link fixed to 44 px |

Also checked at 375 on the home page: the loader finishes and hides, the burger opens a full-screen menu with links, Call and Request a quote and closes again, adding jobs from the service tiles and chips fills the pick bar and the hidden `tasks` field, the FAQ opens. Desktop screenshots of every home section were reviewed by eye (hero, about, services, why, process, quote builder, gallery, pricing, areas, FAQ, call to action, footer).

The 768 and 1024 widths were audited before the last tap target fixes. After them, 1024 and 375 were re-audited on the home page and 375 on the contact page, with zero small targets; 768 was not run again.

## 4. Baseline versus final (same URLs, before and after the CMS work)

`tests/baseline/baseline.php` recorded status, title, description, H1, canonical, robots, Open Graph count, schema type, image count, missing alt and word count before the CMS tests. `tests/baseline/after.php` repeated it after all edits and undo steps. Result: **identical on all 8 URLs** (home, services, about, contact, thanks, robots.txt, sitemap.xml, `/admin/` which redirects to login). Because this is a new site there is no earlier live version to compare; the baseline proves the tests leave no trace.

## 5. Second pass: accuracy and polish

* **Brand, city, phone, email, hours, address, logo, favicon, WhatsApp and social links** all follow Settings. Found and fixed: logo and favicon did nothing on the page, WhatsApp and social links were never shown, empty email or hours showed as blank rows. Now a logo replaces the water drop, a default drop favicon is used when none is set, WhatsApp and social links show as pills in the footer and contact page, and empty fields are hidden.
* **Statements that were not true and were removed:** "photos help", "send a photo" and "From your photos" (the form has no photo upload), a Houston specific claim about slab foundations and clay soil (now generic and tied to the city setting), "Do I need to be home" (an invented policy, replaced by a question about several jobs), a fixed "8 area cities" and "Twelve jobs" (now counted from Settings), and "Re pipe" (now "Repipe").
* **Added:** a "While you wait" safety section on the home page (shut off the water, mind the electrics, leave if you smell gas), editable like any section.
* **Seed fix:** the first run registered the small image sizes as extra library items; now only the 16 real photos are registered.
* Baseline versus the second pass: status, titles, H1, canonical, robots, schema and image counts are identical on all URLs. The contact description lost the word "photos", and word counts moved (home 1429 to 1503, services 768 to 754, about 321 to 310, contact 527 to 508) because of the copy changes above.

## 5b. Copy audit

The rendered text of the five public pages was searched for en and em dashes (none; the only hyphens are in phone numbers) and for "24/7", "same day", "free ", "insured", "licensed and", "years", "guarantee" and "best " (none). No reviews, ratings, licence numbers or prices are shown. Gas line and major re pipe work are stated as needing the proper licensed trade. The audit was run on the rendered HTML, not on each admin screen text.

## 6. Additions list (beyond the request, or new compared with the handyman site)

| Feature | Why | Where | Tested |
|---|---|---|---|
| `{city} {state} {brand} {phone}` tokens | City is a setting, so one site can be re-used for another city without rewriting copy | All text, SEO, FAQs, blocks | Round trip |
| `Plumber` business schema type | More specific than a generic business | Head | Schema test |
| Shared job picker with floating pick bar | Visitors tick jobs on tiles or chips; the quote form gets them | Home, Services | Browser at 375 and desktop; round trip |
| Fallback timer (7 seconds) | If a CDN script fails the page still shows | Head | Reasoned, not forced |
| Reduced motion path | Respects the visitor's setting | `site.js` | Not run with the OS setting on |
| While you wait safety section | Useful, accurate, adds weight to the page | Home, editable section | Rendered and checked at 375 and desktop |
| Logo, favicon, WhatsApp and social buttons from Settings | So a Settings change shows on the site | Header, footer, contact | Round trip 10e |
| `{areas}` and `{jobs}` tokens | Counts stay true when areas change | About stats | Round trip 10e |
| Launch checklist, link and image report, backup, autosave, edit conflict warning, add enquiry by hand, dismiss suggestions, draft preview, branded 404 with log | Carried over from handyman | Admin | Test suite |

## 7. Not built (proposals, ask first)

| Proposal | Why it was held back |
|---|---|
| Testimonials and review schema | Needs real reviews and written permission. None exist |
| Blog | Not requested |
| Search Console import and traffic reports | Needs the owner's Google access |
| Email replies from inside the dashboard | New service and personal data flow |
| Real service page content (12 pages) | Needs the owner's real details. They are hidden drafts |
| Area pages | Hub and template exist, hidden by default; the owner must supply real areas and write each from scratch |

## 8. Not done, or not verified

* Real email delivery: PHP `mail()` is not set up on this PC, so enquiry notices could not be sent or received. The dashboard records whether each notice was sent.
* Secure cookie flag and HTTPS behaviour (tested only over http).
* Cookie consent bar was not run in a browser.
* Only the built-in browser pane was used (Chromium based). Not tried in Safari, Firefox or on a real phone. The pane is throttled, so loader and scroll animations were checked for end state and by forcing timelines, not as a real-time feel. Smoothness of the water motion on a low end phone is unknown.
* Tailwind, GSAP, Lenis and the fonts come from CDNs, so the site was tested online only.
* Admin screens were checked for status and PHP messages and by round trip tests, not visually at 375 after the recolour. The dashboard colours (teal instead of brass) were changed in CSS only.
* The rich text editor toolbar was exercised through the round trip tests, not button by button.
* Photos: sourced from Pexels, each checked by eye for logos and readable brand text, but not reverse searched to confirm no other business uses the same image. Credits are not displayed on the site (not required by the Pexels license, but check it).
* Copy was written to avoid invented facts but has not had a legal or trade review. Placeholder brand, phone, email and hours need replacing.
* Real domain, Search Console, Business Profile, analytics and real content are not in place.
* The custom logo in the header and footer was not tried with a real logo file (the code path is simple but was only syntax checked). WhatsApp and Facebook buttons were checked in HTML, not by eye. A light logo is needed because the header and footer are dark.

## 9. Banner heading fix (third pass)

* Problem: the home headline and banner text were revealed by a GSAP timeline that started from the loader. When the loader or the animation loop stalled (slow CDN, background or throttled tab, the app preview pane), the words stayed hidden under a CSS transform.
* Fix: the headline and banner text now use CSS animations, started by a class and with a CSS fallback that shows them 4.5 seconds after load whatever happens. Scroll reveals (rise and mask) now use IntersectionObserver plus CSS transitions, with a scroll sweep and a timer as backup, and counters use a timer. Parallax, scrub text and the pipe fills still use GSAP.
* Checked in the preview pane without any workaround: the headline shows on home, About, Services, Contact and Thank you at desktop width, and on home, About and Services at 375. All 86 reveal items on the home page become visible after scrolling, and the counters reach 12, 8, 4 and 2. Round trip 62 of 62 and quality 31 of 31 pass again.

## 10. About image swap

* The home page About picture is now a new Pexels photo (a tradesperson checking a radiator valve by a bright window, file `img/radiator-valve-check.jpg`, pexels id 5691536), checked by eye for logos and readable text (a shop sign outside the window is out of focus and unreadable). Alt text is registered in Media, WebP and small sizes were made, and the caption now reads "Serving {city} and nearby" instead of "On site", because it is a stock photo. The old portrait is still used in the About page photo row and the gallery. To use another picture, change it in Pages, Home, About teaser, Picture.

## 11. Final responsive and layout audit

Tool: `tests/responsive_audit.js` (paste into the browser console at a given width). It reveals every animated block, then checks overflow, text clipped by overflow hidden, boxes whose text spills out, buttons and pills whose label wraps to two lines, tap targets under 44 px, equal left and right space, and the service card grid (columns, equal widths, equal gaps).

Run on Home, Services, About, Contact, Thank you and the 404 page at 320, 375, 768, 1024 and 1536 px, and on Home (and Services at 600 and 1280) at 414, 600, 820, 1280 and 1920 px.

| Width | Service cards | Result |
|---|---|---|
| 320 | 1 column, image on top | Clean |
| 375, 414, 600 | 1 column, image on the left | Clean, equal 24 px left and right space |
| 768, 820 | 2 columns | Clean, equal gaps (20 px) |
| 1024 | 3 columns | Clean |
| 1280, 1536, 1920 | 4 columns | Clean (a 1 px left and right difference is rounding) |

Problems found by the audit and fixed in this pass:
* Pricing cards at 768 px: the "Get my quote" button was wider than its card and clipped. Pricing now stacks to one column below 1024 px.
* Area pills: the name and state broke onto two lines at tablet widths (for example "The Woodlands"). Pills are now one line (name shortens with an ellipsis if a custom area name is very long) and the grid is 2 columns, then 3 from 1024 px, then 4 from 1280 px.
* Job chips: "Garbage disposal repair and installation" wrapped at 375 px. The service is now called "Garbage disposal service" and chips never wrap.
* "Add to my list" wrapped at 320 px. Cards stack below 360 px and the button is single line.
* Header phone link and the Thank you phone link were under 44 px high.
* Buttons now never exceed their container (`max-width:100%`) and use smaller padding on narrow phones.

Left as is on purpose: FAQ question rows wrap to two lines when the question is long. They are full width accordion rows, not buttons in a pill. The mobile menu was opened at 320 px: no overflow, all links and buttons one line.

Not covered: real devices and other browsers (Safari, Firefox), landscape phones, browser text zoom above 100 percent, and the admin screens at phone width.
