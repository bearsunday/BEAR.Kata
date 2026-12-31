<?php

declare(strict_types=1);

namespace MyVendor\Library\Provider;

use MyVendor\Library\Query\MemberQueryInterface;
use MyVendor\Library\Service\Auth\AuthSessionInterface;
use MyVendor\Library\Service\Auth\LibraryUser;
use MyVendor\Library\Service\Auth\UserInterface;
use MyVendor\Library\Service\Auth\Visitor;
use Override;
use Ray\Di\ProviderInterface;

/**
 * The person signed in to the pages.
 *
 * @implements ProviderInterface<UserInterface>
 */
final readonly class SessionUserProvider implements ProviderInterface
{
    public function __construct(
        private AuthSessionInterface $session,
        private MemberQueryInterface $member,
    ) {
    }

    #[Override]
    public function get(): UserInterface
    {
        $memberId = $this->session->memberId();
        $member = $memberId === null ? null : $this->member->item($memberId);

        return $member === null ? new Visitor() : new LibraryUser($member->memberId, $member->name, $member->isStaff);
    }
}
