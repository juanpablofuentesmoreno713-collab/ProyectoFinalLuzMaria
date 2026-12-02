<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Config;
use App\Security\PasswordPolicy;
use PHPUnit\Framework\TestCase;

final class PasswordPolicyTest extends TestCase
{
    private PasswordPolicy $policy;

    protected function setUp(): void
    {
        $this->policy = new PasswordPolicy(new Config(SIGIMO_BASE_PATH . '/config'));
    }

    public function testStrongPasswordIsAccepted(): void
    {
        self::assertSame([], $this->policy->validate('C0ntrasena#Segura!2026', 'ana@example.test', 'Ana López'));
    }

    public function testWeakPasswordReportsEveryMissingClass(): void
    {
        $errors = $this->policy->validate('corta');

        self::assertGreaterThanOrEqual(4, count($errors));
        self::assertStringContainsString('12', implode(' ', $errors));
    }

    public function testPasswordCannotContainEmailLocalPartOrName(): void
    {
        $errors = $this->policy->validate('Juanpablo#2026A', 'juanpablo@example.test', 'Juan Pablo');

        self::assertNotEmpty($errors);
        self::assertStringContainsString('correo', implode(' ', $errors));
        self::assertStringContainsString('nombre', implode(' ', $errors));
    }

    public function testHashCanBeVerified(): void
    {
        $password = 'C0ntrasena#Segura!2026';
        $hash = $this->policy->hash($password);

        self::assertTrue(password_verify($password, $hash));
        self::assertFalse(password_verify('Incorrecta#2026', $hash));
    }
}
