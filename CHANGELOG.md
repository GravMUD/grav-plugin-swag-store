# v0.3.2
## 06/12/2026

1. [](#bugfix)
    * **Grav API `/api/v1/*` 500 on RC5 deploys** — public catalog at `/api/swag-store` via early `interceptPublicApi()`
    * **Twig/catalog URLs** — default to legacy direct path, not `/api/v1/swag-store`

# v0.3.1
## 06/09/2026

1. [](#security)
    * **Printify token redaction** — admin config read never returns `printify_api_token` in cleartext; settings panel uses `/swag-store/admin/config` not generic config API
    * **Sync auth** — removed unauthenticated `POST /api/v1/swag-store/sync`; sync is Admin2-only (`api.config.write`)
    * **Storefront XSS** — `esc()` in `swag.js` now escapes quotes in attribute contexts
    * **Public catalog** — cache miss serves demo catalog only; no outbound Printify call from anonymous `GET /catalog`
    * **MUD fence links** — markdown links require `http(s)://`; pieces escaped
2. [](#improved)
    * GPM manifest: Grav 2.0 + admin2 + api dependencies; `printify_api_token` as password field
    * Catalog cache via `user-data://swag-store/catalog.json`
    * `onApi*` events subscribed unconditionally; guarded inside handlers
    * API status version aligned to package semver

# v0.3.0
## 06/09/2026

1. [](#improved)
    * **Single plugin** — merged `grav-mud-swag-store` engine + Admin2 shell into one `swag-store` package
    * Config key `plugins.swag-store` (reads legacy `plugins.grav-mud-swag-store` if present)
    * GPM repo target `grav-plugin-swag-store` (one zip, one slug)
2. [](#bugfix)
    * Admin settings panel + config file use `swag-store` slug consistently

# v0.2.0
## 05/2026

1. [](#new)
    * Printify sync, `/swag` storefront, Messenger swag tags
    * Admin2 cockpit + settings panel
