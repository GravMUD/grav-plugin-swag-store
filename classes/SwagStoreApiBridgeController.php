<?php

declare(strict_types=1);

namespace Grav\Plugin\SwagStore;

use Grav\Common\Config\Config;
use Grav\Common\Grav;
use Grav\Framework\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class SwagStoreApiBridgeController
{
    public function __construct(
        protected readonly Grav $grav,
        protected readonly Config $config,
    ) {}

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        if ($request->getMethod() === 'OPTIONS') {
            return new Response(204, ['Access-Control-Allow-Origin' => '*']);
        }

        $_SERVER['REQUEST_METHOD'] = $request->getMethod();

        $params = $request->getAttribute('route_params', []);
        $sub = isset($params['subpath']) ? trim((string) $params['subpath'], '/') : '';
        $path = 'swag-store' . ($sub !== '' ? '/' . $sub : '');

        require_once __DIR__ . '/SwagStoreApi.php';
        $cfg = (array) $this->config->get('plugins.swag-store', []);
        $api = new SwagStoreApi($this->grav, $cfg);
        $api->setBridgeMode(true);

        $level = ob_get_level();
        ob_start();
        try {
            $api->handle($path, 'swag-store');
        } finally {
            $output = (string) ob_get_clean();
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }

        if ($output === '') {
            return new Response(204, ['Access-Control-Allow-Origin' => '*']);
        }

        $code = 200;
        $decoded = json_decode($output, true);
        if (is_array($decoded) && ($decoded['ok'] ?? null) === false) {
            $code = 404;
        }

        return new Response($code, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Access-Control-Allow-Origin' => '*',
            'X-Content-Type-Options' => 'nosniff',
        ], $output);
    }
}
