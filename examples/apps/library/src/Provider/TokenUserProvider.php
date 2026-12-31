<?php

declare(strict_types=1);

namespace MyVendor\Library\Provider;

use MyVendor\Library\Service\Auth\AccessTokenInterface;
use MyVendor\Library\Service\Auth\LibraryUser;
use MyVendor\Library\Service\Auth\UserInterface;
use MyVendor\Library\Service\Auth\Visitor;
use Override;
use Ray\Di\ProviderInterface;

/**
 * The person whose Bearer token the API request came with. The API does not look at the cookie.
 *
 * @implements ProviderInterface<UserInterface>
 */
final readonly class TokenUserProvider implements ProviderInterface
{
    public function __construct(
        private AccessTokenInterface $accessToken,
    ) {
    }

    #[Override]
    public function get(): UserInterface
    {
        $member = $this->accessToken->member();

        return $member === null ? new Visitor() : new LibraryUser($member->memberId, $member->name, $member->isStaff);
    }
}
