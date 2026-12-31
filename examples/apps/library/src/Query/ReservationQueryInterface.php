<?php

declare(strict_types=1);

namespace MyVendor\Library\Query;

use MyVendor\Library\Entity\Reservation;
use Ray\MediaQuery\Annotation\DbQuery;

/** Only live reservations: one whose days to borrow the book are over is as good as gone. */
interface ReservationQueryInterface
{
    #[DbQuery('reservation_item')]
    public function item(string $reservationId, string $today): Reservation|null;

    #[DbQuery('reservation_by_book_member')]
    public function byBookMember(int $bookId, int $memberId, string $today): Reservation|null;

    /** @return array<Reservation> The queue for the book, the next to borrow first */
    #[DbQuery('reservation_list_by_book')]
    public function listByBook(int $bookId, string $today): array;

    /** @return array<Reservation> In the order they were made */
    #[DbQuery('reservation_list_by_member')]
    public function listByMember(int $memberId, string $today): array;

    /** @return array<Reservation> Those whose turn it is today, nearest end first */
    #[DbQuery('reservation_list_held')]
    public function listHeld(string $today): array;
}
