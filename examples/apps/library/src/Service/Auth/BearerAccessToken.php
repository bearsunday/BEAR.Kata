<?php

declare(strict_types=1);

namespace MyVendor\Library\Service\Auth;

use DateTimeImmutable;
use DateTimeInterface;
use MyVendor\Library\Entity\Member;
use MyVendor\Library\Query\TokenCommandInterface;
use MyVendor\Library\Query\TokenQueryInterface;
use MyVendor\Library\Service\Timestamp;
use Override;

use function bin2hex;
use function hash;
use function is_string;
use function preg_match;
use function random_bytes;

/**
 * The database keeps a hash of the token. The token has 256 random bits, so the hash needs no salt.
 *
 * @SuppressWarnings("PHPMD.Superglobals") Header adapter boundary.
 */
final readonly class BearerAccessToken implements AccessTokenInterface
{
    private const string LIFETIME = '12 hours';

    public function __construct(
        private TokenQueryInterface $token,
        private TokenCommandInterface $tokenCmd,
        private DateTimeInterface $now,
    ) {
    }

    /** {@inheritDoc} */
    #[Override]
    public function issue(int $memberId): array
    {
        $token = bin2hex(random_bytes(32));
        $expiresAt = DateTimeImmutable::createFromInterface($this->now)->modify('+' . self::LIFETIME);
        $this->tokenCmd->purgeExpired(new Timestamp($this->now));
        $this->tokenCmd->add(hash('sha256', $token), $memberId, new Timestamp($expiresAt));

        return ['token' => $token, 'expiresAt' => $expiresAt->format(DateTimeInterface::ATOM)];
    }

    #[Override]
    public function revoke(): void
    {
        $tokenHash = $this->requestTokenHash();
        if ($tokenHash === null) {
            return;
        }

        $this->tokenCmd->delete($tokenHash);
    }

    #[Override]
    public function member(): Member|null
    {
        $tokenHash = $this->requestTokenHash();

        return $tokenHash === null ? null : $this->token->byTokenHash($tokenHash, new Timestamp($this->now));
    }

    private function requestTokenHash(): string|null
    {
        // Apache with a rewrite rule renames the header.
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null;
        if (! is_string($header) || preg_match('/\ABearer ([0-9a-f]{64})\z/i', $header, $matches) !== 1) {
            return null;
        }

        return hash('sha256', $matches[1]);
    }
}
