<?php

declare(strict_types=1);

namespace BEAR\Kata\Provider;

use BEAR\Kata\Exception\MissingTokenConfigurationException;
use BEAR\Kata\Service\TokenAuth\RequestClock;
use BEAR\Kata\Service\TokenAuth\TokenVerifier;
use DateInterval;
use DateTimeInterface;
use Lcobucci\JWT\JwtFacade;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Signer\Rsa\Sha256;
use Lcobucci\JWT\Validation\Constraint\IssuedBy;
use Lcobucci\JWT\Validation\Constraint\PermissiveValidAt;
use Lcobucci\JWT\Validation\Constraint\PermittedFor;
use Lcobucci\JWT\Validation\Constraint\SignedWith;
use Psr\Log\LoggerInterface;
use Ray\Di\ProviderInterface;

use function getenv;

/**
 * @implements ProviderInterface<TokenVerifier>
 * @SuppressWarnings("PHPMD.StaticAccess")
 */
final readonly class TokenVerifierProvider implements ProviderInterface
{
    /** How far the issuer's clock may be from ours. */
    private const string CLOCK_SKEW = 'PT30S';

    public function __construct(
        private DateTimeInterface $now,
        private LoggerInterface $logger,
    ) {
    }

    public function get(): TokenVerifier
    {
        return new TokenVerifier(
            new JwtFacade(),
            // RS256 is decided here, never by the token's own alg header.
            new SignedWith(new Sha256(), InMemory::base64Encoded($this->env('CMS_TOKEN_PUBLIC_KEY'))),
            new PermissiveValidAt(new RequestClock($this->now), new DateInterval(self::CLOCK_SKEW)),
            new IssuedBy($this->env('CMS_TOKEN_ISSUER')),
            new PermittedFor($this->env('CMS_TOKEN_AUDIENCE')),
            $this->logger,
        );
    }

    /** @return non-empty-string */
    private function env(string $name): string
    {
        $value = (string) getenv($name);

        return $value === '' ? throw new MissingTokenConfigurationException($name) : $value;
    }
}
