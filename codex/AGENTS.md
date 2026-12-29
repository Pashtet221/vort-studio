# Codex WordPress Bridge — VORT

Before WordPress API tasks, run `bash codex/scripts/wp health`, `bash codex/scripts/wp site`, and `bash codex/scripts/wp schema`. Confirm that the target host is the intended VORT site and the API is compatible with Bridge 0.8.x.

Use Git for theme code; use Bridge for WordPress pages, posts, ACF, SEO, taxonomies and media **only if** these objects exist in the discovered schema. VORT does not necessarily register the WPDevStudio custom post types `service`, `case`, or `wp-plugins`.

Use a dedicated WordPress Application Password in environment variables or untracked `codex/config/.env`, never the source site's credentials. Do not put credentials in the repository. Never assume that VORT's custom theme settings under Appearance → Бюро сайтов are available through Bridge. Read before writes, re-read after writes; don't delete or publish without authorization.

For screenshots, only invoke capture when the server plugin supports this endpoint; the target WordPress site must have compatible screenshot support.
