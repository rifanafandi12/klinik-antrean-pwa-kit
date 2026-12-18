<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Http\HealthCheck;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;

class RouteSecurityInventory
{
    /** @var list<string> Public routes using explicit app or framework capabilities. */
    private const PUBLIC_ROUTE_NAMES = [
        'public.home',
        'login',
        'public.registration',
        'public.display',
        'public.display.data',
        'public.display.pair',
        'public.ticket',
        'default-livewire.update',
        'livewire.preview-file',
        'livewire.upload-file',
    ];

    /** @var list<string> */
    public const PUBLIC_STATIC_PATHS = ['/offline.html'];

    public function __construct(private readonly Router $router) {}

    /** @param iterable<Route>|null $routes
     * @return list<string>
     */
    public function unprotectedRoutes(?iterable $routes = null): array
    {
        $unprotected = [];

        foreach ($routes ?? $this->router->getRoutes()->getRoutes() as $route) {
            if (! $this->isProtected($route) && ! $this->isExplicitlyPublic($route)) {
                $unprotected[] = implode('|', $route->methods()).' '.$route->uri();
            }
        }

        return $unprotected;
    }

    public function isProtected(Route $route): bool
    {
        $middleware = $route->gatherMiddleware();

        return in_array('auth', $middleware, true)
            || in_array(Authenticate::class, $middleware, true);
    }

    public function isExplicitlyPublic(Route $route): bool
    {
        if (in_array($route->getName(), self::PUBLIC_ROUTE_NAMES, true)) {
            return true;
        }

        if ($route->uri() === 'up' && $route->getActionName() === HealthCheck::class) {
            return true;
        }

        $uri = $route->uri();

        return preg_match('#^livewire-[a-f0-9]+/(?:css/[^/]+(?:\.global)?\.css|js/[^/]+\.js|livewire\.js(?:\.map)?|livewire\.min\.js(?:\.map)?|livewire\.csp\.min\.js\.map)$#', $uri) === 1;
    }
}
