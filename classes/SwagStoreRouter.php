<?php

namespace Grav\Plugin\SwagStore;

use Grav\Common\Grav;

class SwagStoreRouter
{
    private Grav $grav;
    /** @var array<string, mixed> */
    private array $config;

    /** @param array<string, mixed> $config */
    public function __construct(Grav $grav, array $config)
    {
        $this->grav = $grav;
        $this->config = $config;
    }

    public function handle(): void
    {
        $path = trim((string) $this->grav['uri']->path(), '/');
        $apiPrefix = trim((string) ($this->config['api_prefix'] ?? 'api/swag-store'), '/');
        $uiPrefix = trim((string) ($this->config['route_prefix'] ?? 'swag'), '/');

        if ($path === $apiPrefix || str_starts_with($path, $apiPrefix . '/')) {
            if (class_exists(\Grav\Plugin\Api\ApiRouteCollector::class)) {
                return;
            }
            require_once __DIR__ . '/SwagStoreApi.php';
            (new SwagStoreApi($this->grav, $this->config))->handle($path, $apiPrefix);
            exit;
        }

        if ($uiPrefix === '') {
            return;
        }

        if ($path === $uiPrefix . '/assets/swag.js' || $path === $uiPrefix . '/assets/swag.css') {
            $this->serveAsset(basename($path));
            exit;
        }

        $embedPath = $this->embedPath($uiPrefix);
        if ($path === $embedPath || str_starts_with($path, $embedPath . '/')) {
            $this->serveStorefront(true);
            exit;
        }

        if ($path === $uiPrefix && isset($_GET['embed'])) {
            $base = rtrim((string) $this->grav['base_url'], '/');
            header('Location: ' . $base . '/' . $embedPath . '?embed=1', true, 302);
            exit;
        }

        if ($path === $uiPrefix) {
            if ($this->gravPageOwnsRoute($uiPrefix)) {
                return;
            }
            $this->serveNoMudPage();
            exit;
        }
    }

    private function gravPageOwnsRoute(string $segment): bool
    {
        $pages = $this->grav['pages'];
        if (!is_object($pages) || !method_exists($pages, 'find')) {
            return false;
        }
        $page = $pages->find('/' . trim($segment, '/'));

        return $page !== null && method_exists($page, 'exists') && $page->exists();
    }

    private function embedPath(string $uiPrefix): string
    {
        $uiPrefix = trim($uiPrefix, '/');

        return $uiPrefix !== '' ? $uiPrefix . '/embed' : 'embed';
    }

    private function serveAsset(string $file): void
    {
        $allowed = ['swag.js' => 'application/javascript; charset=UTF-8', 'swag.css' => 'text/css; charset=UTF-8'];
        if (!isset($allowed[$file])) {
            http_response_code(404);
            return;
        }

        $full = __DIR__ . '/../storefront/assets/' . $file;
        if (!is_file($full)) {
            http_response_code(404);
            return;
        }

        header('Content-Type: ' . $allowed[$file]);
        header('Cache-Control: public, max-age=86400');
        readfile($full);
    }

    /** Standalone HTML — no .mud page on this route (Eventz-style NO-MUD fallback). */
    private function serveNoMudPage(): void
    {
        $file = __DIR__ . '/../public/swag.html';
        if (!is_file($file)) {
            $this->serveStorefront(false);
            return;
        }

        header('Content-Type: text/html; charset=UTF-8');
        header('Cache-Control: public, max-age=120');

        $html = (string) file_get_contents($file);
        echo $this->finalizeHtml($html, 'swag.html', false);
    }

    private function serveStorefront(bool $embed): void
    {
        $theme = $this->resolveStorefrontTheme();
        $shell = $theme === 'goggrav' ? 'goggrav.html' : 'index.html';
        $index = __DIR__ . '/../storefront/' . $shell;
        if (!is_file($index)) {
            http_response_code(503);
            header('Content-Type: text/plain; charset=UTF-8');
            echo "Swag Store shell missing.\n";
            return;
        }

        header('Content-Type: text/html; charset=UTF-8');
        header('X-Frame-Options: SAMEORIGIN');

        $html = (string) file_get_contents($index);
        echo $this->finalizeHtml($html, $shell, $embed);
    }

    private function finalizeHtml(string $html, string $sourceFile, bool $embed): string
    {
        if ($embed) {
            if (str_contains($html, '<body class="gg-body">')) {
                $html = str_replace('<body class="gg-body">', '<body class="gg-body swag-embed">', $html);
            } else {
                $html = str_replace('<body>', '<body class="swag-embed">', $html);
            }
        }

        $theme = $this->resolveStorefrontTheme();
        if ($theme === 'goggrav') {
            $goggravSite = dirname(__DIR__, 2) . '/grav-mud-goggrav/classes/GoggravSite.php';
            if (is_file($goggravSite)) {
                require_once $goggravSite;
                $ggCfg = (array) $this->grav['config']->get('plugins.grav-mud-goggrav', []);
                $html = \Grav\Plugin\GravMudGoggrav\GoggravSite::enrichHtml($html, $ggCfg, $this->grav, $sourceFile);
            }
        }

        $uiPrefix = trim((string) ($this->config['route_prefix'] ?? 'swag'), '/');
        require_once __DIR__ . '/SwagStoreSite.php';
        $apiBase = SwagStoreSite::apiPath($this->config);
        $assetBase = ($uiPrefix !== '' ? '/' . $uiPrefix : '') . '/assets';
        $assetBaseSlash = rtrim($assetBase, '/') . '/';

        $html = str_replace('/swag/assets/', $assetBaseSlash, $html);
        $html = str_replace('href="/user/plugins/swag-store/storefront/assets/swag.css"', 'href="' . $assetBaseSlash . 'swag.css"', $html);
        $html = str_replace('href="assets/swag.css"', 'href="' . $assetBaseSlash . 'swag.css"', $html);
        $html = str_replace('src="assets/swag.js"', 'src="' . $assetBaseSlash . 'swag.js"', $html);

        require_once __DIR__ . '/SwagStoreCatalog.php';
        $cat = (new SwagStoreCatalog($this->grav, $this->config))->getCatalog(false, false);
        $storeName = trim((string) ($cat['storeName'] ?? ''));
        if ($storeName !== '' && str_contains($html, '<h1>Swag Store</h1>')) {
            $html = str_replace('<h1>Swag Store</h1>', '<h1>' . htmlspecialchars($storeName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</h1>', $html);
        }

        $inject = '<script>window.GRAVMUD_SWAG_API_BASE=' . json_encode($apiBase, JSON_UNESCAPED_SLASHES)
            . ';window.GRAVMUD_SWAG_THEME=' . json_encode($theme, JSON_UNESCAPED_SLASHES)
            . ';window.GRAVMUD_SWAG_ASSET_BASE=' . json_encode($assetBase, JSON_UNESCAPED_SLASHES) . ';</script>';
        if (str_contains($html, 'window.GRAVMUD_SWAG_API_BASE=')) {
            $html = preg_replace(
                '/<script>window\.GRAVMUD_SWAG_API_BASE=.*?<\/script>/',
                $inject,
                $html,
                1
            ) ?? $html;
        } elseif (str_contains($html, '</head>')) {
            $html = str_replace('</head>', $inject . "\n</head>", $html);
        } else {
            $html = $inject . $html;
        }

        return $html;
    }

    private function resolveStorefrontTheme(): string
    {
        $theme = trim((string) ($this->config['storefront_theme'] ?? 'auto'));
        if ($theme !== '' && $theme !== 'auto') {
            return $theme;
        }

        if ((bool) $this->grav['config']->get('plugins.grav-mud-goggrav.enabled', false)) {
            return 'goggrav';
        }

        return 'default';
    }
}
