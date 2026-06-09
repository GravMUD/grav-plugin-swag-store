<?php

declare(strict_types=1);

namespace Grav\Plugin\SwagStore;

use Grav\Common\Config\Config;
use Grav\Plugin\Api\Controllers\AbstractApiController;
use Grav\Plugin\Api\Response\ApiResponse;
use Grav\Plugin\Api\Response\ErrorResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use RocketTheme\Toolbox\File\YamlFile;

class SwagStoreAdminBridgeController extends AbstractApiController
{
    public const ADMIN_PAGE_SLUG = 'swag-store';

    private const ALLOWED = [
        'enabled', 'edition', 'route_prefix', 'api_prefix', 'storefront_theme',
        'printify_api_token', 'printify_shop_id', 'printify_store_base_url',
        'checkout_mode',
    ];

    public function config(ServerRequestInterface $request): ResponseInterface
    {
        if ($request->getMethod() === 'OPTIONS') {
            return ApiResponse::create(null, 204);
        }
        if ($request->getMethod() === 'GET') {
            $this->requirePermission($request, 'api.config.read');

            return ApiResponse::create($this->readPayload());
        }
        if (in_array($request->getMethod(), ['PATCH', 'PUT'], true)) {
            $this->requirePermission($request, 'api.config.write');
            $body = $this->getRequestBody($request);
            if (!is_array($body)) {
                return ErrorResponse::create(422, 'Unprocessable Entity', 'Expected JSON object.');
            }
            $this->writeConfig($body);

            return ApiResponse::create($this->readPayload());
        }

        return ErrorResponse::create(405, 'Method Not Allowed', 'Use GET or PATCH.');
    }

    public function sync(ServerRequestInterface $request): ResponseInterface
    {
        if ($request->getMethod() === 'OPTIONS') {
            return ApiResponse::create(null, 204);
        }
        $this->requirePermission($request, 'api.config.write');
        require_once __DIR__ . '/SwagStoreCatalog.php';
        $cfg = (array) $this->config->get('plugins.swag-store', []);
        $catalog = new SwagStoreCatalog($this->grav, $cfg);

        return ApiResponse::create($catalog->syncFromPrintify());
    }

    public function catalog(ServerRequestInterface $request): ResponseInterface
    {
        if ($request->getMethod() === 'OPTIONS') {
            return ApiResponse::create(null, 204);
        }
        $this->requirePermission($request, 'api.config.read');
        require_once __DIR__ . '/SwagStoreCatalog.php';
        $cfg = (array) $this->config->get('plugins.swag-store', []);
        $catalog = new SwagStoreCatalog($this->grav, $cfg);

        return ApiResponse::create($catalog->getCatalog(false, false));
    }

    public function status(ServerRequestInterface $request): ResponseInterface
    {
        if ($request->getMethod() === 'OPTIONS') {
            return ApiResponse::create(null, 204);
        }
        $this->requirePermission($request, 'api.config.read');
        $cfg = (array) $this->config->get('plugins.swag-store', []);
        $token = (string) ($cfg['printify_api_token'] ?? '');

        return ApiResponse::create([
            'ok' => true,
            'plugin' => 'swag-store',
            'edition' => (string) ($cfg['edition'] ?? 'lite'),
            'printifyConfigured' => $token !== '',
            'checkoutMode' => (string) ($cfg['checkout_mode'] ?? 'printify_url'),
            'storeUrl' => (string) ($cfg['printify_store_base_url'] ?? ''),
        ]);
    }

    /** @return array<string, mixed> */
    public static function pageDefinition(Config $config): array
    {
        return [
            'id' => self::ADMIN_PAGE_SLUG,
            'plugin' => self::ADMIN_PAGE_SLUG,
            'title' => 'Swag Store',
            'icon' => 'fa-bag-shopping',
            'page_type' => 'component',
            'has_custom_component' => true,
        ];
    }

    /** @return array<string, mixed> */
    public static function redactConfig(array $cfg): array
    {
        unset($cfg['printify_api_token']);

        return $cfg;
    }

    /** @return array<string, mixed> */
    private function readPayload(): array
    {
        $cfg = \Grav\Plugin\SwagStorePlugin::pluginConfig($this->grav);
        $key = (string) ($cfg['printify_api_token'] ?? '');
        $masked = $key !== '' ? (str_repeat('•', max(8, strlen($key) - 4)) . substr($key, -4)) : '';

        return [
            'config' => self::redactConfig($cfg),
            'printify_token_set' => $key !== '',
            'printify_token_masked' => $masked,
        ];
    }

    /** @param array<string, mixed> $patch */
    private function writeConfig(array $patch): void
    {
        $file = $this->configPath();
        $legacy = $this->legacyConfigPath();
        $current = is_file($file)
            ? (array) (YamlFile::instance($file)->content() ?: [])
            : (is_file($legacy)
                ? (array) (YamlFile::instance($legacy)->content() ?: [])
                : (array) \Grav\Plugin\SwagStorePlugin::pluginConfig($this->grav));

        foreach (self::ALLOWED as $key) {
            if (!array_key_exists($key, $patch)) {
                continue;
            }
            if ($key === 'printify_api_token') {
                $val = trim((string) $patch[$key]);
                if ($val === '' || str_contains($val, '•')) {
                    continue;
                }
                $current[$key] = $val;
                continue;
            }
            $current[$key] = $patch[$key];
        }

        $dir = dirname($file);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        YamlFile::instance($file)->save($current);
        $this->config->reload();
        $this->config->set('plugins.swag-store', $current);
    }

    private function configPath(): string
    {
        return $this->grav['locator']->findResource('user://config/plugins/swag-store.yaml', true, true);
    }

    private function legacyConfigPath(): string
    {
        return $this->grav['locator']->findResource('user://config/plugins/grav-mud-swag-store.yaml', true, true);
    }
}
