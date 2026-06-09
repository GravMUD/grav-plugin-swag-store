I would like to add my new plugin to the Grav Repository.

**Repository:** https://github.com/GravMUD/grav-plugin-swag-store
**Release:** https://github.com/GravMUD/grav-plugin-swag-store/releases/tag/0.3.0
**Direct install:** https://github.com/GravMUD/grav-plugin-swag-store/releases/download/0.3.0/grav-plugin-swag-store.zip
**Plugin name:** Swag Store
**Plugin slug:** swag-store
**License:** MIT
**Grav target:** Grav 2.0 / Admin2
**Site / docs:** https://swag.gravmud.site
**Discussions:** https://github.com/GravMUD/grav-plugin-swag-store/discussions

---

## Summary

**Swag Store** is a Printify-powered merch storefront for Grav 2.0 — API catalog sync to flat-file JSON, public `/swag` shop UI, Pop-Up Store checkout links, Admin2 cockpit, optional Messenger `:swag-tag:` shortcodes. **Single plugin** (v0.3.0 merged engine + Admin2 page). Admin2 sidebar via runtime API hooks only — **does not write `admin-next.yaml`**.

Not Shopify cosplay. Lite edition links checkout to your `*.printify.me` Pop-Up Store; Stripe on-site is Pro roadmap.

---

## Dependencies

- grav >= 2.0.0
- admin2 >= 1.0.0
- api >= 1.0.0

Optional: grav-mud-messenger (`:swag-tag:` product thumbnails in chat).

External: Printify account + API token + shop ID (documented in README).

---

## Suggested maintainer test plan (~10 min)

```bash
bin/gpm direct-install https://github.com/GravMUD/grav-plugin-swag-store/releases/download/0.3.0/grav-plugin-swag-store.zip
bin/grav cache
```

1. Confirm `user/plugins/swag-store` exists (one folder only).
2. Enable in Admin2 → Plugins.
3. Admin2 → **Swag Store** page loads (settings + sync UI).
4. Public route `/swag` serves storefront HTML (no Grav page required).
5. `GET /api/v1/swag-store/stats` returns JSON when API plugin enabled.

Live reference: https://swag.gravmud.site

*(Full Printify sync test requires maintainer's own API token — optional for index listing.)*

---

## GPM checklist

- [x] MIT LICENSE
- [x] README.md with install + Printify setup (API token, shop ID, Pop-Up Store)
- [x] blueprints.yaml (semver **0.3.0**, slug **swag-store**)
- [x] CHANGELOG.md (Grav format)
- [x] Semver GitHub release with zip asset
- [x] Docs site + CNAME (swag.gravmud.site)
- [x] Good Grav citizen — no `admin-next.yaml` writes

---

## Install (once listed)

```bash
bin/gpm install swag-store
```

Please list **one slug: `swag-store`** only (repo `grav-plugin-swag-store`, not `grav-plugin-grav-mud-swag-store`).

Pairs with [Eventz](https://github.com/getgrav/grav/issues/4116) and [JavaBean for Admin2](https://github.com/getgrav/grav/issues/4100) in the Team DC / Grav Social Stack.

Happy to adjust anything for the index. Thanks Andy!

— Damian Caynes · FutureVision Labs · chief@gravmud.site
