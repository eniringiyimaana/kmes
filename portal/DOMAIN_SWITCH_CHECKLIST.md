# Switching KYEDI to an owned domain (post-purchase runbook)

Prepared: 2026-11-13
Current live URL: https://kyedi.page.gd/ (InfinityFree free subdomain, account `if0_43431636`)
Target: an owned domain registered in KYEDI's own name, e.g. `kyedi.org`

This is a prerequisite for Google Ad Grants. Google's website policy states:
**"Your nonprofit must own the domain(s) your ads point to."**

---

## 1. Audit result: the code is already domain-agnostic

I checked the exact package you uploaded and the production SQL dump.

| Check | Result |
| --- | --- |
| `kyedi.page.gd` in any PHP / `.htaccess` / JS / CSS / robots file | **0** (only a comment in `portal/.env`) |
| `127.0.0.1` / localhost hardcoded in the package | **0** |
| `kyedi.page.gd` in `kmes_production.sql` | **0** — no search/replace needed in the database |
| URL generation | `portal/config.php` → `kmes_detect_site_url()` reads `HTTP_HOST` and `X-Forwarded-Proto`, so `SITE_URL`, `PUBLIC_URL`, `PORTAL_URL`, `BASE_URL` follow whatever domain serves the request |
| `sitemap.php`, `og:url`, canonical paths, portal redirects, footer links | all built from `public_url()` / `PUBLIC_URL`, so they follow too |

So **no code rewrite and no DB migration of URLs** is needed. Only three small configuration files benefit from an edit (section 4).

One thing to fix for Ad Grants regardless of domain: the production DB still contains **28 stock-image URLs** (14 `images.unsplash.com`, 14 `picsum.photos`) plus one Google Drive link used in gallery/story content. Google rejects sites with copied/non-unique content. Replace these with real KYEDI photographs.

---

## 2. Buying the domain — choices that matter later

- Register it **in KYEDI's legal name**, with an organisational email, and turn on auto-renew. Google/Goodstack will cross-check the organisation's identity; a personal registrant can slow verification.
- Common choices: `.org` (cheap, universally recognised for nonprofits), `.org.ug` / `.ug` (Uganda ccTLD, may require local presence documentation). Any of these satisfies the ownership rule.
- Check the domain's **history** before paying — a previously spammed/penalised domain is hard to rehabilitate. Look it up on the Wayback Machine and Google Safe Browsing.
- Keep the registrar login separate from the InfinityFree login, and keep the DNS management at whichever provider you prefer.

---

## 3. Connecting it to InfinityFree — confirmed against the live panel

**Confirmed 2026-11-13:** the account's VistaPanel has an **Addon Domains** section. This is the correct screen to use. It reads:

> "This is the section where you can add your own domains that you have registered with a domain registrar. Once you have added your domain, a unique clearly labelled folder will be created on our system..."
>
> Note: "You must set your domains name servers to the following before adding the domain to this system:
> **ns1.infinityfree.com**
> **ns2.infinityfree.com**"

It has a **"Create an Addon Domain" → New Domain Name → Add Domain** form, and a **"Modify Addon Domain"** table with **Addon Domains | Document Root** columns (currently empty — no addon domains yet).

What this settles:

- **Nameservers are now confirmed**: `ns1.infinityfree.com` and `ns2.infinityfree.com`. Set these at the registrar **before** clicking Add Domain. No A/CNAME records are needed — InfinityFree manages the zone. Propagation can take a few hours up to 72 h. (Ignore older guides quoting `ns1.epizy.com` / `ns2.epizy.com`.)
- **This is inside the EXISTING hosting account** (`if0_43431636`), not a new account. So the MySQL databases are shared: the four `DB_*` values already in `portal/.env` (`sql200.infinityfree.com`, `if0_43431636`, `if0_43431636_kyedi_db`) should keep working. **No new database and no SQL re-import** — verify with the portal login after the switch.
- **The addon domain gets its own labelled folder / document root**, separate from the main domain's `htdocs`. The "Modify Addon Domain" table exposes a **Document Root** column, so you can choose between two options.

### Option A — Repoint the document root to `htdocs` (preferred, try first)

After adding the domain, use **Modify Addon Domain** to set its Document Root to the existing `htdocs`. If the panel accepts it, both `kyedi.page.gd` and the owned domain serve **the same 402 files and the same database** — nothing to re-upload, one copy to maintain. The canonical redirect in section 4.2 then quietly sends all free-subdomain traffic to the owned domain.

### Option B — Upload a second copy into the new folder

If the panel will not let the addon domain share `htdocs`, upload the **contents of `D:\LenovoSoftstore\kmes_deploy\`** (or extract `kmes_deploy_lite.zip`) into the newly created, clearly labelled folder — **not** the old `htdocs`. Then:

1. Keep all 9 hidden files: root `.htaccess`, the eight directory `.htaccess` files, and `portal/.env`.
2. Delete any default `index.html` / welcome page in that folder.
3. Apply the section 4 edits to **that** copy (and put the same canonical redirect in the old `htdocs/.htaccess` too, so the free subdomain also forwards).
4. Remember there are now two copies of the site — pick the owned-domain folder as authoritative and only edit that one.

> Avoid the **Client Area → Add Domain → Create a New Account** flow. That creates a genuinely separate hosting account with a different `if0_########` username, its own MySQL host/database, and would require re-importing `kmes_production.sql` and rewriting all four `DB_*` values. The Addon Domains screen is the lower-friction path.

### Using this screen, in order

1. At the registrar: set nameservers to `ns1.infinityfree.com` / `ns2.infinityfree.com`, save, and wait for propagation.
2. In **New Domain Name**, enter the bare domain only — e.g. `kyedi.org`, **no** `http://`, **no** `www`, **no** trailing slash — then click **Add Domain**.
3. Confirm both `kyedi.org` and `www.kyedi.org` resolve (with nameservers delegated, InfinityFree normally adds the `www` alias automatically; add it manually if it does not).
4. Choose Option A or B above.
5. Do **not** delete the old `htdocs` site until the new domain serves the full site correctly.
6. Issue the SSL certificate (below), then apply the section 4 file edits.

### Cloudflare alternative (only if you keep DNS at the registrar)

Point the A record at the "Website IP" in the account details. Keep the proxy **DNS-only (grey cloud)** until the origin SSL is installed, then switch to **Full (strict)** — "Flexible" SSL causes redirect loops with the HTTPS rule below. Note that if DNS stays at Cloudflare instead of being delegated to InfinityFree, the Addon Domains page may reject the nameserver check; delegating the nameservers is the simpler route here.

### SSL (required before forcing HTTPS)

Client Area → **Free SSL Certificates / SSL Certificates** → New SSL Certificate → enter the domain without `http://` or `www` → let it create the CNAME verification record → **Request Certificate** → **Install SSL Certificate Automatically**. Allow up to 1–2 hours. Confirm `https://yourdomain/` shows a valid padlock **before** enabling the redirect in section 4.

---

## 4. Three small file edits after the domain is live

Replace `kyedi.org` below with your real domain. These are the only files that need touching.

### 4.1 `portal/.env` — lock the canonical origin

Auto-detection works, but pinning the origin stops `og:url`, sitemap entries, portal redirects, and session cookie paths from ever emitting the old free-subdomain URL. Add these two lines:

```text
APP_BASE_URL=https://kyedi.org
KYEDI_PUBLIC_URL=https://kyedi.org
```

Keep the four existing `DB_*` lines unchanged (Path A). On Path B, replace them with the new account's values. Never expose this file publicly — the root `.htaccess` already denies it.

### 4.2 `.htaccess` (document root) — canonical host + force HTTPS

The HTTPS block is currently commented out. Replace it with:

```apache
<IfModule mod_rewrite.c>
  RewriteEngine On

  # 1. Canonical hostname: fold the free subdomain and www into the owned domain.
  RewriteCond %{HTTP_HOST} !^kyedi\.org$ [NC]
  RewriteRule ^ https://kyedi.org%{REQUEST_URI} [R=301,L,NE]

  # 2. Force HTTPS (InfinityFree sits behind a reverse proxy).
  RewriteCond %{HTTPS} off
  RewriteCond %{HTTP:X-Forwarded-Proto} !https
  RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [R=301,L]
</IfModule>
```

Pick **one** canonical form (with or without `www`) and use it everywhere. Rule 1 is important for Ad Grants: ads must land on the owned domain, and Google treats a redirect to a free subdomain as a rejection reason. Test in a private browser window to be sure there is no redirect loop.

### 4.3 `robots.txt` — declare the sitemap

The current file has no `Sitemap:` directive. Add one final line:

```text
User-agent: *
Allow: /
Disallow: /includes/
Disallow: /portal/
Disallow: /contact.php?
Sitemap: https://kyedi.org/sitemap.php
```

`sitemap.php` already emits URLs from `public_url()`, so it will automatically show the new domain once `APP_BASE_URL` is set.

---

## 5. Verification after the switch

1. `http://yourdomain/` → 301 → `https://yourdomain/` (single hop).
2. `http://kyedi.page.gd/` → 301 → `https://yourdomain/`; confirm no redirect loop.
3. `https://yourdomain/sitemap.php` → all `<loc>` values use the owned domain, no `page.gd`.
4. Homepage `og:url`, canonical links, nav links, and footer Staff Login all use the owned domain.
5. `/portal/login.php` loads; log in; check dashboard, uploads, and the admin → Public Website module.
6. Contact form and footer newsletter form submit successfully (session cookie + CSRF still work after the host change).
7. Sensitive paths return 403/404: `/portal/.env`, `/portal/config.php`, `/portal/db/kyedi_db.sql`, `/includes/bootstrap.php`.
8. Re-run PageSpeed Insights and Google Search Console on the new domain; add the property, submit `https://yourdomain/sitemap.php`, and request indexing.
9. Confirm SSL certificate validity and expiry; note the free certificate must be renewed (InfinityFree usually auto-renews).

---

## 6. Ad Grants sequence from here

1. **Now**: create the Google for Nonprofits account, start Goodstack verification, and confirm Google Ad Grants is actually offered in Uganda (Uganda is in the 185-country eligibility list, but not in the shorter product-availability list — this must be checked in the dashboard).
2. Buy the domain only after that confirmation, then follow sections 3–5.
3. Submit the **owned domain** URL for Google's website security verification — never `kyedi.page.gd`.
4. Complete the website-policy items in `portal/GOOGLE_AD_GRANTS_READINESS.md`: Charity/Tax ID in the footer, real donation channel, GA4 + Ads conversion tracking, privacy notice updates, real photos, real social URLs, canonical tags, and Organization/NGO structured data.
5. Then apply for the grant.

---

## Sources

- Google for Nonprofits — Website policy (domain ownership): https://support.google.com/nonprofits/answer/1657899
- Google for Nonprofits — Eligibility guidelines (country list, "Not every product may be available in every country"): https://support.google.com/nonprofits/answer/3215869
- InfinityFree forum — custom domain / nameservers: https://forum.infinityfree.com/t/how-to-use-a-custom-domain/51483
- InfinityFree custom-domain + SSL walkthroughs (third-party, procedures vary by panel version)
