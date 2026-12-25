<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;
use MyVendor\Approval\Attribute\RequiredPermission;
use MyVendor\Approval\Query\RequestQueryInterface;
use MyVendor\Approval\Service\Auth\MemberGuard;
use MyVendor\Approval\Service\Permission\Permission;
use Ray\AuraSqlModule\Pagerfanta\Page;

use function array_map;
use function assert;
use function ceil;
use function count;
use function max;
use function min;

#[Alps('ApprovalInbox')]
#[NoHttpCache]
class Inbox extends ResourceObject
{
    private const int PER_PAGE = 20;

    public function __construct(
        private readonly MemberGuard $guard,
        private readonly RequestQueryInterface $request,
    ) {
    }

    #[Alps('goApprovalInbox')]
    #[RequiredPermission(Permission::Approver)]
    #[Link(rel: 'goReview', href: 'app://self/review{?requestId}')]
    #[Link(rel: 'goApprovalInbox', href: 'app://self/inbox{?page}')]
    #[Link(rel: 'goMyRequestList', href: 'app://self/requests')]
    #[JsonSchema(schema: 'approvalInbox.json')]
    public function onGet(int $page = 1): static
    {
        $pages = $this->request->listPending($this->guard->member()->userId, self::PER_PAGE);
        $lastPage = max(1, (int) ceil(count($pages) / self::PER_PAGE));
        $page = min(max(1, $page), $lastPage);
        $current = $pages[$page];
        assert($current instanceof Page);
        /** @var list<array{requestId: string, title: string, applicantName: string, amount: int, submittedAt: string}> $rows */
        $rows = $current->data;
        $this->body = [
            'page' => $page,
            'lastPage' => $lastPage,
            'requests' => array_map(static fn (array $row): array => [
                'requestId' => $row['requestId'],
                'title' => $row['title'],
                'applicantName' => $row['applicantName'],
                'amount' => $row['amount'],
                'submittedAt' => $row['submittedAt'],
            ], $rows),
        ];

        return $this;
    }
}
