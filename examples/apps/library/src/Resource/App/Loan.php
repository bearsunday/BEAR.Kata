<?php

declare(strict_types=1);

namespace MyVendor\Library\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;
use MyVendor\Library\Attribute\RequiredPermission;
use MyVendor\Library\Query\LoanQueryInterface;
use MyVendor\Library\Query\ReservationQueryInterface;
use MyVendor\Library\Service\AppResponseInterface;
use MyVendor\Library\Service\Circulation\JapanCalendarInterface;
use MyVendor\Library\Service\Permission\Permission;

#[Alps('Loan')]
#[NoHttpCache]
class Loan extends ResourceObject
{
    public function __construct(
        private readonly LoanQueryInterface $loan,
        private readonly ReservationQueryInterface $reservation,
        private readonly JapanCalendarInterface $calendar,
        private readonly AppResponseInterface $response,
    ) {
    }

    /** `hold` is the person to hold the book for now that it is back. */
    #[Alps('goLoan')]
    #[RequiredPermission(Permission::Staff)]
    #[Link(rel: 'doReturnBook', href: 'app://self/loan-return{?loanId}', method: 'put')]
    #[Link(rel: 'goCounterBook', href: 'app://self/counter-book{?bookId}')]
    #[Link(rel: 'goCounter', href: 'app://self/counter')]
    #[JsonSchema(schema: 'loan.json')]
    public function onGet(string $loanId): static
    {
        $loan = $this->loan->item($loanId);
        if ($loan === null) {
            return $this->response->loanNotFound($this);
        }

        $this->body = [
            'loanId' => $loan->loanId,
            'bookId' => $loan->bookId,
            'title' => $loan->title,
            'author' => $loan->author,
            'memberId' => $loan->memberId,
            'memberName' => $loan->memberName,
            'lentOn' => $loan->lentOn,
            'dueOn' => $loan->dueOn,
            'returnedOn' => $loan->returnedOn,
            'hold' => $loan->returnedOn === null ? null : $this->hold($loan->bookId),
        ];

        return $this;
    }

    /** @return array{memberId: int, memberName: string, holdUntil: string}|null */
    private function hold(int $bookId): array|null
    {
        $today = $this->calendar->today();
        $first = $this->reservation->listByBook($bookId, $today)[0] ?? null;
        $holdUntil = $first?->heldUntil($today);

        return $first === null || $holdUntil === null
            ? null
            : ['memberId' => $first->memberId, 'memberName' => $first->memberName, 'holdUntil' => $holdUntil];
    }
}
