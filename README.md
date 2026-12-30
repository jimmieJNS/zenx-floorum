# zenX Floorum

Installer finder, job classifieds, and flooring forum for Zen Cart, rendered
inside your store template (your header, logo, and footer). Accounts are
ordinary store customer accounts — no second login.

- **Find an Installer** — approved profiles sorted closest-first from the
  logged-in customer's account ZIP, or a town/ZIP the visitor types.
  Location is never guessed; exact addresses are never shown.
- **Installer profiles** — free basic profile, store approval before public
  (configurable), installers edit their own info anytime from My Floorum,
  featured/verified flags, customer reviews (optional).
- **Job Classifieds** — customers post jobs; installers reply by private
  message (with email notification). Customers close/reopen their jobs.
- **Forum** — boards, topics, replies, sticky/locked, moderation.
- **Messages** — contact-installer and job-reply messages land in
  My Floorum with email notifications.
- **Link placement** — Admin chooses where the Floorum link appears:
  header, utility bar, Resources dropdown, footer, category menu, sidebox,
  any combination, or none. Link label is configurable too.
- **Moderation** — Tools > zenX Floorum: approve/suspend/reject profiles,
  close/remove jobs, approve/remove topics and posts, sticky/lock,
  remove reviews, settings.

## Install
Copy `ZenxFloorum` into `zc_plugins/` (so the plugin lives at
`zc_plugins/ZenxFloorum/v1.0.5/`), then Admin > Modules > Plugin Manager >
Install. Page: `index.php?main_page=floorum`. Admin: Tools > zenX Floorum.
Boards and starter Shop Talk threads are seeded once on an empty forum.

## Upgrade
Replace the version folder and run Plugin Manager upgrade. Tables, boards,
profiles, jobs, posts, and settings are preserved (schema is created only
if missing). Upgrading from the no-database preview keeps the same URLs.

## Uninstall
Plugin Manager > Uninstall removes the admin menu entry, settings, and the
sidebox layout entry. Floorum tables are **kept** so a reinstall does not
wipe installer profiles or forum history.

### Purge (delete all Floorum data)
```sql
DROP TABLE IF EXISTS zenx_floorum_profiles, zenx_floorum_jobs,
  zenx_floorum_boards, zenx_floorum_threads, zenx_floorum_posts,
  zenx_floorum_messages, zenx_floorum_reviews;
```
(Use your DB_PREFIX if your store has one.) Then delete
`zc_plugins/ZenxFloorum`.

## External services
None. No external calls, no tracking, no phone-home. Distance estimates use
a small built-in ZIP-centroid table; unknown ZIPs fall back to ZIP-prefix
ordering. Email notifications use your store's own mail settings.

## Data retention
Profiles, jobs, threads, posts, messages, and reviews are stored in the
`zenx_floorum_*` tables until removed in moderation or purged above.
Customer exact addresses are never copied into Floorum tables.

## Sitemap
Discovery pages (home, installers, profiles, jobs, forum, boards, threads)
are indexable; form/My Floorum views are noindex. With SitemapXML, copy
`sitemapxml_floorum.php` (in this package) to
`includes/modules/pages/sitemapxml/` and add `sitemapxml_floorum.php` to
the SITEMAPXML_PLUGINS setting; rebuilds then generate
`sitemap/sitemapfloorum.xml` (including approved profiles, open jobs, and
topics) and list it in `sitemap.xml`, which robots.txt should reference.

## License
GPL-2.0.

## v1.0.2 (2026-12-21)

admin layout cleanup — How It Works help, sticky save bar with unsaved-changes warning on settings. Layout only — no settings, data or behavior changes.

## v1.0.3 (2026-12-22)

Fix: Floorum page fatalled (500) when an older version folder was still present — the page header glob-loaded the first version folder's manager class after the current version had already loaded it. Header and stylesheet now load their own version.

## Compatibility and changelog

- **v1.0.4 (2026-12-23):** Zen Cart **2.0.0 through 2.2.3**, PHP 8.0 or later (Zen Cart 2.2.x itself requires PHP 8.2+). Installer compatibility for Zen Cart 2.0.0/2.0.1 (ScriptedInstallHelpers arrived in 2.0.1 and the configuration-group signature changed in 2.1.0). No settings, data or feature changes.


## v1.0.5 (2026-12-30)

- Direct-access guards: opening a plugin PHP file by its web address now shows "Illegal Access" instead of a server error.
- Uninstall now removes the plugin's Configuration section once its settings are deleted (a shared section is kept while another plugin still uses it), so no empty section is left behind.
