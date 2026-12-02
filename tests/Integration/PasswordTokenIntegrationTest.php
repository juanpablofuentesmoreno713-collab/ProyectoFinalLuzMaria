<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Exceptions\ValidationException;
use App\Services\PasswordService;
use Tests\Support\DatabaseTestCase;
use Tests\Support\FixtureFactory;

final class PasswordTokenIntegrationTest extends DatabaseTestCase
{
    private string $mailDirectory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mailDirectory = SIGIMO_BASE_PATH . '/storage/temp/test-mail';
        $this->clearDirectory($this->mailDirectory);
    }

    protected function tearDown(): void
    {
        $this->clearDirectory($this->mailDirectory);
        parent::tearDown();
    }

    public function testRecoveryTokenIsHashedSingleUseAndUpdatesPassword(): void
    {
        $user = $this->fixtures->user('Operador');
        /** @var PasswordService $service */
        $service = $this->service(PasswordService::class);
        $request = FixtureFactory::request('POST', '/olvide-password');

        $service->requestRecovery($user['email'], $request);
        $token = $this->latestToken();
        $stored = (string) $this->pdo->query('SELECT token_hash FROM recuperaciones_password ORDER BY id DESC LIMIT 1')->fetchColumn();

        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
        self::assertNotSame($token, $stored);
        self::assertTrue($service->isTokenValid($token, 'RECUPERACION'));

        $newPassword = 'Nuev4#Contrasena!2026';
        $service->resetPassword($token, $newPassword, $newPassword, FixtureFactory::request('POST', '/restablecer-password'));
        $hash = (string) $this->pdo->query("SELECT password_hash FROM usuarios WHERE id = {$user['id']}")->fetchColumn();

        self::assertTrue(password_verify($newPassword, $hash));
        self::assertFalse($service->isTokenValid($token, 'RECUPERACION'));
        self::assertNotEmpty($this->pdo->query('SELECT usado_at FROM recuperaciones_password ORDER BY id DESC LIMIT 1')->fetchColumn());
    }

    public function testExpiredTokenIsRejected(): void
    {
        $user = $this->fixtures->user('Operador');
        /** @var PasswordService $service */
        $service = $this->service(PasswordService::class);
        $service->requestRecovery($user['email'], FixtureFactory::request('POST', '/olvide-password'));
        $token = $this->latestToken();
        $this->pdo->exec("UPDATE recuperaciones_password SET expira_at = DATE_SUB(NOW(), INTERVAL 1 MINUTE)");

        self::assertFalse($service->isTokenValid($token, 'RECUPERACION'));
        $this->expectException(ValidationException::class);
        $service->resetPassword($token, 'Nuev4#Contrasena!2026', 'Nuev4#Contrasena!2026', FixtureFactory::request());
    }

    public function testUnknownEmailDoesNotCreateTokenOrRevealAccount(): void
    {
        /** @var PasswordService $service */
        $service = $this->service(PasswordService::class);

        $service->requestRecovery('no-existe@example.test', FixtureFactory::request('POST', '/olvide-password'));

        self::assertSame(0, (int) $this->pdo->query('SELECT COUNT(*) FROM recuperaciones_password')->fetchColumn());
        self::assertSame(1, (int) $this->pdo->query('SELECT COUNT(*) FROM solicitudes_password')->fetchColumn());
        self::assertSame([], glob($this->mailDirectory . '/*.eml') ?: []);
    }

    private function latestToken(): string
{
    $files = glob($this->mailDirectory . '/*.eml') ?: [];

    self::assertNotEmpty(
        $files,
        'El transporte log no generó el correo esperado.'
    );

    usort(
        $files,
        static fn (string $a, string $b): int =>
            filemtime($a) <=> filemtime($b)
    );

    $contents = file_get_contents((string) end($files));

    self::assertIsString($contents);

    preg_match_all(
        '/Content-Transfer-Encoding:\s*base64\r?\n\r?\n([A-Za-z0-9+\/=\r\n]+?)(?=\r?\n--)/i',
        $contents,
        $encodedParts
    );

    self::assertNotEmpty(
        $encodedParts[1] ?? [],
        'El correo no contiene partes MIME Base64.'
    );

    $decodedContents = '';

    foreach ($encodedParts[1] as $encodedPart) {
        $payload = preg_replace('/\s+/', '', $encodedPart) ?? '';

        $decodedPart = base64_decode(
            $payload,
            true
        );

        if (is_string($decodedPart)) {
            $decodedContents .= "\n" . $decodedPart;
        }
    }

    self::assertMatchesRegularExpression(
        '/token=([a-f0-9]{64})/',
        $decodedContents
    );

    preg_match(
        '/token=([a-f0-9]{64})/',
        $decodedContents,
        $matches
    );

    return (string) ($matches[1] ?? '');
}

    private function clearDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
            return;
        }

        foreach (glob($directory . '/*') ?: [] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }
}
