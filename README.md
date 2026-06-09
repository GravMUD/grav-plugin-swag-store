# Swag Store

**Site:** [swag.gravmud.site](https://swag.gravmud.site) · **Repo:** [GravMUD/grav-plugin-swag-store](https://github.com/GravMUD/grav-plugin-swag-store)

Printify-powered **merch storefront** for Grav 2.0 — catalog sync, `/swag` shop UI, pop-up checkout links, Messenger `:swag-tag:` shortcodes.

> *Shopify energy without the monthly invoice. Printify prints; Grav hosts the vibe.*

**Edition:** Lite (MIT) · Pro (Stripe on-site) on the roadmap  
**License:** MIT — Lite is free forever.

---

## Requirements

| Package | Version |
|---------|---------|
| [Grav](https://github.com/getgrav/grav) | `>=2.0.0` |
| [Admin2](https://github.com/getgrav/grav-plugin-admin2) | `>=1.0.0` (recommended) |
| [API](https://github.com/getgrav/grav-plugin-api) | `>=1.0.0` (recommended) |

Optional: **grav-mud-messenger** for `:swag-tag:` product thumbnails in chat.

---

## Installation

```bash
bin/gpm direct-install https://github.com/GravMUD/grav-plugin-swag-store/releases/download/0.3.0/grav-plugin-swag-store.zip
bin/grav cache
```

Once listed in GPM:

```bash
bin/gpm install swag-store
bin/grav cache
```

Enable **Swag Store** in Admin2 → Plugins.

### Upgrade from 0.2.x (two-plugin install)

1. Remove `grav-mud-swag-store` + the old thin shell.
2. Install one `swag-store` package (v0.3.0+).
3. Rename `user/config/plugins/grav-mud-swag-store.yaml` → `swag-store.yaml`.

Catalog cache in `user/data/swag-store/` is unchanged.

---

## Printify setup (Pop-Up Store)

Swag Store Lite uses **Printify** for POD fulfillment. Checkout v0 links out to your **Printify Pop-Up Store** (`*.printify.me`) — no Stripe required on day one.

### 1 — Create a Printify account

Sign up at [printify.com](https://printify.com). Connect your print providers and add at least one product to your shop.

### 2 — Publish to Pop-Up Store

In Printify:

1. Open your **shop** and add/publish products.
2. Enable **Pop-Up Store** (Printify’s hosted storefront).
3. Note your public shop URL — e.g. `https://getgrav.printify.me` (your subdomain varies).

Buy links on `/swag` use `printify_store_base_url` + product publish paths after sync.

### 3 — Generate an API token

1. Printify → **My Profile** (avatar menu).
2. **Connections** → **Printify API**.
3. **Generate** a new token.
4. Copy it immediately — you won’t see it again.

Required scopes (default personal token is fine): shops, catalog, products read.

### 4 — Find your Shop ID

Open your shop in the Printify dashboard. The numeric **Shop ID** is in the URL:

```text
https://printify.com/app/store/products/27732683
                                        ^^^^^^^^
                                        shop ID
```

Or use the API: `GET https://api.printify.com/v1/shops.json` with your token.

### 5 — Configure Grav

`user/config/plugins/swag-store.yaml`:

```yaml
enabled: true
edition: lite
route_prefix: swag
api_prefix: api/swag-store
printify_api_token: 'YOUR_PRINTIFY_API_TOKEN'
printify_shop_id: '27732683'
printify_store_base_url: 'https://yourshop.printify.me'
checkout_mode: printify_url
storefront_theme: auto
```

| Key | Purpose |
|-----|---------|
| `route_prefix` | Public storefront at `/swag` (change to `shop` if you prefer) |
| `printify_api_token` | Bearer token from step 3 |
| `printify_shop_id` | Numeric shop ID from step 4 |
| `printify_store_base_url` | Pop-Up Store base URL (no trailing slash) |
| `checkout_mode` | `printify_url` = link out to Printify (Lite v0) |

**Security:** keep `swag-store.yaml` out of public git repos. Back up before deploys.

### 6 — Sync the catalog

**Admin2 → Swag Store** → **Sync Printify** (recommended).

Or via API (Grav 2 + API plugin, authenticated):

```bash
curl -X POST "https://yoursite.com/api/v1/swag-cockpit/admin/sync" \
  -H "X-API-Token: YOUR_ADMIN_TOKEN" \
  -H "Content-Type: application/json" \
  -d "{}"
```

Sync writes `user/data/swag-store/catalog.json` — flat-file cache for fast `/swag` loads.

### 7 — Verify

1. Visit `https://yoursite.com/swag` — product grid loads.
2. `GET /api/swag-store/catalog` or `/api/v1/swag-store/catalog` returns JSON.
3. **Buy** opens your Printify Pop-Up Store product URL.

Re-sync after you add or change products in Printify.

---

## Admin2 cockpit

**Admin2 → Swag Store** — token (masked), shop ID, pop-up URL, sync button, live catalog preview.

**Settings → Plugins → Swag Store** — edition, routes, checkout mode.

Runtime registration only — **no writes to `admin-next.yaml`**.

---

## Storefront & embeds

| Path | Purpose |
|------|---------|
| `/swag` | Full storefront (default `route_prefix`) |
| `/swag/embed` | Embed-friendly shell |
| `/swag/assets/swag.js` · `swag.css` | Assets |

**`.mud` fence** (optional):

```mud
:::swag
:::
```

**Messenger:** `:product-slug:` shortcodes resolve to catalog thumbnails when messenger + swag-store are enabled.

---

## API (public)

Prefix: `/api/swag-store` (configurable). Grav 2 bridge: `/api/v1/swag-store/...`

| Route | Method | Purpose |
|-------|--------|---------|
| `/catalog` | GET | Cached catalog JSON |
| `/status` | GET | Plugin + Printify configured flag |

Admin sync/config: `/api/v1/swag-cockpit/admin/...` (requires API token).

---

## Integrations

**GetGRAV! / goggrav** — campaign merch hub can pull catalog from Swag Store when enabled.

**grav-mud-messenger** — swag tags in messages link to `/swag` products.

---

## Troubleshooting

| Symptom | Fix |
|---------|-----|
| Empty `/swag` | Run **Sync Printify**; confirm token + shop ID |
| HTTP 401 on sync | Regenerate API token; paste fresh in Admin2 |
| Buy links 404 | Check `printify_store_base_url`; re-sync after publishing products |
| goggrav steals `/swag` | Only one plugin should own a path — change `route_prefix` on one side |

---

## Support

- [Docs / landing](https://swag.gravmud.site)
- [Discussions](https://github.com/GravMUD/grav-plugin-swag-store/discussions)
- [Releases](https://github.com/GravMUD/grav-plugin-swag-store/releases)

FutureVision Labs · Team DC · groundswell not fork `<3`
