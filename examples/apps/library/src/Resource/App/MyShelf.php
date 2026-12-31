<?php

declare(strict_types=1);

namespace MyVendor\Library\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;
use MyVendor\Library\Attribute\RequiredPermission;
use MyVendor\Library\Entity\Loan as LoanEntity;
use MyVendor\Library\Entity\Reservation;
use MyVendor\Library\Query\LoanQueryInterface;
use MyVendor\Library\Query\ReservationQueryInterface;
use MyVendor\Library\Service\Auth\UserGuard;
use MyVendor\Library\Service\Circulation\JapanCalendarInterface;
use MyVendor\Library\Service\Permission\Permission;

use function array_map;
use function array_values;

#[Alps('MyShelf')]
#[NoHttpCache]
class MyShelf extends ResourceObject
{
    public function __construct(
        private readonly UserGuard $guard,
        private readonly LoanQueryInterface $loan,
        private readonly ReservationQueryInterface $reservation,
        private readonly JapanCalendarInterface $calendar,
    ) {
    }

    #[Alps('goMyShelf')]
    #[RequiredPermission(Permission::Resident)]
    #[Link(rel: 'doCancelReservation', href: 'app://self/reservation-cancel{?reservationId}', method: 'delete')]
    #[Link(rel: 'goBook', href: 'app://self/book{?bookId}')]
    #[Link(rel: 'goBookList', href: 'app://self/books')]
    #[JsonSchema(schema: 'myShelf.json')]
    public function onGet(): static
    {
        $memberId = $this->guard->user()->memberId;
        $today = $this->calendar->today();
        $this->body = [
            'loans' => array_map(static fn (LoanEntity $loan): array => [
                'bookId' => $loan->bookId,
                'title' => $loan->title,
                'author' => $loan->author,
                'dueOn' => $loan->dueOn,
                'overdue' => $loan->isOverdue($today),
            ], array_values($this->loan->listByMember($memberId))),
            'reservations' => array_map(static fn (Reservation $reservation): array => [
                'reservationId' => $reservation->reservationId,
                'bookId' => $reservation->bookId,
                'title' => $reservation->title,
                'author' => $reservation->author,
                'position' => $reservation->position,
                'holdUntil' => $reservation->heldUntil($today),
            ], array_values($this->reservation->listByMember($memberId, $today))),
        ];

        return $this;
    }
}
