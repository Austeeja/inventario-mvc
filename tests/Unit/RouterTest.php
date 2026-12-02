<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Exceptions\HttpException;
use App\Core\Router;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    private Router $router;

    protected function setUp(): void
    {
        $this->router = new Router();
        $this->router->get('/productos', 'listar');
        $this->router->get('/api/productos/{id:\d+}', 'mostrar');
        $this->router->put('/api/productos/{id:\d+}', 'actualizar');
        $this->router->group(['prefix' => 'admin', 'middleware' => ['auth']], function (Router $r) {
            $r->get('/usuarios', 'usuarios', ['can:usuarios.ver']);
        });
    }

    public function testMatchesStaticRoute(): void
    {
        $match = $this->router->match('GET', '/productos');
        $this->assertSame('listar', $match['route']['handler']);
    }

    public function testExtractsNumericParameter(): void
    {
        $match = $this->router->match('GET', '/api/productos/15');
        $this->assertSame(['id' => '15'], $match['params']);
    }

    public function testRejectsNonNumericParameter(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(404);
        $this->router->match('GET', '/api/productos/abc');
    }

    public function testWrongMethodReturns405(): void
    {
        try {
            $this->router->match('DELETE', '/api/productos/3');
            $this->fail('Se esperaba 405');
        } catch (HttpException $e) {
            $this->assertSame(405, $e->status());
        }
    }

    public function testGroupAppliesPrefixAndMiddleware(): void
    {
        $match = $this->router->match('GET', '/admin/usuarios');
        $this->assertSame(['auth', 'can:usuarios.ver'], $match['route']['middleware']);
    }

    public function testHeadIsServedByGetRoute(): void
    {
        $this->assertSame('listar', $this->router->match('HEAD', '/productos')['route']['handler']);
    }
}
