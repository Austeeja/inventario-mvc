<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\Validator;
use PHPUnit\Framework\TestCase;

/** Reglas que no necesitan base de datos. */
final class ValidatorTest extends TestCase
{
    public function testValidDataPasses(): void
    {
        $v = new Validator(
            ['name' => '  Mouse  ', 'email' => 'a@b.com', 'cost' => '10.5', 'unit' => 'PZA'],
            ['name' => 'required|min:3|max:20', 'email' => 'required|email', 'cost' => 'required|numeric|gte:0', 'unit' => 'in:PZA,CJA']
        );
        $this->assertFalse($v->fails());
        $this->assertSame('Mouse', $v->validated()['name']);
    }

    public function testReportsFirstErrorPerField(): void
    {
        $v = new Validator(['email' => 'no-es-correo', 'cost' => '-1'], [
            'name'  => 'required',
            'email' => 'required|email',
            'cost'  => 'numeric|gte:0',
        ], ['name' => 'nombre']);

        $this->assertTrue($v->fails());
        $this->assertSame('El campo nombre es obligatorio.', $v->errors()['name']);
        $this->assertArrayHasKey('email', $v->errors());
        $this->assertArrayHasKey('cost', $v->errors());
    }

    public function testNullableFieldsAreSkippedWhenEmpty(): void
    {
        $v = new Validator(['description' => ''], ['description' => 'nullable|max:5']);
        $this->assertFalse($v->fails());
        $this->assertNull($v->validated()['description']);
    }

    public function testConfirmedAndStrongPassword(): void
    {
        $weak = new Validator(['password' => 'abc', 'password_confirmation' => 'abc'], ['password' => 'required|password|confirmed']);
        $this->assertTrue($weak->fails());

        $mismatch = new Validator(['password' => 'Segura123', 'password_confirmation' => 'Otra123A'], ['password' => 'required|password|confirmed']);
        $this->assertStringContainsString('confirmación', $mismatch->errors()['password']);

        $ok = new Validator(['password' => 'Segura123', 'password_confirmation' => 'Segura123'], ['password' => 'required|password|confirmed']);
        $this->assertFalse($ok->fails());
    }

    public function testRegexRuleWithArraySyntax(): void
    {
        $v = new Validator(['code' => 'ALM 01'], ['code' => ['required', 'regex:/^[A-Z0-9\-]+$/']]);
        $this->assertTrue($v->fails());
    }
}
