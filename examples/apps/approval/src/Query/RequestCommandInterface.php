<?php

declare(strict_types=1);

namespace MyVendor\Approval\Query;

use MyVendor\Approval\Service\Timestamp;
use Ray\MediaQuery\Annotation\DbQuery;
use Ray\MediaQuery\Result\AffectedRows;

interface RequestCommandInterface
{
    #[DbQuery('request_add')]
    public function add(string $requestId, int $applicantId, string $title, string $body, int $amount, Timestamp $createdAt): void;

    /** Affects no row unless the request is a draft or returned. A null argument keeps the value. */
    #[DbQuery('request_update')]
    public function update(string $requestId, string|null $title, string|null $body, int|null $amount): AffectedRows;

    /** Affects no row unless the request is a draft. */
    #[DbQuery('request_delete')]
    public function delete(string $requestId): AffectedRows;

    /** Affects no row unless the request is a draft or returned. */
    #[DbQuery('request_submit')]
    public function submit(string $requestId, Timestamp $submittedAt): AffectedRows;

    /** Affects no row unless the request is submitted or returned. */
    #[DbQuery('request_withdraw')]
    public function withdraw(string $requestId): AffectedRows;

    /** Affects no row unless the request is submitted with this `submittedAt` and is not the approver's own. */
    #[DbQuery('request_decide')]
    public function decide(string $requestId, string $status, string $submittedAt, int $approverId): AffectedRows;
}
