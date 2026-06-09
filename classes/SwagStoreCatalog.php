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
    public function getCatalog(bool $refresh = false, bool $syncOnMiss = true): array
    {
        $cacheFile = $this->cachePath();
        if (!$refresh && is_file($cacheFile)) {
            $cached = $this->readJson($cacheFile);
            if ($cached !== []) {
                return $cached;
            }
        }

        if (!$syncOnMiss) {
            return $this->demoCatalogPayload();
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
        $sharePercent = (int) ($this->config['grav_revenue_share_percent'] ?? 0);
        $shareNote = trim((string) ($this->config['grav_revenue_share_note'] ?? ''));

        $payload = [
            'ok' => true,
            'storeName' => 'Swag Store',
            'source' => $client->isConfigured() ? 'printify' : 'demo',
            'syncedAt' => gmdate('c'),
            'currency' => 'USD',
            'storeUrl' => $storeBase,
            'gravSharePercent' => $sharePercent,
            'gravShareNote' => $shareNote,
            'products' => $products !== [] ? $products : $this->demoProducts(),
        ];

        $this->writeJson($this->cachePath(), $payload);
        return $payload;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    /** @return array<string, mixed> */
    private function demoCatalogPayload(): array
    {
        $storeBase = rtrim(trim((string) ($this->config['printify_store_base_url'] ?? '')), '/');
        $sharePercent = (int) ($this->config['grav_revenue_share_percent'] ?? 0);
        $shareNote = trim((string) ($this->config['grav_revenue_share_note'] ?? ''));

        return [
            'ok' => true,
            'storeName' => 'Swag Store',
            'source' => 'demo',
            'syncedAt' => null,
            'currency' => 'USD',
            'storeUrl' => $storeBase,
            'gravSharePercent' => $sharePercent,
            'gravShareNote' => $shareNote,
            'products' => $this->demoProducts(),
        ];
    }

    private function demoProducts(): array
    {
        return [
            [
                'id' => 'demo-tee',
                'title' => 'Campaign Tee',
                'description' => 'Demo product — sync Printify from Admin2 to replace with your catalog.',
                'priceLabel' => '$28',
                'status' => 'coming-soon',
                'source' => 'demo',
            ],
        ];
    }

    private function cachePath(): string
    {
        $dir = $this->grav['locator']->findResource('user-data://swag-store', true, true);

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
