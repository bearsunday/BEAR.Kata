<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\Page;

use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;
use MyVendor\Approval\Query\RequestQueryInterface;
use MyVendor\Approval\Service\Auth\Member;
use MyVendor\Approval\Service\Auth\UserInterface;

class Request extends ResourceObject
{
    public function __construct(
        private readonly RequestQueryInterface $requests,
        private readonly UserInterface $user,
    ) {
    }

    /** `mine` tells the template whether the viewer is the applicant, which the request itself does not say. */
    #[Embed(rel: '_self', src: 'app://self/request{?requestId}')]
    public function onGet(string $requestId): static
    {
        $request = $this->requests->item($requestId);
        $this->body += ['mine' => $this->user instanceof Member && $request !== null && $this->user->owns($request->applicantId)];

        return $this;
    }
}
