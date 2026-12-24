<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;
use MyVendor\Approval\Attribute\RequiredPermission;
use MyVendor\Approval\Entity\Decision;
use MyVendor\Approval\Query\DecisionQueryInterface;
use MyVendor\Approval\Service\AppResponseInterface;
use MyVendor\Approval\Service\Auth\MemberGuard;
use MyVendor\Approval\Service\Permission\Permission;
use MyVendor\Approval\Service\RequestAccessInterface;

use function array_map;

#[Alps('History')]
#[NoHttpCache]
class RequestHistory extends ResourceObject
{
    public function __construct(
        private readonly MemberGuard $guard,
        private readonly RequestAccessInterface $access,
        private readonly DecisionQueryInterface $decisions,
        private readonly AppResponseInterface $response,
    ) {
    }

    #[Alps('goHistory')]
    #[RequiredPermission(Permission::Member)]
    #[Link(rel: 'goRequest', href: 'app://self/request{?requestId}')]
    #[Link(rel: 'goReview', href: 'app://self/review{?requestId}')]
    #[JsonSchema(schema: 'history.json')]
    public function onGet(string $requestId): static
    {
        if ($this->access->viewable($this->guard->member(), $requestId) === null) {
            return $this->response->notFound($this);
        }

        $this->body = [
            'requestId' => $requestId,
            'decisions' => array_map(static fn (Decision $decision): array => [
                'decision' => $decision->decision,
                'approverName' => $decision->approverName,
                'comment' => $decision->comment,
                'decidedAt' => $decision->decidedAt,
            ], $this->decisions->list($requestId)),
        ];

        return $this;
    }
}
