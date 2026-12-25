<?php

declare(strict_types=1);

namespace MyVendor\Approval\Query;

use MyVendor\Approval\Entity\Request;
use MyVendor\Approval\Factory\RequestFactory;
use Ray\MediaQuery\Annotation\DbQuery;
use Ray\MediaQuery\Annotation\Pager;
use Ray\MediaQuery\PagesInterface;

interface RequestQueryInterface
{
    #[DbQuery('request_item', factory: RequestFactory::class)]
    public function item(string $requestId): Request|null;

    /** The applicant's own requests, newest first. */
    #[DbQuery('request_list_by_applicant')]
    #[Pager(perPage: 'perPage')]
    public function listByApplicant(int $applicantId, int $perPage = 20): PagesInterface;

    /** The submitted requests of other people, oldest submission first. */
    #[DbQuery('request_list_pending')]
    #[Pager(perPage: 'perPage')]
    public function listPending(int $approverId, int $perPage = 20): PagesInterface;
}
