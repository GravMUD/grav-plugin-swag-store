<?php

namespace Grav\Plugin\SwagStore;

use Grav\Common\Grav;

class SwagStoreSite
{
    public static function supportsGravApiBridge(): bool
    {
        return class_exists(\Grav\Plugin\Api\ApiRouteCollector::class);
    }

    /** @param array<string, mixed> $config */
    public static function apiRoute(array $config): string
    {
        $route = trim((string) ($config['api_prefix'] ?? 'api/swag-store'), '/');
        if (self::supportsGravApiBridge()) {
            return 'api/v1/swag-store';
        }

        return $route;
    }

    /** @param array<string, mixed> $config */
    public static function apiPath(array $config): string
    {
        return '/' . self::apiRoute($config);
    }

    /** @param array<string, mixed> $config */
    public static function catalogUrl(Grav $grav, array $config): string
    {
        return rtrim((string) $grav['base_url'], '/') . self::apiPath($config) . '/catalog';
    }
}
