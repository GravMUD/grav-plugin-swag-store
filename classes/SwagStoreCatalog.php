<?php

namespace Grav\Plugin\SwagStore;

use Grav\Common\Grav;

class SwagStoreCatalog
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

    /**
     * @return array<string, mixed>
     */
    public function getCatalog(bool $refresh = false): array
    {
        $cacheFile = $this->cachePath();
        if (!$refresh && is_file($cacheFile)) {
            $cached = $this->readJson($cacheFile);
            if ($cached !== []) {
                return $cached;
            }
        }

        return $this->syncFromPrintify();
    }

    /**
     * @return array<string, mixed>
     */
    public function syncFromPrintify(): array
    {
        require_once __DIR__ . '/PrintifyClient.php';

        $token = (string) ($this->config['printify_api_token'] ?? '');
        $shopId = (string) ($this->config['printify_shop_id'] ?? '');
        $client = new PrintifyClient($token);

        $products = [];
        if ($client->isConfigured() && $shopId !== '') {
            try {
                foreach ($client->listProducts($shopId) as $raw) {
                    if (is_array($raw)) {
                        $products[] = PrintifyClient::normalizeProduct($raw, $this->config);
                    }
                }
            } catch (\Throwable $e) {
                $fallback = $this->readJson($this->cachePath());
                if ($fallback !== []) {
                    $fallback['syncError'] = $e->getMessage();
                    return $fallback;
                }
                throw $e;
            }
        }

        $storeBase = rtrim(trim((string) ($this->config['printify_store_base_url'] ?? '')), '/');
        $payload = [
            'ok' => true,
            'storeName' => 'Swag Store',
            'source' => $client->isConfigured() ? 'printify' : 'demo',
            'syncedAt' => gmdate('c'),
            'currency' => 'USD',
            'storeUrl' => $storeBase,
            'gravSharePercent' => (int) ($this->config['grav_revenue_share_percent'] ?? 20),
            'gravShareNote' => 'Net profit share pledged to the Grav CMS Team on GetGRAV! campaign merch.',
            'products' => $products !== [] ? $products : $this->demoProducts(),
        ];

        $this->writeJson($this->cachePath(), $payload);
        return $payload;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function demoProducts(): array
    {
        return [
            [
                'id' => 'demo-tee',
                'title' => 'GetGRAV! Tee',
                'description' => 'GET above the rally mark — campaign homage, not official Grav branding.',
                'priceLabel' => '$28',
                'status' => 'coming-soon',
                'source' => 'demo',
            ],
        ];
    }

    private function cachePath(): string
    {
        $dir = GRAV_ROOT . '/user/data/swag-store';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir . '/catalog.json';
    }

    /** @return array<string, mixed> */
    private function readJson(string $file): array
    {
        if (!is_file($file)) {
            return [];
        }
        $raw = file_get_contents($file);
        if ($raw === false) {
            return [];
        }
        $data = json_decode($raw, true);
        return is_array($data) ? $data : [];
    }

    /** @param array<string, mixed> $data */
    private function writeJson(string $file, array $data): void
    {
        file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}
