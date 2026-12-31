<?php

declare(strict_types=1);

namespace MyVendor\Event\Rule;

use MyVendor\Event\Query\OrganizerCommandInterface;
use MyVendor\Event\Query\OrganizerQueryInterface;
use MyVendor\Event\Service\Auth\Identity;
use MyVendor\Event\Service\Auth\OrganizerDirectory;
use MyVendor\Event\Story\PersistedModule;
use Override;

/** Who an identity of the sign-in service stands for. */
final class OrganizerDirectoryTest extends RuleTestCase
{
    private OrganizerDirectory $organizers;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $injector = $this->injector(new PersistedModule($this->dsn));
        $this->organizers = new OrganizerDirectory($injector->getInstance(OrganizerQueryInterface::class), $injector->getInstance(OrganizerCommandInterface::class));
    }

    public function testFirstSignInBindsTheIdentityToTheOrganizerWithTheEmail(): void
    {
        $this->assertSame(1, $this->organizers->signIn(new Identity('google', 'g-1', 'Megumi@Example.com', true))?->organizerId);
        $this->assertSame(1, $this->organizers->signIn(new Identity('google', 'g-1', 'moved@example.net', true))?->organizerId);
    }

    public function testAnotherIdentityCannotTakeABoundOrganizer(): void
    {
        $this->organizers->signIn(new Identity('google', 'g-1', 'megumi@example.com', true));

        $this->assertNull($this->organizers->signIn(new Identity('google', 'g-2', 'megumi@example.com', true)));
    }

    public function testEmailTheServiceDoesNotVouchForSignsNobodyIn(): void
    {
        $this->assertNull($this->organizers->signIn(new Identity('google', 'g-1', 'megumi@example.com', false)));
    }

    public function testUnknownEmailSignsNobodyIn(): void
    {
        $this->assertNull($this->organizers->signIn(new Identity('google', 'g-9', 'hanako@example.com', true)));
    }
}
