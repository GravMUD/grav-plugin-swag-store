<?php

namespace Grav\Plugin;

use Grav\Common\Plugin;
use Grav\Plugin\SwagStore\SwagStoreAdminBridgeController;
use Grav\Plugin\SwagStore\SwagStoreApiBridgeController;
use Grav\Plugin\SwagStore\SwagStoreMudFences;
use Grav\Plugin\SwagStore\SwagStoreRouter;
use Grav\Plugin\SwagStore\SwagStoreSite;
use RocketTheme\Toolbox\Event\Event;

class SwagStorePlugin extends Plugin
{
    public const ADMIN_PAGE_SLUG = 'swag-store';

    public static function getSubscribedEvents(): array
    {
        $events = [
            'onPluginsInitializedEarly' => [
                ['interceptPublicApi', 100001],
                ['onPluginsInitializedEarly', 100000],
            ],
            'onPagesInitialized' => ['onPagesInitialized', 0],
            'onPageNotFound' => ['onPagesInitialized', 0],
            'onTwigSiteVariables' => ['onTwigSiteVariables', 0],
            'onMudFenceRender' => ['onMudFenceRender', 0],
        ];

        $events['onApiRegisterRoutes'] = ['onApiRegisterRoutes', 0];
        $events['onApiCollectPublicRoutes'] = ['onApiCollectPublicRoutes', 0];
        $events['onApiSidebarItems'] = ['onApiSidebarItems', 0];
        $events['onApiPluginPageInfo'] = ['onApiPluginPageInfo', 0];
        $events['onApiAdminSettingsPanels'] = ['onApiAdminSettingsPanels', 0];

        return $events;
    }

    /** @return array<string, mixed> */
    public static function pluginConfig($grav): array
    {
        if (!is_object($grav) || !isset($grav['config'])) {
            return [];
        }

        return (array) $grav['config']->get('plugins.swag-store', []);
    }

    public function onPluginsInitializedEarly(): void
    {
        if (!$this->isEnabled()) {
            return;
        }

        require_once __DIR__ . '/classes/SwagStoreRouter.php';
        $cfg = self::pluginConfig($this->grav);
        $uiPrefix = trim((string) ($cfg['route_prefix'] ?? 'swag'), '/');
        $path = trim((string) $this->grav['uri']->path(), '/');

        $embedPath = $uiPrefix !== '' ? $uiPrefix . '/embed' : 'embed';
        $isAsset = $uiPrefix !== ''
            && ($path === $uiPrefix . '/assets/swag.js' || $path === $uiPrefix . '/assets/swag.css');
        $isEmbed = $path === $embedPath || str_starts_with($path, $embedPath . '/');
        $legacyEmbed = $uiPrefix !== '' && $path === $uiPrefix && isset($_GET['embed']);
        if ($isAsset || $isEmbed || $legacyEmbed) {
            (new SwagStoreRouter($this->grav, $cfg))->handle();
        }

        if (!self::supportsGravApiBridge()) {
            return;
        }

        require_once __DIR__ . '/classes/SwagStoreApiBridgeController.php';
        require_once __DIR__ . '/classes/SwagStoreAdminBridgeController.php';
        require_once __DIR__ . '/classes/SwagStoreApi.php';
    }

    /** Direct public JSON — bypass Grav API middleware when /api/v1/* bridge fails. */
    public function interceptPublicApi(): void
    {
        if (!$this->isEnabled() || $this->isAdmin()) {
            return;
        }

        $cfg = self::pluginConfig($this->grav);
        $legacy = trim((string) ($cfg['api_prefix'] ?? 'api/swag-store'), '/');
        $prefixes = array_values(array_unique([$legacy, SwagStoreSite::apiRoute($cfg)]));
        $path = trim((string) $this->grav['uri']->path(), '/');

        foreach ($prefixes as $apiPrefix) {
            if ($apiPrefix === '' || ($path !== $apiPrefix && !str_starts_with($path, $apiPrefix . '/'))) {
                continue;
            }

            require_once __DIR__ . '/classes/SwagStoreApi.php';
            (new \Grav\Plugin\SwagStore\SwagStoreApi($this->grav, $cfg))->handle($path, $apiPrefix);
            exit;
        }
    }

    public function onMudFenceRender(Event $event): void
    {
        if (!$this->isEnabled()) {
            return;
        }

        require_once __DIR__ . '/classes/SwagStoreMudFences.php';
        $cfg = self::pluginConfig($this->grav);
        $html = SwagStoreMudFences::render(
            strtolower((string) ($event['type'] ?? '')),
            (array) ($event['node'] ?? []),
            (array) ($event['attrs'] ?? []),
            (string) ($event['body'] ?? ''),
            (array) ($event['data'] ?? []),
            $cfg
        );
        if ($html !== null) {
            $event['html'] = $html;
            $event->stopPropagation();
        }
    }

    public function onPagesInitialized(): void
    {
        if (!$this->isEnabled() || $this->isAdmin()) {
            return;
        }

        require_once __DIR__ . '/classes/SwagStoreRouter.php';
        $cfg = self::pluginConfig($this->grav);
        (new SwagStoreRouter($this->grav, $cfg))->handle();
    }

    public function onApiRegisterRoutes(Event $event): void
    {
        if (!self::supportsGravApiBridge() || !$this->isEnabled()) {
            return;
        }

        require_once __DIR__ . '/classes/SwagStoreApiBridgeController.php';
        require_once __DIR__ . '/classes/SwagStoreAdminBridgeController.php';

        $routes = $event['routes'];
        $controller = [SwagStoreApiBridgeController::class, 'handle'];
        $admin = SwagStoreAdminBridgeController::class;

        foreach (['/swag-cockpit/admin', '/swag-store/admin'] as $adminBase) {
            $routes->addRoute(['GET', 'PATCH', 'PUT', 'OPTIONS'], $adminBase . '/config', [$admin, 'config']);
            $routes->addRoute(['POST', 'OPTIONS'], $adminBase . '/sync', [$admin, 'sync']);
            $routes->addRoute(['GET', 'OPTIONS'], $adminBase . '/catalog', [$admin, 'catalog']);
            $routes->addRoute(['GET', 'OPTIONS'], $adminBase . '/status', [$admin, 'status']);
        }

        $routes->addRoute(['GET', 'POST', 'OPTIONS'], '/swag-store', $controller);
        $routes->addRoute(['GET', 'POST', 'OPTIONS'], '/swag-store/{subpath:.+}', $controller);
    }

    public function onApiSidebarItems(Event $event): void
    {
        if (!self::supportsGravApiBridge() || !$this->isEnabled() || !$this->canUseAdmin2($event['user'] ?? null)) {
            return;
        }

        $items = $event['items'] ?? [];
        $items[] = [
            'id' => self::ADMIN_PAGE_SLUG,
            'plugin' => self::ADMIN_PAGE_SLUG,
            'label' => 'Swag Store',
            'icon' => 'fa-bag-shopping',
            'route' => '/plugin/' . self::ADMIN_PAGE_SLUG,
            'priority' => 85,
        ];
        $event['items'] = $items;
    }

    public function onApiPluginPageInfo(Event $event): void
    {
        if (!self::supportsGravApiBridge()) {
            return;
        }

        $plugin = (string) ($event['plugin'] ?? '');
        if (!$this->isEnabled() || $plugin !== self::ADMIN_PAGE_SLUG) {
            return;
        }

        if (!$this->canUseAdmin2($event['user'] ?? null)) {
            return;
        }

        require_once __DIR__ . '/classes/SwagStoreAdminBridgeController.php';
        $event['definition'] = SwagStoreAdminBridgeController::pageDefinition($this->grav['config']);
    }

    public function onApiAdminSettingsPanels(Event $event): void
    {
        if (!self::supportsGravApiBridge() || !$this->isEnabled() || !$this->canUseAdmin2($event['user'] ?? null, true)) {
            return;
        }

        $panels = $event['panels'] ?? [];
        $panels[] = [
            'id' => 'swag-store',
            'plugin' => 'swag-store',
            'label' => 'Swag Store',
            'description' => 'Printify sync, pop-up checkout, Messenger swag tags',
            'icon' => 'fa-bag-shopping',
            'blueprint' => 'swag-store-settings',
            'data_endpoint' => '/swag-store/admin/config',
            'save_endpoint' => '/swag-store/admin/config',
            'priority' => 14,
        ];
        $event['panels'] = $panels;
    }

    /** @param mixed $user */
    private function canUseAdmin2($user, bool $settings = false): bool
    {
        if (!$user || !is_object($user) || !method_exists($user, 'get')) {
            return false;
        }

        if ($user->get('access.api.super')) {
            return true;
        }

        if ($settings) {
            return (bool) ($user->get('access.api.config.read') || $user->get('access.api.config.write'));
        }

        return (bool) ($user->get('access.api.access') || $user->get('access.api.system.read'));
    }

    public function onApiCollectPublicRoutes(Event $event): void
    {
        if (!self::supportsGravApiBridge() || !$this->isEnabled()) {
            return;
        }

        $apiBase = rtrim((string) ($event['api_base'] ?? '/api/v1'), '/');
        $exact = (array) ($event['exact'] ?? []);
        $root = $apiBase . '/swag-store';
        foreach (['', '/status', '/catalog'] as $suffix) {
            $exact[] = $root . $suffix;
        }
        $event['exact'] = $exact;
    }

    public function onTwigSiteVariables(): void
    {
        $enabled = $this->isEnabled();
        $cfg = self::pluginConfig($this->grav);
        $prefix = trim((string) ($cfg['route_prefix'] ?? 'swag'), '/');
        $base = rtrim((string) $this->grav['base_url'], '/');

        require_once __DIR__ . '/classes/SwagStoreSite.php';

        $vars = [
            'enabled' => $enabled,
            'name' => 'Swag Store',
            'route' => $prefix,
            'url' => $enabled && $prefix !== '' ? ($base . '/' . $prefix) : '',
            'api' => $enabled ? ($base . SwagStoreSite::apiPath($cfg)) : '',
        ];
        $this->grav['twig']->twig_vars['swag_store'] = $vars;
        $this->grav['twig']->twig_vars['grav_mud_swag_store'] = $vars;
    }

    private function isEnabled(): bool
    {
        $cfg = self::pluginConfig($this->grav);

        return (bool) ($cfg['enabled'] ?? false);
    }

    private static function supportsGravApiBridge(): bool
    {
        return class_exists(\Grav\Plugin\Api\ApiRouteCollector::class);
    }
}
