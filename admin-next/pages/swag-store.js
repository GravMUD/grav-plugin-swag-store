/**
 * GravMUD Swag Store — Admin2 Printify cockpit
 */
(function () {
  const TAG = window.__GRAV_PAGE_TAG || 'grav-swag-store--page';
  const INPUT = 'flex h-9 w-full rounded-md border border-input bg-muted/50 px-3 py-1 text-sm';
  const BTN = 'inline-flex items-center rounded-md border border-border bg-muted/40 px-3 py-1.5 text-xs font-semibold hover:bg-accent';
  const BTN_PRI = 'inline-flex items-center rounded-md bg-primary px-3 py-1.5 text-xs font-semibold text-primary-foreground hover:opacity-90';

  function apiCfg() {
    return {
      serverUrl: window.__GRAV_API_SERVER_URL || window.__GRAV_CONFIG__?.serverUrl || '',
      apiPrefix: window.__GRAV_API_PREFIX || window.__GRAV_CONFIG__?.apiPrefix || '/api/v1',
      token: window.__GRAV_API_TOKEN || null,
    };
  }

  function apiUrl(path) {
    const c = apiCfg();
    return `${c.serverUrl}${c.apiPrefix}${path.startsWith('/') ? path : `/${path}`}`;
  }

  async function api(path, options) {
    const c = apiCfg();
    const headers = { Accept: 'application/json', ...(options?.headers || {}) };
    if (!(options?.body instanceof FormData)) headers['Content-Type'] = 'application/json';
    if (c.token) headers['X-API-Token'] = c.token;
    const res = await fetch(apiUrl(path), { ...options, headers, credentials: 'include' });
    const json = await res.json();
    const data = json.data !== undefined ? json.data : json;
    if (!res.ok) throw new Error(data.detail || data.error || data.message || `HTTP ${res.status}`);
    return data;
  }

  function esc(s) {
    return String(s ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  class SwagStoreAdminPage extends HTMLElement {
    connectedCallback() {
      if (this._booted) return;
      this._booted = true;
      this._cfg = {};
      this.className = 'block h-full min-h-[28rem] text-foreground';
      this.innerHTML = `
        <div class="flex h-full min-h-[28rem] flex-col gap-4 p-6">
          <header class="flex flex-wrap items-start justify-between gap-3 border-b border-border pb-4">
            <div>
              <h2 class="text-lg font-bold">Swag Store</h2>
              <p class="mt-1 max-w-xl text-sm text-muted-foreground">Printify sync · pop-up checkout · Messenger :tag: links · MIT Lite.</p>
            </div>
            <div class="flex flex-wrap gap-2">
              <button type="button" data-sync class="${BTN_PRI}">Sync Printify</button>
              <button type="button" data-save class="${BTN}">Save settings</button>
            </div>
          </header>
          <div data-status-bar class="rounded-lg border border-border bg-muted/20 px-4 py-3 text-sm"></div>
          <div class="grid gap-4 lg:grid-cols-2">
            <section class="space-y-3 rounded-lg border border-border bg-muted/10 p-4">
              <h3 class="text-xs font-bold uppercase tracking-wide text-muted-foreground">Printify</h3>
              <label class="block text-sm"><span class="mb-1 block text-muted-foreground">API token</span>
                <input data-k="printify_api_token" type="password" class="${INPUT}" placeholder="Paste token or leave masked"></label>
              <label class="block text-sm"><span class="mb-1 block text-muted-foreground">Shop ID</span>
                <input data-k="printify_shop_id" type="text" class="${INPUT}"></label>
              <label class="block text-sm"><span class="mb-1 block text-muted-foreground">Pop-up store URL</span>
                <input data-k="printify_store_base_url" type="url" class="${INPUT}" placeholder="https://yourshop.printify.me"></label>
            </section>
            <section class="rounded-lg border border-border bg-muted/10 p-4">
              <h3 class="mb-2 text-xs font-bold uppercase tracking-wide text-muted-foreground">Catalog</h3>
              <ul data-products class="max-h-80 space-y-2 overflow-y-auto text-sm"></ul>
            </section>
          </div>
          <p data-status class="min-h-[1rem] text-xs text-muted-foreground"></p>
        </div>`;

      this.querySelector('[data-sync]').addEventListener('click', () => this.sync().catch((e) => this.status(e.message)));
      this.querySelector('[data-save]').addEventListener('click', () => this.save().catch((e) => this.status(e.message)));
      this.load().catch((e) => this.status(e.message));
    }

    status(msg) {
      const el = this.querySelector('[data-status]');
      if (el) el.textContent = msg || '';
    }

    field(key) {
      return this.querySelector(`[data-k="${key}"]`);
    }

    renderStatusBar(payload, catalog) {
      const el = this.querySelector('[data-status-bar]');
      if (!el) return;
      const products = (catalog && catalog.products) || [];
      el.innerHTML = `
        <span><strong>${esc(products.length)}</strong> products cached</span>
        <span> · Printify ${payload.printifyConfigured ? '<span class="text-emerald-400">configured</span>' : '<span class="text-rose-400">not configured</span>'}</span>
        <span> · Checkout: ${esc(payload.checkoutMode || 'printify_url')}</span>`;
    }

    renderProducts(catalog) {
      const el = this.querySelector('[data-products]');
      if (!el) return;
      const products = (catalog && catalog.products) || [];
      if (!products.length) {
        el.innerHTML = '<li class="text-muted-foreground">No products — sync Printify or add catalog.json.</li>';
        return;
      }
      el.innerHTML = products.slice(0, 40).map((p) => `
        <li class="rounded-md border border-border bg-background/40 px-3 py-2">
          <div class="font-semibold">${esc(p.title || p.id || 'Product')}</div>
          <div class="mt-1 text-xs text-muted-foreground">ID ${esc(String(p.id || ''))}${p.priceLabel ? ' · ' + esc(p.priceLabel) : ''}</div>
        </li>`).join('');
    }

    fillForm() {
      const c = this._cfg.config || this._cfg || {};
      ['printify_shop_id', 'printify_store_base_url'].forEach((k) => {
        const el = this.field(k);
        if (el) el.value = c[k] != null ? String(c[k]) : '';
      });
      const tok = this.field('printify_api_token');
      if (tok) tok.value = this._cfg.printify_token_masked || '';
    }

    collectPatch() {
      const patch = {};
      ['printify_api_token', 'printify_shop_id', 'printify_store_base_url'].forEach((k) => {
        const el = this.field(k);
        if (!el) return;
        patch[k] = el.value;
      });
      return patch;
    }

    async load() {
      this.status('Loading…');
      const payload = await api('/swag-cockpit/admin/config');
      this._cfg = payload;
      this.fillForm();
      const status = await api('/swag-cockpit/admin/status');
      let catalog = { products: [] };
      try {
        catalog = await api('/swag-cockpit/admin/catalog');
      } catch (_e) {}
      this.renderStatusBar(status, catalog);
      this.renderProducts(catalog);
      this.status('');
    }

    async save() {
      await api('/swag-cockpit/admin/config', { method: 'PATCH', body: JSON.stringify(this.collectPatch()) });
      await this.load();
      this.status('Settings saved.');
    }

    async sync() {
      this.status('Syncing Printify…');
      const result = await api('/swag-cockpit/admin/sync', { method: 'POST', body: '{}' });
      await this.load();
      const count = (result.products || []).length;
      this.status(`Synced ${count} product(s).`);
    }
  }

  if (!customElements.get(TAG)) customElements.define(TAG, SwagStoreAdminPage);
})();
