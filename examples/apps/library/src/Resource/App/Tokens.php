<?php

declare(strict_types=1);

namespace MyVendor\Library\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\Library\Attribute\RequiredPermission;
use MyVendor\Library\Service\Auth\AccessTokenInterface;
use MyVendor\Library\Service\Auth\SignInInterface;
use MyVendor\Library\Service\Auth\SignInRefusal;
use MyVendor\Library\Service\Permission\Permission;
use SensitiveParameter;

/** Signing in to the API. Not in the ALPS profile, like the login pages: no story is about signing in. */
#[NoHttpCache]
class Tokens extends ResourceObject
{
    private const int TOO_MANY_REQUESTS = 429;

    public function __construct(
        private readonly SignInInterface $signIn,
        private readonly AccessTokenInterface $accessToken,
    ) {
    }

    /** The answer is the only place the token is shown. Send it as `Authorization: Bearer <token>`. */
    #[RequiredPermission(Permission::Anyone)]
    #[JsonSchema(schema: 'tokenRef.json', params: 'token_create.json')]
    public function onPost(
        int $memberId,
        #[SensitiveParameter]
        string $password,
    ): static {
        unset($this->uri->query['password']); // HAL repeats the query of the request in the self link
        $verified = $this->signIn->verify($memberId, $password);
        if ($verified instanceof SignInRefusal) {
            $this->code = $verified === SignInRefusal::TooMany ? self::TOO_MANY_REQUESTS : Code::UNAUTHORIZED;
            $this->body = ['message' => $verified->inWords()];

            return $this;
        }

        $this->code = Code::CREATED;
        $this->headers[ResponseHeader::CACHE_CONTROL] = 'no-store';
        $this->body = $this->accessToken->issue($verified);

        return $this;
    }

    /** Ends the token the request came with. */
    #[RequiredPermission(Permission::Resident)]
    public function onDelete(): static
    {
        $this->accessToken->revoke();
        $this->code = Code::NO_CONTENT;
        $this->body = [];

        return $this;
    }
}
