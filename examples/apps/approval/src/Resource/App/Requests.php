<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\Approval\Attribute\RequiredPermission;
use MyVendor\Approval\Query\RequestCommandInterface;
use MyVendor\Approval\Query\RequestQueryInterface;
use MyVendor\Approval\Service\AppResponseInterface;
use MyVendor\Approval\Service\Auth\MemberGuard;
use MyVendor\Approval\Service\ClockInterface;
use MyVendor\Approval\Service\IdGeneratorInterface;
use MyVendor\Approval\Service\Permission\Permission;
use MyVendor\Approval\Service\Timestamp;
use Ray\AuraSqlModule\Pagerfanta\Page;

use function array_map;
use function assert;
use function ceil;
use function count;
use function max;
use function min;

#[Alps('MyRequestList')]
#[NoHttpCache]
class Requests extends ResourceObject
{
    private const int PER_PAGE = 20;

    public function __construct(
        private readonly MemberGuard $guard,
        private readonly RequestQueryInterface $requests,
        private readonly RequestCommandInterface $requestCmd,
        private readonly IdGeneratorInterface $idGenerator,
        private readonly ClockInterface $clock,
        private readonly AppResponseInterface $response,
    ) {
    }

    #[Alps('goMyRequestList')]
    #[RequiredPermission(Permission::Member)]
    #[Link(rel: 'goMyRequestList', href: 'app://self/requests{?page}')]
    #[Link(rel: 'goRequest', href: 'app://self/request{?requestId}')]
    #[Link(rel: 'doCreateRequest', href: 'app://self/requests', method: 'post')]
    #[Link(rel: 'goApprovalInbox', href: 'app://self/inbox')]
    #[JsonSchema(schema: 'requestList.json')]
    public function onGet(int $page = 1): static
    {
        $pages = $this->requests->mine($this->guard->member()->userId, self::PER_PAGE);
        $lastPage = max(1, (int) ceil(count($pages) / self::PER_PAGE));
        $page = min(max(1, $page), $lastPage);
        $current = $pages[$page];
        assert($current instanceof Page);
        /** @var list<array{requestId: string, title: string, status: string, submittedAt: string|null}> $rows */
        $rows = $current->data;
        $this->body = [
            'page' => $page,
            'lastPage' => $lastPage,
            'requests' => array_map(static fn (array $row): array => [
                'requestId' => $row['requestId'],
                'title' => $row['title'],
                'status' => $row['status'],
                'submittedAt' => $row['submittedAt'],
            ], $rows),
        ];

        return $this;
    }

    #[Alps('doCreateRequest')]
    #[RequiredPermission(Permission::Member)]
    #[JsonSchema(schema: 'requestRef.json', params: 'request_create.json')]
    public function onPost(string $title, string $body, int $amount): static
    {
        $requestId = $this->idGenerator->next();
        $this->requestCmd->add($requestId, $this->guard->member()->userId, $title, $body, $amount, new Timestamp($this->clock->now()));
        $this->code = Code::CREATED;
        $this->headers[ResponseHeader::LOCATION] = $this->response->requestLocation($requestId);
        $this->body = ['requestId' => $requestId];

        return $this;
    }
}
