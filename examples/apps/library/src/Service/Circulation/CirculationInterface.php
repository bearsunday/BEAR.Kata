<?php

declare(strict_types=1);

namespace MyVendor\Library\Service\Circulation;

use MyVendor\Library\Entity\Loan;
use MyVendor\Library\Entity\Reservation;

/**
 * Every change of who has a book and who waits for it.
 *
 * Two members of staff may work at the same time: each change waits for the other changes of the same book, then decides on
 * what it reads.
 */
interface CirculationInterface
{
    /**
     * @param int $bookId   An existing book
     * @param int $memberId An existing member
     *
     * @return string|LendRefusal The id of the loan; lending the same book to the same person again gives the loan they have
     */
    public function lend(int $bookId, int $memberId): string|LendRefusal;

    /** Holds the book for the queue. A loan already returned stays as it is. */
    public function giveBack(Loan $loan): void;

    /**
     * @param int $bookId   An existing book
     * @param int $memberId An existing member
     *
     * @return ReserveRefusal|null null when the member is in the queue; one already there keeps the place
     */
    public function reserve(int $bookId, int $memberId): ReserveRefusal|null;

    /** Gives the turn to the next in the queue. */
    public function cancel(Reservation $reservation): void;
}
