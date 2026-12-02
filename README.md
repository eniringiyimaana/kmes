# KYEDI public website (site root)

This folder **is** the public document root. Visitors land here first; the
authenticated KMES application lives one level down in `portal/` and is only
reachable after login. See `portal/HOSTING_CHECKLIST.md` for the full
InfinityFree deployment guide.

## Layout

```
/                 public website (this folder)
/portal/          KMES staff system - login required
/portal/config.php  shared configuration for BOTH halves
```

Both halves use the same PHP 8.1+ / MySQL or MariaDB database. The public
pages only query `public_*` tables plus a few harmless aggregate counts;
member, finance, loan, savings and staff records are never read by a public
page.

## Local setup

- Public site: `http://127.0.0.1:8080/kmes/`
- Staff login: `http://127.0.0.1:8080/kmes/portal/login.php`

The local database is `kyedi_db`; `portal/db/kyedi_db.sql` is the full dump
and already contains all `public_*` tables. On an older install, import
`portal/db/public_registry.sql` then `portal/db/public_registry_seed.sql` for
the Program Dashboard accountability registry (6 certified records), managed
under **Administration → Public Website → Registry**.

After signing in, use **Administration → Public Website** to update the
official identity and contact details, approve stories, and manage the
registry. Contact form submissions and newsletter sign-ups are stored in
`public_contact_messages` and `public_newsletter_subscriptions` and appear
only inside the protected admin area.

## Configuration

`portal/config.php` is the single source of truth for DB credentials and
URLs. Copy `portal/.env.example` to `portal/.env` (real env vars win over the
file). Relevant settings:

| Variable | Meaning |
| --- | --- |
| `DB_HOST` / `DB_USER` / `DB_PASS` / `DB_NAME` | MySQL credentials |
| `APP_BASE_URL` | optional **public site root** origin, e.g. `https://kyedi.org` (no `/portal/`) |
| `KYEDI_PUBLIC_URL` | optional canonical origin for `sitemap.php` / `og:url` |

Leave the URL variables empty to auto-detect the domain and subfolder.

## Security notes

- Apache / InfinityFree must be allowed to apply `.htaccess`. The root file
  blocks dotfiles, SQL dumps, logs and Markdown; `includes/`, `media/`,
  `portal/includes/`, `portal/db/`, `portal/uploads/` and `portal/logs/` have
  their own deny/execute rules. Upload the hidden files too — FTP clients
  often skip them.
- The local dev server (`php -S`) ignores `.htaccess`. Do not treat local
  HTTP responses to `/portal/db/*.sql` as evidence of production behaviour.
- Public forms use a separate `KYEDI_PUBLIC` session, CSRF tokens, a honeypot
  field and a short submission delay. The session is started in
  `includes/bootstrap.php` before any HTML is emitted.
- Public story media is stored under `media/YYYY/MM`; executable extensions
  are denied by `media/.htaccess`. `admin/website.php` currently allows
  50 MB per file — check the host's `upload_max_filesize`.
- Review contact details, privacy wording, gallery photos and partner logos
  before launch. Reference images in `gallery.php` are labelled until
  consent-cleared field photos are uploaded.

## Pages

`index.php` (home), `work.php`, `impact.php`, `program-dashboard.php`,
`research.php`, `donate.php`, `approach.php`, `stories.php`, `blog.php`,
`story.php`, `gallery.php`, `team.php`, `board.php`, `partners.php`,
`reports.php`, `membership.php`, `marketplace.php`, `about.php`,
`contact.php`, `subscribe.php`, `privacy.php`, `safeguarding.php`,
`sitemap.php`.

Public service modules: `search.php` (DB-backed public search), `faq.php`,
`opportunities.php`, `events.php`, `testimonials.php`, `accessibility.php`,
`cookie-policy.php`, `404.php`, `feed.php` (RSS) and `robots.php` (dynamic
robots.txt with the correct absolute Sitemap URL).

All public pages load `assets/css/public-extras.css` from the shared header.
That file holds the semantic colour aliases and the shared component styles so
older pages and newer modules use the same palette, cards, forms and spacing.
The header also emits a canonical URL, RSS link, Organization JSON-LD and a
friendly essential-cookie notice. No outbound email is sent: forms store
submissions in `public_*` tables for review inside the protected admin area.
