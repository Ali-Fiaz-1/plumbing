# Editor guide (for the SEO person)

Open `/admin/` and sign in. Everything below is in the left menu.

## The menu

| Menu | What it is for |
|---|---|
| Overview | New enquiries, drafts, SEO score, top suggestions, 404 hits, launch checklist |
| Pages | Home, Services, About, Contact, Thank you, and any page you add. Parent and child pages shown as a tree |
| Services | One page per service. New ones appear in the home list, the quote form, the services page and the sitemap |
| Area pages | One page per city you really serve. They start hidden |
| Projects | The photo mosaic on the home page. The order sets the place and size of each tile |
| FAQs | Questions written once, shown on any page |
| Media | Upload pictures, write alt text, replace a picture, see where it is used |
| Blocks | The call to action band and the footer heading, edited once for every page |
| Menus | Header menu and footer columns |
| Enquiries | Messages from the quote form, with status, source and notes. Export to CSV |
| Redirects and 404s | Redirects (301, 302, 410), CSV import, and the list of addresses visitors tried that do not exist |
| SEO tools | Block search engines switch, title ending, default description and share image, Google and Bing codes, robots.txt, sitemap, link report |
| Suggestions | A to do list of SEO problems. Fix opens the right field. Dismiss hides one |
| Settings | Business name, city, state, phone, email, hours, address, areas, social links, analytics IDs. City, state and brand feed every page |
| Activity | Who did what and when |
| Backup | Download the database |

## The page editor

Every page has five tabs: **Content**, **URL and Parent**, **SEO**, **Social**, **Advanced**.

* **Content** is a list of sections. Use the arrows to move a section, the Show box to hide it, and the plus to open it. Sections marked "always shown" cannot be removed.
* **Save draft** keeps it private. **Publish** makes it live. **Schedule** publishes by itself at the time you choose.
* **Publish is blocked** if the H1, SEO title or meta description is empty, or a picture has no alt text.
* The editor warns you if you leave with unsaved changes, autosaves every 45 seconds, and tells you if someone else saved the page after you opened it.
* **Phone view** shows the last saved page at phone width. **Preview** opens it in a new tab, even for drafts.

## The ten most common jobs

1. **Change a heading or paragraph.** Pages, open the page, Content tab, open the section, edit, Publish.
2. **Change the phone number or opening hours.** Settings, edit, Save. It changes the header, footer, contact page and Google data everywhere.
3. **Write the SEO title and description.** Open the page, SEO tab. Aim for under 60 and 110 to 160 characters. Leave the {city} and {state} tokens in place. The counters turn red when too long. The Google preview shows the result.
4. **Add a picture.** Media, Upload, then type the alt text (what the picture shows). Then pick it in a page with Choose.
5. **Add a new service.** Services, New service. Fill in the short description and list image, write the page, untick Placeholder on the SEO tab, Publish.
6. **Add an area page.** Area pages, New area page. Only for areas you really serve. Write each one from scratch, never copy another city's text.
7. **Change a page address.** URL and Parent tab, change the slug. A 301 redirect from the old address is added for you, children included.
8. **Delete a page.** Open it, Delete or unpublish. Choose a 301 to another page, or 410 gone. The screen lists anything still linking to it first. Deleted pages stay in the Trash for 30 days.
9. **Link to another page.** In the text editor press Link to page and choose it. The link keeps working if that page's address changes. Use Link to address for outside sites (new tab, nofollow, sponsored boxes are there).
10. **Clear the Suggestions list.** Open Suggestions, press Fix on a High item, edit, save, come back.

## City, brand and the {tokens}

The site is not tied to one city. Text uses four tokens: `{city}`, `{state}`, `{brand}` and `{phone}`. They are replaced when the page is shown, so the editor shows the raw token. To move the site to another city, change City, State and the area list in Settings and every heading, title and description follows. In headings, put *stars* around words you want in the italic accent font. Keep the tokens when you rewrite text. Two more tokens work in the numbers on the About page: `{areas}` (how many areas are in Settings) and `{jobs}` (how many starter jobs).

**What follows Settings automatically:** business name (header, footer, loader, 404, titles, schema), city and state (titles, headings, text, footer, forms, schema), phone, email, hours and address (header, footer, contact page, schema; empty ones are hidden), area list (home, contact page, footer, quote form city menu), logo (replaces the water drop in the header and footer; use a light logo, because those areas are dark), favicon, WhatsApp, Facebook, Instagram and Google profile (small buttons in the footer and contact page, and Google data). If you leave a field empty it simply does not show.

## What you must confirm before launch (placeholders in the starter copy)

* The brand name "Bright Tide Plumbing" is a placeholder. Check it is not in use by a real business, then change it in Settings.
* The phone `(713) 555-0142`, `hello@example.com` and the opening hours are placeholders.
* Houston and the eight starter areas are placeholders. Only list areas you really serve.
* No licence numbers, insurance, years in business, review scores, response times, "24/7" or prices are stated anywhere, because none were given. Add them only when they are true and you can prove them. The pricing section explains how a job is priced in general terms; check it matches how you really quote.
* Gas line work and major re pipe jobs are described as needing the proper licensed trade. Check this matches your licences and local rules.
* The "While you wait" safety tips on the home page are general advice (shut off the water, keep clear of electrics, leave if you smell gas). Check you are happy with the wording.
* The 12 service pages start as hidden drafts. Write each one, untick Placeholder on the SEO tab, then Publish.
* The photos are stock (Pexels). They show no real team or jobs. Swap in your own photos in Media (Replace keeps the alt text and places).
* Gallery captions describe what the stock photo shows. They are not claims about jobs you did. Replace photo and caption together when you have real work to show.

## Before the real launch

1. Settings: real phone, email, address, areas, analytics ID.
2. SEO tools: set the public site address, add the Search Console code, then turn off **Discourage search engines**.
3. Write and publish the placeholder service pages.
4. Add a privacy policy page.
5. Submit `/sitemap.xml` in Google Search Console and tick the checklist on the Overview.
