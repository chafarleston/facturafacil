<?php

namespace Tests\Feature;

use App\Http\Middleware\SystemLock;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SystemMapTest extends TestCase
{
    public function test_system_map_route_is_registered_for_admins(): void
    {
        $route = collect(Route::getRoutes())->first(
            fn ($route) => $route->getName() === 'system-map.index'
        );

        $this->assertNotNull($route);
        $this->assertSame('system-map', $route->uri());

        $middleware = $route->gatherMiddleware();
        $this->assertTrue(in_array('auth', $middleware, true), 'La ruta debe requerir autenticación.');
        $this->assertTrue(
            in_array('admin', $middleware, true) || in_array(\App\Http\Middleware\IsAdmin::class, $middleware, true),
            'La ruta debe estar restringida a administradores.'
        );
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->withoutMiddleware(SystemLock::class);

        $this->get('/system-map')->assertRedirect('/login');
    }
}
