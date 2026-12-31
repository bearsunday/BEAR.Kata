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
use MyVendor\Library\Service\Auth\UserGuard;
use MyVendor\Library\Service\Circulation\JapanCalendarInterface;
use MyVendor\Library\Service\Permission\Permission;

#[Alps('Book')]
#[NoHttpCache]
class Book extends ResourceObject
{
    public function __construct(
        private readonly UserGuard $guard,
        private readonly BookQueryInterface $book,
        private readonly LoanQueryInterface $loan,
        private readonly ReservationQueryInterface $reservation,
        private readonly JapanCalendarInterface $calendar,
        private readonly AppResponseInterface $response,
    ) {
    }

    /** Never says who has the book or who waits, only whether it is the person asking. */
    #[Alps('goBook')]
    #[RequiredPermission(Permission::Resident)]
    #[Link(rel: 'doReserveBook', href: 'app://self/book-reserve{?bookId}', method: 'put')]
    #[Link(rel: 'goMyShelf', href: 'app://self/my-shelf')]
    #[Link(rel: 'goBookList', href: 'app://self/books')]
    #[JsonSchema(schema: 'book.json')]
    public function onGet(int $bookId): static
    {
        $today = $this->calendar->today();
        $book = $this->book->item($bookId, $today);
        if ($book === null) {
            return $this->response->bookNotFound($this);
        }

        $memberId = $this->guard->user()->memberId;
        $mine = $this->reservation->byBookMember($bookId, $memberId, $today);
        $this->body = [
            'bookId' => $book->bookId,
            'title' => $book->title,
            'author' => $book->author,
            'availability' => $book->availability()->value,
            'dueOn' => $book->dueOn,
            'overdue' => $book->isOverdue($today),
            'waitingCount' => $book->waitingCount,
            'borrowedByMe' => $this->loan->byBook($bookId)?->memberId === $memberId,
            'position' => $mine?->position,
            'holdUntil' => $mine?->heldUntil($today),
        ];

        return $this;
    }
}
