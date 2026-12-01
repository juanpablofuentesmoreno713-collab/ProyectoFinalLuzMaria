<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Config;
use App\Helpers\CookieHelper;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class CookieHelperTest extends TestCase
{
    private CookieHelper $cookies;

    protected function setUp(): void
    {
        $this->cookies = new CookieHelper(new Config(SIGIMO_BASE_PATH . '/config'));
    }

    public function testSignedCookieCanBeCreatedAndRead(): void
    {
        $header = $this->cookies->create('sigimo_test', '{"theme":"dark"}', time() + 3600);
        $raw = $this->valueFromHeader($header);

        self::assertSame('{"theme":"dark"}', $this->cookies->read('sigimo_test', ['sigimo_test' => $raw]));
        self::assertStringContainsString('HttpOnly', $header);
        self::assertStringContainsString('SameSite=Lax', $header);
    }

    public function testTamperedCookieIsRejected(): void
    {
        $header = $this->cookies->create('sigimo_test', 'valor');
        $raw = $this->valueFromHeader($header);
        $tampered = substr($raw, 0, -1) . ($raw[-1] === 'a' ? 'b' : 'a');

        self::assertSame('predeterminado', $this->cookies->read(
            'sigimo_test',
            ['sigimo_test' => $tampered],
            'predeterminado'
        ));
    }

    public function testDeleteBuildsExpiredCookie(): void
    {
        $header = $this->cookies->delete('sigimo_test');

        self::assertStringContainsString('Max-Age=0', $header);
        self::assertStringContainsString('Expires=', $header);
    }

    public function testSameSiteNoneRequiresSecure(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->cookies->create('sigimo_test', 'valor', null, ['same_site' => 'None', 'secure' => false]);
    }

    private function valueFromHeader(string $header): string
    {
        [$pair] = explode(';', $header, 2);
        [, $value] = explode('=', $pair, 2);

        return rawurldecode($value);
    }
}
