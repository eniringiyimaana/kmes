# Public website readiness verdict

Checked: 2026-11-13, live at https://kyedi.page.gd/
Method: 20 live pages crawled and rendered, all 21 sitemap URLs, production SQL audited row by row, uploaded `kmes_deploy_lite.zip` package compared against the live output.

---

## Verdict

| Question | Answer |
| --- | --- |
| Is the site **technically** ready? | **Yes — good to go.** |
| Is the site **content-complete**? | **No.** Several pages are deliberate placeholders and some content is stock/demo. |
| Is it ready for **public promotion / Google Ad Grants**? | **Not yet.** Close the P0 list first. |
| Recommended now | **Soft launch**: keep it live, share it internally with the board and partners for review, but do not promote it, submit it to Google, or point ads at it yet. |

The engineering is finished. The site is a well-built, fully functional shell — but an outside visitor, or a Google reviewer, would read several pages as "under construction". That is the only thing standing between you and a confident launch.

---

## A. What is genuinely ready (verified)

- **20 of 20** live public pages return HTTP 200 with real rendered content.
- **0 broken internal `.php` links** and **0 missing local asset references** (31 asset refs checked against the deploy package).
- All hidden protection files present (root `.htaccess`, 8 directory `.htaccess`, `portal/.env`).
- Lite build confirmed: no hero video on the live homepage, no JS errors from the removed toggle.
- PageSpeed mobile: Performance 81, Accessibility 96, Best Practices 100, SEO 100, Agentic Browsing 2/2.
- No AdSense, affiliate tags, or third-party ad networks. No hardcoded `kyedi.page.gd` or local URLs in code or database.
- Contact form, newsletter form, membership application and marketplace/registry flows are wired.
- Substantive real content: About, Approach, Work, Membership (longest page, ~10k chars), Safeguarding, Privacy, Partners (5 named local partners), Marketplace (8 products), 6 programmes, 6 governance/registry documents with full extracts, 6 team openings, 19 leadership/board role entries.
- Database is clean of dev junk: `public_contact_messages`, `public_marketplace_orders`, `public_team_applications`, `public_update_media` all empty; no `preview-*`, `example.invalid`, or "Re: Testing" rows.

---

## B. What is missing or reads as unfinished

### B1. Empty / "coming soon" pages (5 places)

| Page | What a visitor sees |
| --- | --- |
| `index.php` (homepage) | "New stories are on the way. Approved stories and updates will appear here." |
| `stories.php` | "New stories are on the way. Approved stories and updates will be published here." |
| `blog.php` | Same empty state as `stories.php` (two near-identical pages) |
| `reports.php` | "No public reports have been published yet." |
| `program-dashboard.php` | "Verified public indicators are coming soon." |

Root cause: `public_updates` has **0 rows** and `public_update_media` is empty. Publishing even 3–5 real stories clears all five at once, because the homepage story cards are driven by the same table.

Related: `impact.php` is written entirely in future tense ("We will measure…", "KYEDI will use…") with no reported results.

### B2. The homepage figures strip is actively unflattering

> "KYEDI at a glance — **5 Active members** · **0 Projects worked on** · **1 Training programme** · **3 Community connections**"

A public homepage showing a literal zero is worse than showing no strip at all. These come from live internal DB counts. Either hide the strip until the numbers are meaningful, or replace with reviewed, defensible figures. Note `dashboard_figures_public` is currently `0` in `public_site_settings`.

### B3. Stock photography presented as authentic

`gallery.php` claims *"100% Authentic Field Shifts"*, *"Authentic photographic documentation of our daily work"* and *"Safeguarding Consent Verified"* — but all **6 gallery items** use stock images. The production DB contains **28 stock URLs**:

- `public_gallery`: 6 `images.unsplash.com` + 6 `picsum.photos`
- `public_marketplace_products`: 8 `images.unsplash.com` + 8 `picsum.photos`
- plus 1 Google Drive link

The captions are specific and real-sounding ("Kiln Firing & Quality Inspection at Luwuuna Clay Quarry", "14,000 bricks delivered", named supervisors), which makes the stock photos a credibility problem, not just an aesthetic one. Google's Ad Grants policy explicitly rejects sites with insufficient unique content.

### B4. "Meet our team" with no people

`public_leadership` has **19 rows**, but every row has `name = ''` and `consent_confirmed = 0`. So `team.php` and `board.php` list only office titles ("Vice Chairperson", "Treasurer") with responsibility descriptions and monogram initials — no named individuals. This is a legitimate safeguarding/consent choice, but Google's guidance asks for a board/staff page, and the page heading says "Meet our team". Decide either to publish names with documented consent, or change the heading/copy so the page honestly describes the governance structure rather than promising people.

### B5. Donate is a dead end

`donate.php`: *"We are not publishing unverified payment details… secure online donation connection and official payment instructions will be added only after the organisation approves them."* A prominent Donate button with no way to give is a non-working conversion path. Google's rejection guidance says to "test all donation and contact buttons".

### B6. Other known gaps (carried from the Ad Grants audit)

- **5 social icons** all point to generic platform homepages (`facebook.com/`, `instagram.com/`, `x.com/`, `linkedin.com/`, `youtube.com/`) because all five URL fields are NULL.
- **No Charity / Tax / registration ID** anywhere on the site. Google's "Unclear mission" remedy explicitly requires it alongside the address.
- **No GA4, no Google Ads conversion tags, no conversion goals** in any of the 28 public PHP files.
- **No `rel="canonical"`**, no Organization/NGO JSON-LD, no `Sitemap:` line in `robots.txt`.
- `privacy.php` covers the contact form but not the footer newsletter form (which collects emails), unsubscribe, retention, or future analytics disclosure.
- `public_newsletter_subscriptions` contains **1 row** with a personal name and Gmail address dated 2026-10-10. If that is a test row carried over from development, delete it; if it is a genuine subscriber, confirm consent and keep it.
- Marketplace is commercial activity (8 products). Ad Grants allows it only with a clear statement of how proceeds support the mission, and may require an annual report on commercially obtained funds.
- Partner logos need approval before publication.

---

## C. Priority punch list

### P0 — before calling the site publicly launched

1. Publish 3–5 real, approved stories/updates via Admin → Public Website. This clears the homepage, `stories.php`, `blog.php`, and gives the sitemap real entries.
2. Replace the 28 stock image URLs with genuine KYEDI photographs (or, if photos are not ready yet, remove the "100% Authentic / Consent Verified" claims and the gallery/marketplace image blocks until they are).
3. Fix the homepage figures strip — hide it or use reviewed numbers. Do not publish "0 Projects worked on".
4. Replace the 5 generic social fallbacks with real KYEDI profile URLs, or hide the icons.
5. Decide the donation path: publish approved giving instructions, or change the "Donate" CTA to a working "Contact us to support" conversion.
6. Add at least one real, approved report to `reports.php` and either publish verified dashboard indicators or clearly reframe `program-dashboard.php` as a description of the measurement framework.
7. Delete the stray newsletter subscriber row if it is test data.

### P1 — before applying for Google Ad Grants

8. Confirm Ad Grants is offered in Uganda (see `GOOGLE_AD_GRANTS_READINESS.md` §3.2).
9. Buy and connect the owned domain (see `DOMAIN_SWITCH_CHECKLIST.md`).
10. Add the Charity/Tax/registration ID to footer, About page, and Organization JSON-LD.
11. Install GA4 + Google Ads conversion tracking; define conversion events (contact, subscribe, membership, support) and verify they fire.
12. Update `privacy.php` for the newsletter, unsubscribe, retention, and analytics disclosure.
13. Add canonical tags, Organization/NGO structured data, and the `Sitemap:` directive.
14. Add the mission-support disclosure to `marketplace.php`.

### P2 — polish (does not block launch)

15. Resolve the single Accessibility 96 item (check "Expand view" in PageSpeed Insights).
16. WebP conversion of the four 829 KB internal member photos.
17. Reduce the two render-blocking stylesheets and consider replacing the OpenStreetMap iframe with a static map image + link.
18. Partner logo approvals and board/staff consent decisions.

---

## D. Bottom line

**Nothing is broken.** Every page loads, every link resolves, the forms work, the build is clean and fast, and the security files are in place. If the goal is "is the deployment healthy?", yes — good to go.

But if the goal is "can I show this to the public, a donor, or Google?", not yet. Five pages say "coming soon", the homepage advertises zero projects, the gallery claims authentic photos that are stock, and the donate button has nowhere to go. Those are content and governance decisions, not bugs — which is why they need your input rather than a code fix.

The highest-leverage single action is **publishing 3–5 real stories**, because it fixes five visible empty states at once. The second is **replacing the stock photos**, because it fixes both credibility and the Ad Grants unique-content requirement.

---

## Related documents

- `portal/GOOGLE_AD_GRANTS_READINESS.md` — eligibility, policy audit, sources
- `portal/DOMAIN_SWITCH_CHECKLIST.md` — post-purchase domain/SSL procedure
- `portal/HOSTING_CHECKLIST.md` — go-live runbook
