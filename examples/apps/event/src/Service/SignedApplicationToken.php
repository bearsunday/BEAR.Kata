<?php

declare(strict_types=1);

namespace MyVendor\Event\Service;

use DateTimeInterface;
use MyVendor\Event\Exception\ExpiredApplicationTokenException;
use MyVendor\Event\Exception\InvalidApplicationTokenException;
use Override;
use Ray\Di\Di\Named;

use function base64_decode;
use function base64_encode;
use function count;
use function explode;
use function hash_equals;
use function hash_hmac;
use function rtrim;
use function strtr;

/**
 * `<payload>.<signature>`, both base64url. The payload is `<application id>|<event id>|<expiry>`.
 *
 * Signed, not encrypted: the ids and the start time are nothing the holder of the link does not see on its page.
 * The application id is random, so a link cannot be guessed from another one.
 */
final readonly class SignedApplicationToken implements ApplicationTokenInterface
{
    private const string ALGORITHM = 'sha256';

    public function __construct(
        #[Named('token_key')]
        private string $key,
        private DateTimeInterface $now,
    ) {
    }

    #[Override]
    public function issue(string $applicationId, string $eventId, DateTimeInterface $expiresAt): string
    {
        $payload = $applicationId . '|' . $eventId . '|' . $expiresAt->getTimestamp();

        return $this->encode($payload) . '.' . $this->signature($payload);
    }

    #[Override]
    public function open(string $token): ApplicationTicket
    {
        $parts = explode('.', $token);
        $payload = count($parts) === 2 ? base64_decode(strtr($parts[0], '-_', '+/'), true) : false;
        if ($payload === false || ! hash_equals($this->encode($payload) . '.' . $this->signature($payload), $token)) {
            throw new InvalidApplicationTokenException();
        }

        [$applicationId, $eventId, $expiry] = explode('|', $payload) + ['', '', '0'];
        if ((int) $expiry <= $this->now->getTimestamp()) {
            throw new ExpiredApplicationTokenException();
        }

        return new ApplicationTicket($applicationId, $eventId);
    }

    private function signature(string $payload): string
    {
        return $this->encode(hash_hmac(self::ALGORITHM, $payload, $this->key, true));
    }

    private function encode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
