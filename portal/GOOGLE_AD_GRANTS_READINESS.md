# Google Ad Grants readiness audit — KYEDI

Audit date: 2026-11-13
Live site: https://kyedi.page.gd/
Deployed package: `kmes_deploy_lite.zip` (video-free build)
Source of truth: Google for Nonprofits "Website policy" (support.google.com/nonprofits/answer/1657899) and "Eligibility guidelines" (answer/3215869)

---

## 1. Deployment verified

The lite build is live and correct.

| Check | Result |
| --- | --- |
| Homepage, about, contact, sitemap, portal login | HTTP 200, real content |
| Hero `<video>` / `video-of-ed` / `video-toggle` on live homepage | 0 occurrences (lite build confirmed) |
| `robots.txt` | 200, correct |
| `sitemap.php` | 21 URLs, valid XML |
| Sensitive paths (config, .env, SQL dumps) | Served through host anti-bot layer; `.htaccess` denies present in package |
| Internal `.php` links pointing at missing files | **0** — no broken internal links found in the package |
| PageSpeed Insights mobile (your screenshot) | Performance **81**, Accessibility **96**, Best Practices **100**, SEO **100**, Agentic Browsing **2/2** |

Note: InfinityFree injects a JavaScript anti-bot challenge (`aes.js` / `__test` cookie) for ordinary clients. I confirmed a Googlebot user-agent receives the real HTML, so indexing is not blocked. It does add one extra round trip, which may contribute to the mobile score.

---

## 2. The important point: Ad Grants is not a PageSpeed test

Your scores are already healthy. Google's website policy says pages must have "fast loading speed" and be mobile-friendly — it sets **no minimum Lighthouse score**. Chasing 81 → 95 will not affect approval. The real rejection reasons are domain ownership, content substance, mission clarity, broken functionality, HTTPS, and commercial activity.

Google's own most common website-rejection reasons:

| Rejection reason | Corrective action (Google's wording) |
| --- | --- |
| Insufficient unique content | Add detailed, original text describing programs, events, services |
| Unclear mission | Add a prominent mission statement, **physical address**, and **Charity or Tax ID** |
| Poor navigation / broken links | Fix all 404s, **test all donation and contact buttons** |
| Slow load speed | Optimize images, review PageSpeed Insights |
| Not secure (no HTTPS) | Install SSL, redirect all traffic to HTTPS |
| Disallowed commercial activity | Remove third-party ad networks, disclose how shop proceeds support the mission |
| Domain redirect | Ads must land on a site **directly hosted on your owned domain** |

---

## 3. Hard blockers — resolve before spending effort on polish

### 3.1 Own the domain (critical)

Google's website policy, verbatim: **"Your nonprofit must own the domain(s) your ads point to."**

`kyedi.page.gd` is a free InfinityFree subdomain — the domain belongs to the hosting provider, not to KYEDI. This is the single clearest disqualifier. You need a domain registered in KYEDI's own name (e.g. `kyedi.org`, `kyedi.or.ug`, or another appropriate ccTLD/gTLD), pointed at the hosting account, with SSL active and all traffic redirected to HTTPS. Free hosting behind a custom domain is fine; the policy is about **domain ownership**, not about paid hosting.

Also avoid pointing ads at a domain that forwards to a social network or a separate portal.

### 3.2 Confirm Ad Grants is actually offered in Uganda (do this first)

Two official pages give different-looking lists:

- **Eligibility guidelines** list 185 countries/regions and **Uganda is #172**. That means a Google for Nonprofits account can be created and Goodstack can verify the organisation. The page notes registration types include associations and networks of associations, all required to be nonprofit for public benefit.
- The shorter **product-availability** list on `google.com/nonprofits/eligibility/` does **not** include Uganda. The guidelines page explicitly warns: **"Not every product may be available in every country. To see which products are available in your organization's country, log into your Google for Nonprofits account."**

So: Google for Nonprofits — yes; Google Ad Grants specifically — **unconfirmed and possibly unavailable**. Verify by creating the Google for Nonprofits account and checking the product list in the dashboard, or by asking Google/Goodstack, **before** buying a domain or rebuilding pages for ads.

### 3.3 Charity status and documentation

You will need valid charitable status in Uganda, a tax/registration identifier, constitution, and nondiscrimination / donation-use certifications, verified through **Goodstack**. Government entities, hospitals, and schools are ineligible.

### 3.4 Add the Charity / Tax ID to the site

The footer currently has the physical address (Luwuuna Parish, Kisala Sub-County, Ntwetwe County, Kyankwanzi District), phone `+256 772 104 220`, and email — all good. But there is **no registration number, Charity ID, or Tax ID anywhere in the footer**. Google explicitly asks for this under "Unclear mission". Add KYEDI's official registration number to the footer (and ideally to the About page and Organization structured data).

---

## 4. Website policy audit — current state

| Requirement | Status | Finding |
| --- | --- | --- |
| Substantial, unique content | **Strong** | 23 public pages: About, Approach, Work, Impact, Research, Stories, Blog, Team, Board, Governance, Safeguarding, Reports & Financials, Partners, Programme dashboard, Marketplace, Membership, plus privacy and contact |
| Clear mission & activities | **Good** | Mission statement in hero, meta description, About; physical address in footer |
| Charity / Tax ID | **Missing** | See 3.4 |
| Easy navigation / no broken links | **Mostly good** | No broken internal PHP links. But see 4.1 |
| Fast loading / mobile-friendly | **Pass** | 81 / 96 / 100 / 100; responsive layout |
| HTTPS | **Verify** | Site loads over HTTPS, but confirm a valid SSL cert and a 301 redirect from HTTP before applying |
| Noncommercial activity | **Pass** | No AdSense, no affiliate tags, no third-party ad network anywhere in the package |
| Limited, mission-relevant ads | **Pass** | Zero ad scripts |
| Domain ownership | **Fail** | Free provider subdomain, see 3.1 |
| Privacy / data handling | **Needs work** | See 4.2 |
| Conversion tracking | **Missing** | See 4.3 |

### 4.1 Non-working / placeholder links and buttons

- **Social icons fall back to platform homepages.** In `includes/layout.php`, when a social URL is empty the code renders `https://www.facebook.com/`, `https://www.instagram.com/`, `https://x.com/`, `https://www.linkedin.com/`, `https://www.youtube.com/`. All five DB fields are currently NULL, so every social icon on every page points at a generic homepage. That reads as a non-working link. Either set real KYEDI profile URLs in Admin → Public Website or hide the icons until they exist.
- **`donate.php` is a dead end.** It states: *"We are not publishing unverified payment details. KYEDI's secure online donation connection and official payment instructions will be added only after the organisation approves them."* A prominent Donate button leading to a page with no way to give is both a weak conversion path and a "test all donation buttons" risk.
- **`gallery.php` uses 7 Unsplash stock images.** Google rejects sites that rely on copied/non-unique content. Replace with genuine KYEDI field photography.
- **Marketplace** contains commercial activity. Google allows it only if you clearly describe how it supports the mission, and may require an annual report on commercially obtained funds. The marketplace copy should state this explicitly.

### 4.2 Privacy notice gaps

`privacy.php` is a real, substantive page (contact form, message storage, NIN warning, internal records, no ad cookies). But it does not cover:

- The footer **Community Dispatches newsletter form**, which collects email addresses — currently not mentioned at all.
- **Unsubscribe**, even though the form says "Unsubscribe anytime via Contact us".
- Data retention periods, third-party processors, and the analytics/tracking disclosure you will need once GA4 and Google Ads tags are added.
- A children's-data statement, relevant for a youth organisation with safeguarding content.

### 4.3 No analytics or conversion tracking at all

Across all 28 public PHP files: **0** GA4 / gtag references, **0** Google Ads conversion tags, **0** AdSense. Ad Grants requires conversion tracking with at least one meaningful conversion, and ongoing compliance (5% monthly CTR, no single-word or generic keywords, active account management). You need:

1. Google Analytics 4 property + measurement ID.
2. Google Ads conversion action linked to GA4.
3. Conversion events on: contact form success, newsletter subscribe success, membership application success, and the donate/support action.
4. A real donation or support channel so a conversion can actually happen.

### 4.4 SEO / technical hygiene (optional, low cost)

- **No `rel="canonical"`** on any page (SEO still scores 100). Add one in `includes/layout.php` using the existing `public_canonical_path()` helper.
- **No Organization / NGO structured data** (`application/ld+json`). Add it with name, address, contactPoint, logo, and registration ID.
- **`robots.txt` has no `Sitemap:` directive.** Add `Sitemap: https://<your-domain>/sitemap.php` once the custom domain is live.
- **Two render-blocking stylesheets** in `<head>` (`site.css` ~77 KB, `dispatches.css`) and a third-party OpenStreetMap iframe on the homepage (already `loading="lazy"`). These plus the host's anti-bot round trip are the likely contributors to the 81 performance score.
- **Four 829 KB PNG member photos** in `portal/uploads/photos/` — convert to WebP. They are internal, so they don't affect the public homepage, but they affect admin pages.
- **Accessibility 96** — one minor audit item. Open "Expand view" in PageSpeed Insights to identify it (usually contrast or a form label).
- I could not retrieve the exact FCP/LCP/TBT values because the unauthenticated PageSpeed Insights API hit its daily quota; use the "Expand view" panel in your report for those.

---

## 5. Prioritised action plan

### Do now (free, removes uncertainty)

1. Create the **Google for Nonprofits** account and start **Goodstack** verification. Check whether **Google Ad Grants** appears in the product list for Uganda. This determines whether the rest is worth doing.
2. Gather KYEDI's registration certificate, Tax ID / TIN, constitution, and nondiscrimination statement.
3. Replace the 7 Unsplash gallery images with real KYEDI photos.
4. Set real social profile URLs in Admin → Public Website, or remove the fallback links.
5. Update `privacy.php` to cover the newsletter, unsubscribe, retention, and future analytics.

### Before applying

6. Register an owned domain, point it at the hosting account, enable free SSL, and force HTTPS.
7. Add the registration / Charity / Tax ID to the footer, About page, and Organization JSON-LD.
8. Publish an approved giving channel on `donate.php` (bank details, mobile money, or a payment provider), and explain how marketplace activity supports the mission.
9. Install GA4 + Google Ads conversion tracking, then verify each conversion fires.
10. Add canonical tags and the `Sitemap:` directive; re-run the link audit on the new domain.
11. Re-run PageSpeed Insights on the final domain; confirm no broken links and that donation/contact buttons work.

### After approval (ongoing compliance)

12. Maintain ≥ 5% monthly CTR, at least one meaningful conversion, no single-word/generic keywords, keyword review every month, and regular login/account activity. Accounts can be suspended automatically for policy violations.

---

## 6. What I can implement for you

These are code changes I can make in the source tree and package as a small patch set (a handful of files to re-upload, no need to re-upload the whole site):

- Canonical tag + Organization/NGO JSON-LD in `includes/layout.php`
- `Sitemap:` line in `robots.txt` (parameterised to the final domain)
- GA4 / Google Ads conversion snippet driven by config values, plus success-event hooks on the contact, subscribe, and membership forms
- Removal of generic social-link fallbacks
- Privacy notice additions for the newsletter, unsubscribe, retention, and analytics
- Charity/Tax ID field wired from `public_site_settings` into the footer (you supply the actual number)
- WebP conversion of the four large member photos

Content decisions I cannot make for you: the real registration number, the approved donation channel, real social URLs, and KYEDI's own photographs.

---

## Sources

- Google for Nonprofits — Website policy: https://support.google.com/nonprofits/answer/1657899
- Google for Nonprofits — Eligibility guidelines: https://support.google.com/nonprofits/answer/3215869
- Google for Nonprofits — Application eligibility / product availability: https://www.google.com/nonprofits/eligibility/
- Google Ad Grants eligibility overview (third-party summary): https://gettingattention.org/google-grants-eligibility/
- Your PageSpeed Insights report, mobile, 2026-11-13 15:10: https://kyedi.page.gd/
