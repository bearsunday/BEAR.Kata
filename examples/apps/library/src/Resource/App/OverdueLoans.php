<?php

declare(strict_types=1);

namespace MyVendor\Library\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;
use MyVendor\Library\Attribute\RequiredPermission;
use MyVendor\Library\Entity\OverdueLoan;
use MyVendor\Library\Query\LoanQueryInterface;
use MyVendor\Library\Service\Circulation\JapanCalendarInterface;
use MyVendor\Library\Service\Permission\Permission;

use function array_map;
use function array_values;

#[Alps('OverdueLoanList')]
#[NoHttpCache]
class OverdueLoans extends ResourceObject
{
    public function __construct(
        private readonly LoanQueryInterface $loan,
        private readonly JapanCalendarInterface $calendar,
    ) {
    }

    #[Alps('goOverdueLoanList')]
    #[RequiredPermission(Permission::Staff)]
    #[Link(rel: 'goCounterBook', href: 'app://self/counter-book{?bookId}')]
    #[Link(rel: 'goCounter', href: 'app://self/counter')]
    #[JsonSchema(schema: 'overdueLoanList.json')]
    public function onGet(): static
    {
        $today = $this->calendar->today();
        $this->body = [
            'loans' => array_map(fn (OverdueLoan $loan): array => [
                'loanId' => $loan->loanId,
                'bookId' => $loan->bookId,
                'title' => $loan->title,
                'memberId' => $loan->memberId,
                'memberName' => $loan->memberName,
                'phone' => $loan->phone,
                'dueOn' => $loan->dueOn,
                'daysOverdue' => $this->calendar->daysBetween($loan->dueOn, $today),
            ], array_values($this->loan->listOverdue($today))),
        ];

        return $this;
    }
}
