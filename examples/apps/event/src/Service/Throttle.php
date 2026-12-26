<?php

declare(strict_types=1);

namespace MyVendor\Event\Service;

use DateTimeImmutable;
use DateTimeInterface;
use MyVendor\Event\Query\AttemptCommandInterface;
use Override;

use function hash;

/**
 * Tells clients apart by REMOTE_ADDR, which a client cannot set; X-Forwarded-For it can.
 *
 * Behind a reverse proxy, make the web server put the client's address in REMOTE_ADDR.
 *
 * @SuppressWarnings("PHPMD.Superglobals") The address belongs to the request, not to the object.
 */
final readonly class Throttle implements ThrottleInterface
{
    private const string NO_ADDRESS = 'cli';

    public function __construct(
        private AttemptCommandInterface $attemptCmd,
        private IdGeneratorInterface $idGenerator,
        private DateTimeInterface $now,
    ) {
    }

    #[Override]
    public function allows(string $action, int $limit, string $interval): bool
    {
        $key = hash('sha256', $action . '|' . ($_SERVER['REMOTE_ADDR'] ?? self::NO_ADDRESS));
        $now = new Timestamp($this->now);
        $expiresAt = new Timestamp(DateTimeImmutable::createFromInterface($this->now)->modify('+' . $interval));
        $this->attemptCmd->purge($now);

        return $this->attemptCmd->add($this->idGenerator->next(), $key, $now, $expiresAt, $limit)->isAffected();
    }
}
