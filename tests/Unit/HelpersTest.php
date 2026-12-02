<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Env;
use App\Helpers\FtpClient;
use App\Models\Movement;
use App\Models\Product;
use App\Models\User;
use PHPUnit\Framework\TestCase;

final class HelpersTest extends TestCase
{
    public function testEnvParsesQuotesAndComments(): void
    {
        $this->assertSame(['APP_NAME', 'Mi Inventario'], Env::parseLine('APP_NAME="Mi Inventario"'));
        $this->assertSame(['DB_PORT', '3306'], Env::parseLine('DB_PORT=3306 # puerto'));
        $this->assertNull(Env::parseLine('# comentario'));
        $this->assertNull(Env::parseLine(''));
    }

    /** El explorador FTP nunca debe poder salir de la carpeta raíz. */
    public function testFtpPathNormalizationPreventsTraversal(): void
    {
        // Los ".." de más se descartan: la ruta queda siempre dentro de la raíz.
        $this->assertSame('etc', FtpClient::normalize('../../etc'));
        $this->assertSame('', FtpClient::normalize('../..'));
        $this->assertSame('evidencias/a', FtpClient::normalize('/evidencias//./a/'));
        $this->assertSame('b', FtpClient::normalize('a/../b'));
        $this->assertSame('x/y', FtpClient::normalize('x\\y'));
    }

    public function testFtpSafeNameStripsSeparators(): void
    {
        $this->assertSame('a_b.pdf', FtpClient::safeName('a/b.pdf'));
        $this->assertSame('htaccess', FtpClient::safeName('.htaccess'));
    }

    public function testEntityHydrationCastsTypes(): void
    {
        $p = Product::fromArray(['id' => '7', 'cost' => '12.50', 'active' => 1, 'stock' => '3.00', 'min_stock' => '5', 'unknown' => 'x']);
        $this->assertSame(7, $p->id);
        $this->assertSame(12.5, $p->cost);
        $this->assertTrue($p->active);
        $this->assertTrue($p->isLowStock());
        $this->assertArrayHasKey('min_stock', $p->toArray());
    }

    public function testUserPermissionsAndHiddenHash(): void
    {
        $u = User::fromArray(['id' => 1, 'name' => 'Ana López', 'password_hash' => 'secreto', 'permissions' => ['productos.ver']]);
        $this->assertTrue($u->can('productos.ver'));
        $this->assertFalse($u->can('usuarios.eliminar'));
        $this->assertSame('AL', $u->initials());
        $this->assertArrayNotHasKey('password_hash', $u->toArray());

        $admin = User::fromArray(['is_system_role' => 1]);
        $this->assertTrue($admin->can('cualquier.cosa'));
    }

    public function testMovementPermissionByType(): void
    {
        $m = Movement::fromArray(['type' => 'TRANSFERENCIA']);
        $this->assertSame('movimientos.transferencia', $m->permission());
    }
}
