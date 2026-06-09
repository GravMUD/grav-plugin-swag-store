<?php

namespace Grav\Plugin\SwagStore;

/**
 * Swag Store MUD fences — embed + catalog grid for .mud pages (NOT core GravMUD spec).
 * Registered via onMudFenceRender from swag-store.
 */
class SwagStoreMudFences
{
    /** @param array<string, mixed> $node */
    public static function render(string $type, array $node, array $attrs, string $body, array $data, array $config): ?string
    {
        return match ($type) {
            'swag-store', 'mud-swag-store', 'swag-grid', 'swag-catalog' => self::renderGrid($attrs, $data, $config),
            'swag-embed', 'swag-store-embed', 'mud-swag-embed' => self::renderEmbed($attrs, $data, $config),
            'swag-head', 'swag-store-head', 'getgrav-swag-head' => self::renderHead($attrs, $data),
            'swag-ribbon', 'swag-store-ribbon', 'getgrav-swag-ribbon' => self::renderRibbon($attrs, $data),
            default => null,
        };
    }

    /** @param array<string, mixed> $attrs @param array<string, mixed> $data @param array<string, mixed> $config */
    private static function renderGrid(array $attrs, array $data, array $config): string
    {
        $route = trim((string) ($attrs['route'] ?? $attrs['prefix'] ?? $data['route'] ?? $config['route_prefix'] ?? 'swag'), '/');
        require_once __DIR__ . '/SwagStoreSite.php';
        $api = SwagStoreSite::apiPath($config);
        $assetBase = $route !== '' ? '/' . $route . '/assets' : '/assets';
        $title = trim((string) ($data['title'] ?? ''));
        $note = trim((string) ($data['note'] ?? $data['share-note'] ?? ''));
        $shareId = trim((string) ($attrs['share-id'] ?? $data['share-id'] ?? 'swag-share-note'));
        $gridId = trim((string) ($attrs['grid-id'] ?? $data['grid-id'] ?? 'swag-grid'));

        $head = $title !== '' ? '<h2 class="gg-swag-title">' . self::inline($title) . '</h2>' : '';
        $noteEl = '<p id="' . self::esc($shareId) . '" class="gg-note" hidden></p>';

        return '<link rel="stylesheet" href="' . self::esc($assetBase) . '/swag.css">'
            . '<section class="gg-swag-store-mount" data-swag-store-grid="1">'
            . $head
            . $noteEl
            . '<div id="' . self::esc($gridId) . '" class="gg-merch-grid">Loading catalog…</div>'
            . ($note !== '' ? '<p class="gg-muted-sm">' . self::inline($note) . '</p>' : '')
            . '</section>'
            . '<script>window.GRAVMUD_SWAG_API_BASE=' . json_encode($api, JSON_UNESCAPED_SLASHES)
            . ';window.GRAVMUD_SWAG_THEME=' . json_encode(self::themeToken($attrs, $data, $config), JSON_UNESCAPED_SLASHES)
            . ';window.GRAVMUD_SWAG_ASSET_BASE=' . json_encode($assetBase, JSON_UNESCAPED_SLASHES) . ';</script>'
            . '<script src="' . self::esc($assetBase) . '/swag.js"></script>';
    }

    /** @param array<string, mixed> $attrs @param array<string, mixed> $data @param array<string, mixed> $config */
    private static function renderEmbed(array $attrs, array $data, array $config): string
    {
        $route = trim((string) ($attrs['route'] ?? $attrs['prefix'] ?? $data['route'] ?? $config['route_prefix'] ?? 'swag'), '/');
        $route = preg_replace('#/embed$#', '', $route);
        $title = (string) ($data['title'] ?? $attrs['title'] ?? 'Merch shop');
        $caption = (string) ($data['caption'] ?? $attrs['caption'] ?? 'Powered by **Swag Store** + Printify.');
        $height = (int) ($attrs['height'] ?? $data['height'] ?? 720);
        if ($height < 320) {
            $height = 320;
        }
        $shopUrl = $route !== '' ? '/' . $route : '/';
        $embedSrc = $shopUrl . '/embed?embed=1';

        return '<section class="mud-swag-wrap">'
            . '<header class="mud-swag-head">'
            . '<h2 class="mud-swag-title">' . self::esc($title) . '</h2>'
            . ($caption !== '' ? '<p class="mud-swag-caption">' . self::inline($caption) . '</p>' : '')
            . '<p class="mud-swag-open"><a href="' . self::esc($shopUrl) . '" target="_blank" rel="noopener">Open full shop page →</a></p>'
            . '</header>'
            . '<iframe class="mud-swag-embed" src="' . self::esc($embedSrc) . '" title="' . self::esc($title) . '" loading="lazy" style="min-height:' . $height . 'px"></iframe>'
            . '</section>';
    }

    /** @param array<string, mixed> $attrs @param array<string, mixed> $data */
    private static function renderHead(array $attrs, array $data): string
    {
        $kicker = (string) ($data['kicker'] ?? $data['eyebrow'] ?? 'Merch · Printify');
        $title = (string) ($data['title'] ?? 'GetGRAV! Swag');
        $lead = (string) ($data['lead'] ?? 'Wear the groundswell. Fund the castle.');
        $leadId = trim((string) ($attrs['lead-id'] ?? $data['lead-id'] ?? 'gg-merch-tagline'));

        return '<header class="gg-swag-head">'
            . ($kicker ? '<p class="gg-kicker">' . self::esc($kicker) . '</p>' : '')
            . ($title ? '<h1 class="gg-swag-title">' . self::inline($title) . '</h1>' : '')
            . ($lead ? '<p class="gg-swag-lead" id="' . self::esc($leadId) . '">' . self::inline($lead) . '</p>' : '')
            . '</header>';
    }

    /** @param array<string, mixed> $attrs @param array<string, mixed> $data */
    private static function renderRibbon(array $attrs, array $data): string
    {
        $body = trim((string) ($data['body'] ?? $data['text'] ?? '**20% net to Grav** — merch that funds the castle, not a rival product lane'));
        $variant = trim((string) ($attrs['variant'] ?? $data['variant'] ?? ''));
        $class = 'gg-banner' . ($variant !== '' ? ' gg-banner--' . self::slug($variant) : '');

        return '<div class="' . self::esc($class) . '">' . self::inline($body) . '</div>';
    }

    /** @param array<string, mixed> $attrs @param array<string, mixed> $data @param array<string, mixed> $config */
    private static function themeToken(array $attrs, array $data, array $config): string
    {
        $theme = trim((string) ($attrs['theme'] ?? $data['theme'] ?? $config['storefront_theme'] ?? 'auto'));
        if ($theme !== '' && $theme !== 'auto') {
            return $theme;
        }

        return 'goggrav';
    }

    private static function slug(string $value): string
    {
        return preg_replace('/[^a-z0-9-]/', '', strtolower($value)) ?? '';
    }

    private static function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    private static function inline(string $value): string
    {
        $value = preg_replace_callback(
            '/\*\*(.+?)\*\*/s',
            static fn (array $m): string => '<strong>' . self::esc($m[1]) . '</strong>',
            $value
        ) ?? $value;
        $value = preg_replace_callback(
            '/\[(.+?)\]\((.+?)\)/',
            static function (array $m): string {
                $url = trim($m[2]);
                if (!preg_match('#^https?://#i', $url)) {
                    return self::esc($m[0]);
                }

                return '<a href="' . self::esc($url) . '">' . self::esc($m[1]) . '</a>';
            },
            $value
        ) ?? $value;
        $value = preg_replace_callback(
            '/`([^`]+)`/',
            static fn (array $m): string => '<code>' . self::esc($m[1]) . '</code>',
            $value
        ) ?? $value;

        return $value;
    }
}
