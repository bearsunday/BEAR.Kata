<?php

declare(strict_types=1);

namespace MyVendor\Library\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;
use MyVendor\Library\Attribute\RequiredPermission;
use MyVendor\Library\Query\BookQueryInterface;
use MyVendor\Library\Query\LoanQueryInterface;
use MyVendor\Library\Query\ReservationQueryInterface;
use MyVendor\Library\Service\AppResponseInterface;
use MyVendor\Library\Service\Circulation\JapanCalendarInterface;
use MyVendor\Library\Service\Permission\Permission;

#[Alps('CounterBook')]
#[NoHttpCache]
class CounterBook extends ResourceObject
{
    public function __construct(
        private readonly BookQueryInterface $book,
        private readonly LoanQueryInterface $loan,
        private readonly ReservationQueryInterface $reservation,
        private readonly JapanCalendarInterface $calendar,
        private readonly AppResponseInterface $response,
    ) {
    }

    /** `loan` is who has the book; `hold` is who it is held for. At most one of them is there. */
    #[Alps('goCounterBook')]
    #[RequiredPermission(Permission::Staff)]
    #[Link(rel: 'doLendBook', href: 'app://self/book-lend{?bookId}', method: 'put')]
    #[Link(rel: 'doReturnBook', href: 'app://self/loan-return{?loanId}', method: 'put')]
    #[Link(rel: 'goLoan', href: 'app://self/loan{?loanId}')]
    #[Link(rel: 'goCounter', href: 'app://self/counter')]
    #[JsonSchema(schema: 'counterBook.json')]
    public function onGet(int $bookId): static
    {
        $today = $this->calendar->today();
        $book = $this->book->item($bookId, $today);
        if ($book === null) {
            return $this->response->bookNotFound($this);
        }

        $loan = $this->loan->byBook($bookId);
        $first = $this->reservation->listByBook($bookId, $today)[0] ?? null;
        $holdUntil = $first?->heldUntil($today);
        $this->body = [
            'bookId' => $book->bookId,
            'title' => $book->title,
            'author' => $book->author,
            'availability' => $book->availability()->value,
            'waitingCount' => $book->waitingCount,
            'loan' => $loan === null ? null : [
                'loanId' => $loan->loanId,
                'memberId' => $loan->memberId,
                'memberName' => $loan->memberName,
                'lentOn' => $loan->lentOn,
                'dueOn' => $loan->dueOn,
                'overdue' => $loan->isOverdue($today),
            ],
            'hold' => $first === null || $holdUntil === null ? null : [
                'memberId' => $first->memberId,
                'memberName' => $first->memberName,
                'holdUntil' => $holdUntil,
            ],
        ];

        return $this;
    }
}
