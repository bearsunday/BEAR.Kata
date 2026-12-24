<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\App;

use BEAR\Kata\Entity\MemberIdentity;
use BEAR\Kata\Query\MemberIdentityQueryInterface;
use BEAR\Kata\Service\SocialLogin\MemberGuard;
use BEAR\Kata\Service\SocialLogin\SocialProvider;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\ResourceObject;

use function array_map;

/**
 * The member who is logged in now. It takes no member id, so nobody can read another member.
 *
 * @property array{id: string, name: string, linked: list<SocialProvider>} $body
 */
#[NoHttpCache]
class Account extends ResourceObject
{
    public function __construct(
        private readonly MemberGuard $guard,
        private readonly MemberIdentityQueryInterface $memberIdentity,
    ) {
    }

    #[JsonSchema('account.json')]
    public function onGet(): static
    {
        $member = $this->guard->member();
        $this->body = [
            'id' => $member->id,
            'name' => $member->name,
            'linked' => array_map(
                static fn (MemberIdentity $identity): SocialProvider => SocialProvider::from($identity->provider),
                $this->memberIdentity->listByMember($member->id),
            ),
        ];

        return $this;
    }
}
