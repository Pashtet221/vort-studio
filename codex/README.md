# VORT Studio — Codex ↔ WordPress Bridge

This theme keeps all PHP, HTML, CSS and JavaScript in GitHub. WordPress content is managed separately through the **Codex WordPress Bridge 0.8.x** plugin installed on the VORT website. This folder contains a client only: it **does not install the server plugin**.

## Setup

1. Install and activate a compatible **Codex WordPress Bridge 0.8.x** plugin on the WordPress site. Confirm it exposes `/wp-json/codex-bridge/v1/health`.
2. Create a dedicated least-privilege WordPress account and an Application Password for it. Grant capabilities only as required for the planned operations.
3. Set these Codex environment variables (or use an untracked `codex/config/.env`):

```dotenv
WORDPRESS_URL=https://kvantstudio.ru
WORDPRESS_USERNAME=codex-agent
WORDPRESS_APP_PASSWORD=<WordPress Application Password>
```

The URL above is the proposed VORT website address; **replace it if the actual WordPress installation uses another host**. Never reuse the credentials or URL of WPDevStudio. The committed `.env.example` is documentation only, not a credential store.

## Verify connection before changes

```bash
bash codex/scripts/wp health
bash codex/scripts/wp site
bash codex/scripts/wp schema
```

If the plugin is missing or version-incompatible, do not attempt writes. Validate that `site` returns the intended VORT site, not WPDevStudio.

## Read WordPress data

```bash
bash codex/scripts/wp pages
bash codex/scripts/wp posts
bash codex/scripts/wp list page
bash codex/scripts/wp find "контакты"
bash codex/scripts/wp get 123
bash codex/scripts/wp acf 123
bash codex/scripts/wp seo 123
bash codex/scripts/wp taxonomies
bash codex/scripts/wp menus
bash codex/scripts/wp audit
```

## Write WordPress data

```bash
bash codex/scripts/wp create codex/examples/create-page.json
bash codex/scripts/wp update 123 payload.json
bash codex/scripts/wp update-acf 123 payload.json
bash codex/scripts/wp update-seo 123 payload.json
bash codex/scripts/wp assign-terms 123 payload.json
bash codex/scripts/wp media-upload image.webp --alt="Пример"
```

Start new material as a draft unless publishing is explicitly requested. Read the object before writing; read it again afterwards. The client deliberately has no post deletion command.

## Screenshots

```bash
bash codex/scripts/wp capture https://example.com demo-home --alt="Главная"
bash codex/scripts/wp case-capture codex/screenshots/example.manifest.json
```

Screenshot endpoints require supported screenshot capabilities in the Bridge installation. The screenshot manifest is an example: replace its URL and post_id, and check that the post type exists in the destination schema.

## What is and is not included

- Ported API client commands, screenshot helpers, example payloads and Codex instructions from `Pashtet221/wp_devstudio`.
- The VORT theme stays intact. The website's custom theme settings at **Appearance → Бюро сайтов** use WordPress options and are **not guaranteed** to be exposed by Bridge. Use the existing admin screen unless the target Bridge schema explicitly supports those options.
- The client is only a way to manage WordPress entities; it does not remotely edit the site's PHP/CSS/JS or deploy GitHub commits.
- A dedicated server-side plugin needs to be installed and verified on VORT separately; copying this folder alone will not enable an API server.
