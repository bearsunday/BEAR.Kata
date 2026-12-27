<?php

declare(strict_types=1);

namespace MyVendor\Event\Rule;

use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use MyVendor\Event\Injector;
use MyVendor\Event\Story\ActorModule;
use MyVendor\Event\Story\PersistedModule;
use MyVendor\Event\Story\TestDb;
use Override;
use PHPUnit\Framework\TestCase;
use Ray\Di\InjectorInterface;

/** Calls the app resources as an organizer, who may do what attendees do too, on a fresh copy of var/db/test.sqlite3. */
abstract class RuleTestCase extends TestCase
{
    protected const string MISO = 'e0000000-0000-4000-8000-000000000001';
    protected const string STARS_FULL = 'e0000000-0000-4000-8000-000000000002';
    protected const string KITE_ONE_LEFT = 'e0000000-0000-4000-8000-000000000003';
    protected const string SOBA_CLOSED = 'e0000000-0000-4000-8000-000000000004';
    protected const string RAKUGO_CANCELLED = 'e0000000-0000-4000-8000-000000000006';
    protected const string MOCHI_STARTED = 'e0000000-0000-4000-8000-000000000007';
    protected const string DRAFT = 'e0000000-0000-4000-8000-000000000008';
    protected const string PAST_DRAFT = 'e0000000-0000-4000-8000-000000000009';
    protected const string YEAR_AHEAD_DRAFT = 'e0000000-0000-4000-8000-000000000010';
    protected const string TOO_FAR_DRAFT = 'e0000000-0000-4000-8000-000000000011';
    protected const string UNKNOWN = 'e0000000-0000-4000-8000-999999999999';

    protected string $db;
    protected ResourceInterface $resource;

    #[Override]
    protected function setUp(): void
    {
        $this->db = (new TestDb())->copy('rule.sqlite3');
        $this->resource = $this->injector(new PersistedModule($this->db))->getInstance(ResourceInterface::class);
    }

    protected function injector(PersistedModule $module): InjectorInterface
    {
        $module->override(new ActorModule());

        return Injector::getOverrideInstance('hal-api-app', $module);
    }

    /** The same database at another time */
    protected function resourceAt(string $now): ResourceInterface
    {
        return $this->injector(new PersistedModule($this->db, $now))->getInstance(ResourceInterface::class);
    }

    protected function apply(string $eventId, string $email, string $name = '新井みどり'): ResourceObject
    {
        return $this->resource->post('app://self/applications', ['eventId' => $eventId, 'attendeeName' => $name, 'email' => $email]);
    }

    /** @return array<string, mixed> The event as attendees see it */
    protected function event(string $eventId): array
    {
        /** @var array<string, mixed> $body */
        $body = $this->resource->get('app://self/event', ['eventId' => $eventId])->body;

        return $body;
    }
}
