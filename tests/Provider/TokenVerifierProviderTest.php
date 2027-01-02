<?php

declare(strict_types=1);

namespace BEAR\Kata\Provider;

use BEAR\Kata\Exception\InvalidTokenException;
use BEAR\Kata\Exception\MissingTokenConfigurationException;
use BEAR\Kata\Fake\FakeLogger;
use BEAR\Kata\Fake\FakeTokenIssuer;
use DateTimeImmutable;
use Lcobucci\JWT\Signer\InvalidKeyProvided;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function array_keys;
use function base64_encode;
use function explode;
use function getenv;
use function putenv;
use function strrev;

/** The key pair, the signatures and the checks are real; only the issuer and the clock are ours. */
final class TokenVerifierProviderTest extends TestCase
{
    private static FakeTokenIssuer $issuer;

    /** @var array<string, string|false> */
    private array $savedEnv = [];
    private FakeLogger $logger;

    public static function setUpBeforeClass(): void
    {
        self::$issuer = new FakeTokenIssuer();
    }

    protected function setUp(): void
    {
        $this->logger = new FakeLogger();
        foreach (self::$issuer->env() as $name => $value) {
            $this->savedEnv[$name] = getenv($name);
            putenv($name . '=' . $value);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->savedEnv as $name => $value) {
            putenv($value === false ? $name : $name . '=' . $value);
        }
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function acceptedClaims(): array
    {
        return [
            'every time claim' => [[]],
            'several audiences' => [['aud' => ['https://other.example.com/', FakeTokenIssuer::AUDIENCE]]],
            'no nbf' => [['nbf' => null]],
            'expired within the clock skew' => [['exp' => FakeTokenIssuer::NOW - 29]],
            'issued within the clock skew' => [['iat' => FakeTokenIssuer::NOW + 30, 'nbf' => FakeTokenIssuer::NOW + 30]],
        ];
    }

    /** @param array<string, mixed> $claims */
    #[DataProvider('acceptedClaims')]
    public function testValidTokenGivesItsSubject(array $claims): void
    {
        $this->assertSame(FakeTokenIssuer::SUBJECT, $this->subject(self::$issuer->token($claims)));
        $this->assertSame([], $this->logger->messages);
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function refusedClaims(): array
    {
        return [
            'expired' => [['exp' => FakeTokenIssuer::NOW - 30], 'expired'],
            'never expires' => [['exp' => null], 'claim missing'],
            'not valid yet' => [['nbf' => FakeTokenIssuer::NOW + 31], 'cannot be used yet'],
            'issued in the future' => [['iat' => FakeTokenIssuer::NOW + 31], 'issued in the future'],
            'another issuer' => [['iss' => 'https://issuer.example.com.evil.example/'], 'issuer'],
            'no issuer' => [['iss' => null], 'issuer'],
            'another audience' => [['aud' => 'https://other.example.com/'], 'audience'],
            'no audience' => [['aud' => null], 'audience'],
            'no subject' => [['sub' => null], 'no subject'],
            'empty subject' => [['sub' => ''], 'no subject'],
            'subject is not a string' => [['sub' => 1], 'no subject'],
            'unreadable date' => [['exp' => 'secret-value'], 'malformed'],
        ];
    }

    /** @param array<string, mixed> $claims */
    #[DataProvider('refusedClaims')]
    public function testClaimsAreChecked(array $claims, string $reason): void
    {
        $this->assertRefused(self::$issuer->token($claims), $reason);
    }

    public function testTamperedClaimsAreRefused(): void
    {
        [$header, , $signature] = explode('.', self::$issuer->token());
        [, $claims] = explode('.', self::$issuer->token(['sub' => 'partner-2']));

        $this->assertRefused($header . '.' . $claims . '.' . $signature, 'signature mismatch');
    }

    public function testTokenOfAnotherKeyIsRefused(): void
    {
        $this->assertRefused((new FakeTokenIssuer())->token(), 'signature mismatch');
    }

    public function testTokenDoesNotChooseTheAlgorithm(): void
    {
        $this->assertRefused(self::$issuer->signedWithPublicKey(), 'signer mismatch');
        $this->assertRefused(self::$issuer->unsigned('x'), 'signer mismatch');
        $this->assertRefused(self::$issuer->unsigned(''), 'malformed');
    }

    public function testMalformedTokenIsRefused(): void
    {
        foreach (['', 'abc', 'a.b.c', '..', strrev(self::$issuer->token())] as $token) {
            $this->assertRefused($token, $token === '' ? 'empty' : 'malformed');
        }
    }

    /** A wrong key is the server's fault; answering 401 would blame the client. */
    public function testUnusableKeyIsNotABadToken(): void
    {
        putenv('CMS_TOKEN_PUBLIC_KEY=' . base64_encode('not a key'));

        $this->expectException(InvalidKeyProvided::class);
        $this->subject(self::$issuer->token());
    }

    public function testEverySettingIsRequired(): void
    {
        foreach (array_keys($this->savedEnv) as $name) {
            $saved = (string) getenv($name);
            putenv($name);
            try {
                $this->subject(self::$issuer->token());
                $this->fail($name . ' should be required.');
            } catch (MissingTokenConfigurationException $e) {
                $this->assertStringContainsString($name, $e->getMessage());
            }

            putenv($name . '=' . $saved);
        }
    }

    private function subject(string $token): string
    {
        $now = new DateTimeImmutable('@' . FakeTokenIssuer::NOW);

        return (new TokenVerifierProvider($now, $this->logger))->get()->subject($token);
    }

    private function assertRefused(string $token, string $reason): void
    {
        $this->logger->messages = [];
        try {
            $this->subject($token);
            $this->fail('The token should be refused: ' . $reason);
        } catch (InvalidTokenException $e) {
            $this->assertSame(401, $e->getCode());
            $this->assertSame('The access token is invalid or has expired.', $e->getMessage());
        }

        $this->assertCount(1, $this->logger->messages);
        $this->assertStringContainsString($reason, $this->logger->messages[0]);
        $this->assertStringNotContainsString('secret-value', $this->logger->messages[0]);
        if ($token === '') {
            return;
        }

        $this->assertStringNotContainsString($token, $this->logger->messages[0]);
    }
}
