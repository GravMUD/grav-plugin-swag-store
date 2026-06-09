<?php

namespace Grav\Plugin\SwagStore;

use Grav\Common\Grav;

class SwagStoreApi
{
    private Grav $grav;
    /** @var array<string, mixed> */
    private array $config;
    private bool $bridgeMode = false;

    /** @param array<string, mixed> $config */
    public function __construct(Grav $grav, array $config)
    {
        $this->grav = $grav;
        $this->config = $config;
    }

    public function setBridgeMode(bool $enabled): void
    {
        $this->bridgeMode = $enabled;
    }

    public function handle(string $path, string $apiPrefix): void
    {
        if (!$this->bridgeMode) {
            header('Content-Type: application/json; charset=UTF-8');
            header('Access-Control-Allow-Origin: *');
            header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
            header('X-Content-Type-Options: nosniff');
        }

        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if ($method === 'OPTIONS') {
            if (!$this->bridgeMode) {
                http_response_code(204);
            }
            return;
        }

        $sub = trim(substr($path, strlen($apiPrefix)), '/');

        try {
            if ($sub === '' || $sub === 'status') {
                $this->respond($this->status());
                return;
            }
            if ($sub === 'catalog' && $method === 'GET') {
                require_once __DIR__ . '/SwagStoreCatalog.php';
                $catalog = new SwagStoreCatalog($this->grav, $this->config);
                $this->respond($catalog->getCatalog(false));
                return;
            }
            if ($sub === 'sync' && $method === 'POST') {
                require_once __DIR__ . '/SwagStoreCatalog.php';
                $catalog = new SwagStoreCatalog($this->grav, $this->config);
                $this->respond($catalog->syncFromPrintify());
                return;
            }
            $this->fail('Not found', 404);
        } catch (\Throwable $e) {
            $this->fail($e->getMessage(), 500);
        }
    }

    /** @return array<string, mixed> */
    private function status(): array
    {
        $token = (string) ($this->config['printify_api_token'] ?? '');
        return [
            'ok' => true,
            'plugin' => 'swag-store',
            'version' => '0.1.0-alpha',
            'printifyConfigured' => $token !== '',
            'checkoutMode' => (string) ($this->config['checkout_mode'] ?? 'printify_url'),
        ];
    }

    /** @param array<string, mixed> $payload */
    private function respond(array $payload): void
    {
        echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private function fail(string $message, int $code): void
    {
        if (!$this->bridgeMode) {
            http_response_code($code);
        }
        echo json_encode(['ok' => false, 'error' => $message], JSON_UNESCAPED_SLASHES);
    }
}
