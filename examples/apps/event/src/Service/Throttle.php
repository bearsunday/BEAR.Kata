<?php

declare(strict_types=1);

namespace MyVendor\Event\Service;

use DateTimeImmutable;
use DateTimeInterface;
use MyVendor\Event\Query\AttemptCommandInterface;
use MyVendor\Event\Query\AttemptQueryInterface;
use Override;
use Ray\Di\Di\Named;

use function count;
use function hash_hmac;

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
        #[Named('token_key')]
        private string $key,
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
        $throttleKey = hash_hmac('sha256', $action . '|' . ($_SERVER['REMOTE_ADDR'] ?? self::NO_ADDRESS), $this->key);
        $now = new Timestamp($this->now);
        $expiresAt = new Timestamp(DateTimeImmutable::createFromInterface($this->now)->modify('+' . $interval));
        // A few at a time, so that no one application pays for a long backlog; the rest do not count anyway.
        // One by one: in MySQL, a DELETE over a range of expiries deadlocks with the tries that arrive together.
        foreach ($this->attempt->listExpired($now) as $expired) {
            $this->attemptCmd->delete($expired['id']);
        }

        $this->attemptCmd->add($attemptId, $throttleKey, $expiresAt);
        if (count($this->attempt->list($throttleKey, $now)) <= $limit) {
            return true;
        }

        $this->attemptCmd->delete($attemptId);

        return false;
    }
}
