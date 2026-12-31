<?php

declare(strict_types=1);

namespace MyVendor\Library\Entity;

/** A place in the queue for one book. While the book is on the shelf, every place has its days (`Y-m-d` in Japan) to borrow it. */
final readonly class Reservation
{
    public function __construct(
        public string $reservationId,
        public int $bookId,
        public string $title,
        public string $author,
        public int $memberId,
        public string $memberName,
        public int $position,
        public string|null $holdFrom,
        public string|null $holdUntil,
    ) {
    }

    /** The last day the book is held for this person, or null while it is not their turn. */
    public function heldUntil(string $today): string|null
    {
        return $this->holdFrom !== null && $this->holdFrom <= $today ? $this->holdUntil : null;
    }
}
