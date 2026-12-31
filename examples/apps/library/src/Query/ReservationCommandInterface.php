<?php

declare(strict_types=1);

namespace MyVendor\Library\Query;

use MyVendor\Library\Service\Timestamp;
use Ray\MediaQuery\Annotation\DbQuery;
use Ray\MediaQuery\Result\AffectedRows;

interface ReservationCommandInterface
{
    /** At the end of the queue for the book. */
    #[DbQuery('reservation_add')]
    public function add(string $reservationId, int $bookId, int $memberId, Timestamp $reservedAt): void;

    #[DbQuery('reservation_delete')]
    public function delete(string $reservationId): AffectedRows;

    #[DbQuery('reservation_hold')]
    public function hold(string $reservationId, string $holdFrom, string $holdUntil): void;

    /** Takes the days away from everyone in the queue: the book is on loan again. */
    #[DbQuery('reservation_release_by_book')]
    public function releaseByBook(int $bookId): void;

    #[DbQuery('reservation_purge_expired')]
    public function purgeExpired(int $bookId, string $today): void;
}
