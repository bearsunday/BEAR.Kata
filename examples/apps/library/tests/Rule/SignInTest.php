<?php

declare(strict_types=1);

namespace MyVendor\Library\Rule;

use MyVendor\Library\Injector;
use MyVendor\Library\Service\Auth\SignInInterface;
use MyVendor\Library\Service\Auth\SignInRefusal;
use MyVendor\Library\Story\PersistedModule;
use Override;

use function range;

/** 利用者番号とパスワード。続けて間違えると、しばらく止まる */
final class SignInTest extends RuleTestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $_SERVER['REMOTE_ADDR'] = '192.0.2.1';
    }

    #[Override]
    protected function tearDown(): void
    {
        unset($_SERVER['REMOTE_ADDR']);
    }

    public function testWrongPasswordAndUnknownNumberGetTheSameAnswer(): void
    {
        $this->assertSame(self::HANAKO, $this->verify(self::HANAKO, 'library'));
        $this->assertSame(SignInRefusal::Wrong, $this->verify(self::HANAKO, 'Library'));
        $this->assertSame(SignInRefusal::Wrong, $this->verify(5555, 'library'));
    }

    public function testFiveWrongPasswordsStopThatMemberFromThatAddressFor15Minutes(): void
    {
        foreach (range(1, 5) as $ignored) {
            $this->assertSame(SignInRefusal::Wrong, $this->verify(self::HANAKO, 'wrong'));
        }

        $this->assertSame(SignInRefusal::TooMany, $this->verify(self::HANAKO, 'library'));
        $this->assertSame(self::TARO, $this->verify(self::TARO, 'library'));
        $_SERVER['REMOTE_ADDR'] = '192.0.2.2';
        $this->assertSame(self::HANAKO, $this->verify(self::HANAKO, 'library'));

        $_SERVER['REMOTE_ADDR'] = '192.0.2.1';
        $this->now = '2027-01-20T01:15:01Z';
        $this->assertSame(self::HANAKO, $this->verify(self::HANAKO, 'library'));
    }

    public function testSigningInForgetsTheWrongOnes(): void
    {
        foreach (range(1, 4) as $ignored) {
            $this->verify(self::HANAKO, 'wrong');
        }

        $this->assertSame(self::HANAKO, $this->verify(self::HANAKO, 'library'));
        $this->assertSame(SignInRefusal::Wrong, $this->verify(self::HANAKO, 'wrong'));
        $this->assertSame(self::HANAKO, $this->verify(self::HANAKO, 'library'));
    }

    private function verify(int $memberId, string $password): int|SignInRefusal
    {
        return Injector::getOverrideInstance('hal-api-app', new PersistedModule($this->dsn, $this->now))->getInstance(SignInInterface::class)->verify($memberId, $password);
    }
}
