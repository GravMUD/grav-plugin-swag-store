<?php

namespace Grav\Plugin\SwagStore;

/**
 * Minimal Printify REST client — https://developers.printify.com/
 */
class PrintifyClient
{
    private string $token;
    private string $base = 'https://api.printify.com/v1';

    public function __construct(string $apiToken)
    {
        $this->token = trim($apiToken);
    }

    public function isConfigured(): bool
    {
        return $this->token !== '';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listProducts(string $shopId): array
    {
        if (!$this->isConfigured() || $shopId === '') {
            return [];
        }

        $response = $this->request('GET', '/shops/' . rawurlencode($shopId) . '/products.json');
        if (!is_array($response)) {
            return [];
        }

        $data = $response['data'] ?? $response;
        return is_array($data) ? $data : [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getProduct(string $shopId, string $productId): ?array
    {
        if (!$this->isConfigured() || $shopId === '' || $productId === '') {
            return null;
        }

        $response = $this->request('GET', '/shops/' . rawurlencode($shopId) . '/products/' . rawurlencode($productId) . '.json');
        return is_array($response) ? $response : null;
    }

    /**
     * @return array<string, mixed>|array<int, mixed>|null
     */
    private function request(string $method, string $path)
    {
        $url = $this->base . $path;
        $headers = [
            'Authorization: Bearer ' . $this->token,
            'Accept: application/json',
            'User-Agent: GravMUD-SwagStore/0.1',
        ];

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_TIMEOUT => 30,
            ]);
            $body = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($body === false || $code >= 400) {
                throw new \RuntimeException('Printify API error HTTP ' . $code);
            }
            $decoded = json_decode($body, true);
            return is_array($decoded) ? $decoded : null;
        }

        $ctx = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headers),
                'timeout' => 30,
                'ignore_errors' => true,
            ],
        ]);
        $body = @file_get_contents($url, false, $ctx);
        if ($body === false) {
            throw new \RuntimeException('Printify API request failed.');
        }
        $decoded = json_decode($body, true);
        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Normalize Printify product to storefront card shape.
     *
     * @param array<string, mixed> $product
     * @return array<string, mixed>
     */
    public static function normalizeProduct(array $product, array $options = []): array
    {
        $storeBase = rtrim(trim((string) ($options['printify_store_base_url'] ?? '')), '/');
        $images = $product['images'] ?? [];
        $thumb = '';
        $gallery = [];
        if (is_array($images)) {
            foreach ($images as $img) {
                if (!is_array($img) || empty($img['src'])) {
                    continue;
                }
                $src = (string) $img['src'];
                if ($thumb === '') {
                    $thumb = $src;
                }
                if (!in_array($src, $gallery, true)) {
                    $gallery[] = $src;
                }
                if (count($gallery) >= 4) {
                    break;
                }
            }
        }

        $pricing = self::priceFromProduct($product);
        $buyUrl = self::buyUrlFromProduct($product, $storeBase);

        return [
            'id' => (string) ($product['id'] ?? ''),
            'title' => (string) ($product['title'] ?? 'Product'),
            'description' => self::plainDescription((string) ($product['description'] ?? '')),
            'image' => $thumb,
            'images' => $gallery,
            'priceCents' => $pricing['priceCents'],
            'priceMaxCents' => $pricing['priceMaxCents'],
            'priceLabel' => $pricing['priceLabel'],
            'currency' => 'USD',
            'buyUrl' => $buyUrl,
            'visible' => (bool) ($product['visible'] ?? true),
            'external' => true,
            'source' => 'printify',
        ];
    }

    /**
     * @param array<string, mixed> $product
     * @return array{priceCents: int, priceMaxCents: int, priceLabel: string}
     */
    private static function priceFromProduct(array $product): array
    {
        $variants = $product['variants'] ?? [];
        $prices = [];
        if (is_array($variants)) {
            foreach ($variants as $variant) {
                if (!is_array($variant) || !isset($variant['price']) || !is_numeric($variant['price'])) {
                    continue;
                }
                if (array_key_exists('is_enabled', $variant) && !$variant['is_enabled']) {
                    continue;
                }
                $prices[] = (int) $variant['price'];
            }
            if ($prices === []) {
                foreach ($variants as $variant) {
                    if (is_array($variant) && isset($variant['price']) && is_numeric($variant['price'])) {
                        $prices[] = (int) $variant['price'];
                    }
                }
            }
        }

        $min = $prices !== [] ? min($prices) : 0;
        $max = $prices !== [] ? max($prices) : 0;

        return [
            'priceCents' => $min,
            'priceMaxCents' => $max,
            'priceLabel' => self::formatUsdPrice($min, $max),
        ];
    }

    private static function formatUsdPrice(int $min, int $max): string
    {
        if ($min <= 0) {
            return '';
        }
        $fmt = static fn (int $cents): string => '$' . number_format($cents / 100, 2, '.', ',');
        if ($max > $min) {
            return $fmt($min) . ' – ' . $fmt($max);
        }
        return $fmt($min);
    }

    /**
     * @param array<string, mixed> $product
     */
    private static function buyUrlFromProduct(array $product, string $storeBase): string
    {
        $external = $product['external'] ?? null;
        if (is_array($external)) {
            $handle = trim((string) ($external['handle'] ?? ''));
            if ($handle !== '' && preg_match('#^https?://#i', $handle)) {
                return $handle;
            }
            $extId = trim((string) ($external['id'] ?? ''));
            if ($storeBase !== '' && $extId !== '') {
                return $storeBase . '/product/' . rawurlencode($extId);
            }
        }

        $productId = trim((string) ($product['id'] ?? ''));
        if ($storeBase !== '' && $productId !== '') {
            return $storeBase . '/product/' . rawurlencode($productId);
        }

        return '';
    }

    private static function plainDescription(string $html, int $max = 180): string
    {
        if ($html === '') {
            return '';
        }
        $breaks = str_ireplace(['<br>', '<br/>', '<br />', '</p>', '</li>'], ' ', $html);
        $text = html_entity_decode(strip_tags($breaks), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', trim($text)) ?? '';
        if ($text === '' || mb_strlen($text) <= $max) {
            return $text;
        }
        $cut = mb_substr($text, 0, $max);
        $last = mb_strrpos($cut, ' ');
        if ($last !== false && $last > (int) ($max * 0.6)) {
            $cut = mb_substr($cut, 0, $last);
        }
        return rtrim($cut) . '…';
    }
}
