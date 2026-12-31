<?php

declare(strict_types=1);

namespace MyVendor\Library\Service;

use DateTimeImmutable;
use DateTimeInterface;
use MyVendor\Library\Query\AttemptCommandInterface;
use MyVendor\Library\Query\AttemptQueryInterface;
use Override;

use function count;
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
        private AttemptQueryInterface $attempt,
        private AttemptCommandInterface $attemptCmd,
        private IdGeneratorInterface $idGenerator,
        private DateTimeInterface $now,
    ) {
    }

    /**
     * Records before it counts: tries that arrive together see each other, so no more than $limit pass.
     *
     * Call it outside a transaction, where a try would not see the others.
     */
    #[Override]
    public function allows(string $action, int $limit, string $interval): bool
    {
        $attemptId = $this->idGenerator->next();
        $throttleKey = $this->throttleKey($action);
        $now = new Timestamp($this->now);
        $this->attemptCmd->purgeExpired($now);
        $this->attemptCmd->add($attemptId, $throttleKey, new Timestamp(DateTimeImmutable::createFromInterface($this->now)->modify('+' . $interval)));
        if (count($this->attempt->list($throttleKey, $now)) <= $limit) {
            return true;
        }

        $this->attemptCmd->delete($attemptId);

        return false;
    }

    #[Override]
    public function forget(string $action): void
    {
        $this->attemptCmd->deleteByThrottleKey($this->throttleKey($action));
    }

    private function throttleKey(string $action): string
    {
        $address = $_SERVER['REMOTE_ADDR'] ?? self::NO_ADDRESS;

        return hash('sha256', $action . '|' . $address);
    }
}
