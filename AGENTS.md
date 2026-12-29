# VORT Studio Codex workflow

This repository is the VORT WordPress theme plus the `codex/` client for **Codex WordPress Bridge 0.8.x**.

- Change WordPress theme files (PHP/CSS/JS/templates) in this repository via Git and review changes before deployment.
- Manage WordPress content via `bash codex/scripts/wp` **only after** `health`, `site` and `schema` succeed against the correct VORT host.
- Never use `wpdevstudio.ru` credentials, site identifiers, post IDs, custom post types or ACF schemas on VORT.
- Read before write and verify by re-reading after write. Do not delete content or publish drafts without an explicit request.
- VORT's text/image/theme settings are stored by the theme and may not be exposed by the Bridge API; use **Appearance → Бюро сайтов** for settings not present in the returned schema.
- Do not commit any secret, application password, API token, `.env` or WordPress uploads. Do not edit core or third-party plugins unless specifically requested.
- The server-side Codex WordPress Bridge plugin must be installed separately on the VORT WordPress site. This repository contains only its client.

See `codex/README.md` for setup, commands and limitations.
