<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Kata\Entity\Member;
use BEAR\Kata\Entity\MemberIdentity;
use BEAR\Kata\Query\MemberIdentityQueryInterface;
use BEAR\Kata\Service\SocialLogin\LoginAttempt;
use BEAR\Kata\Service\SocialLogin\MemberGuard;
use BEAR\Kata\Service\SocialLogin\MemberSessionInterface;
use BEAR\Kata\Service\SocialLogin\SocialClients;
use BEAR\Kata\Service\SocialLogin\SocialProvider;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use Koriym\HttpConstants\StatusCode;

use function array_filter;
use function array_map;
use function array_values;
use function in_array;

/** @property array{member?: Member, linked?: list<SocialProvider>, linkable?: list<SocialProvider>} $body */
#[NoHttpCache]
class Account extends ResourceObject
{
    public function __construct(
        private readonly MemberGuard $guard,
        private readonly MemberIdentityQueryInterface $memberIdentity,
        private readonly SocialClients $clients,
        private readonly MemberSessionInterface $session,
    ) {
    }

    public function onGet(): static
    {
        $this->body = $this->account($this->guard->member());

        return $this;
    }

    /**
     * Adds one more way to log in to the member who is logged in now.
     *
     * @SuppressWarnings("PHPMD.StaticAccess") named constructor
     */
    #[SameOrigin]
    #[CsrfToken]
    public function onPost(SocialProvider $provider): static
    {
        $member = $this->guard->member();
        $account = $this->account($member);
        $client = in_array($provider, $account['linkable'], true) ? $this->clients->get($provider) : null;
        if ($client === null) {
            $this->code = Code::NOT_FOUND;
            $this->body = $account;

            return $this;
        }

        $attempt = LoginAttempt::start($provider, $member->id);
        $state = $this->session->issueState($attempt);
        $this->code = StatusCode::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = $client->authorizationUrl($state, $attempt->codeVerifier);
        $this->body = [];

        return $this;
    }

    /** @return array{member: Member, linked: list<SocialProvider>, linkable: list<SocialProvider>} */
    private function account(Member $member): array
    {
        $linked = array_map(
            static fn (MemberIdentity $identity): SocialProvider => SocialProvider::from($identity->provider),
            $this->memberIdentity->listByMember($member->id),
        );

        return [
            'member' => $member,
            'linked' => $linked,
            'linkable' => array_values(array_filter(
                $this->clients->providers(),
                static fn (SocialProvider $provider): bool => ! in_array($provider, $linked, true),
            )),
        ];
    }
}
