<?php

declare(strict_types=1);

namespace MyVendor\Library\Service\Circulation;

use DateTimeInterface;
use MyVendor\Library\Entity\Loan;
use MyVendor\Library\Entity\Reservation;
use MyVendor\Library\Query\BookCommandInterface;
use MyVendor\Library\Query\LoanCommandInterface;
use MyVendor\Library\Query\LoanQueryInterface;
use MyVendor\Library\Query\MemberCommandInterface;
use MyVendor\Library\Query\ReservationCommandInterface;
use MyVendor\Library\Query\ReservationQueryInterface;
use MyVendor\Library\Service\IdGeneratorInterface;
use MyVendor\Library\Service\Timestamp;
use Override;
use Ray\AuraSqlModule\Annotation\Transactional;

use function count;

/**
 * The first statement of every transaction is a write that locks the book, so that what is read after it stays true until the
 * commit (SQLite locks the whole database).
 *
 * Not final: #[Transactional] is woven into a subclass.
 */
class Circulation implements CirculationInterface
{
    private const int LOAN_LIMIT = 3;
    private const int LOAN_DAYS = 14;
    private const int HOLD_DAYS = 7;

    public function __construct(
        private readonly BookCommandInterface $bookCmd,
        private readonly MemberCommandInterface $memberCmd,
        private readonly LoanQueryInterface $loan,
        private readonly LoanCommandInterface $loanCmd,
        private readonly ReservationQueryInterface $reservation,
        private readonly ReservationCommandInterface $reservationCmd,
        private readonly IdGeneratorInterface $idGenerator,
        private readonly JapanCalendarInterface $calendar,
        private readonly DateTimeInterface $now,
    ) {
    }

    #[Override]
    #[Transactional]
    public function lend(int $bookId, int $memberId): string|LendRefusal
    {
        $this->bookCmd->lock($bookId);
        // The limit counts the loans of other books too.
        $this->memberCmd->lock($memberId);
        $today = $this->calendar->today();
        $open = $this->loan->byBook($bookId);
        if ($open !== null) {
            return $open->memberId === $memberId ? $open->loanId : LendRefusal::OnLoan;
        }

        $this->reservationCmd->purgeExpired($bookId, $today);
        $first = $this->reservation->listByBook($bookId, $today)[0] ?? null;
        $refusal = $first !== null && $first->memberId !== $memberId ? LendRefusal::HeldForOther : $this->refusalFor($memberId, $today);
        if ($refusal !== null) {
            return $refusal;
        }

        $loanId = $this->idGenerator->next();
        $this->loanCmd->add($loanId, $bookId, $memberId, $today, $this->calendar->after($today, self::LOAN_DAYS));
        if ($first !== null) {
            $this->reservationCmd->delete($first->reservationId);
            $this->reservationCmd->releaseByBook($bookId);
        }

        return $loanId;
    }

    #[Override]
    #[Transactional]
    public function giveBack(Loan $loan): void
    {
        $this->bookCmd->lock($loan->bookId);
        if (! $this->loanCmd->return($loan->loanId, $this->calendar->today())->isAffected()) {
            return;
        }

        $this->arrangeHolds($loan->bookId);
    }

    #[Override]
    #[Transactional]
    public function reserve(int $bookId, int $memberId): ReserveRefusal|null
    {
        $this->bookCmd->lock($bookId);
        $today = $this->calendar->today();
        $this->reservationCmd->purgeExpired($bookId, $today);
        if ($this->reservation->byBookMember($bookId, $memberId, $today) !== null) {
            return null;
        }

        $open = $this->loan->byBook($bookId);
        if ($open?->memberId === $memberId) {
            return ReserveRefusal::OwnLoan;
        }

        if ($open === null && $this->reservation->listByBook($bookId, $today) === []) {
            return ReserveRefusal::Available;
        }

        $this->reservationCmd->add($this->idGenerator->next(), $bookId, $memberId, new Timestamp($this->now));
        if ($open === null) {
            $this->arrangeHolds($bookId);
        }

        return null;
    }

    #[Override]
    #[Transactional]
    public function cancel(Reservation $reservation): void
    {
        $this->bookCmd->lock($reservation->bookId);
        if (! $this->reservationCmd->delete($reservation->reservationId)->isAffected() || $this->loan->byBook($reservation->bookId) !== null) {
            return;
        }

        $this->arrangeHolds($reservation->bookId);
    }

    private function refusalFor(int $memberId, string $today): LendRefusal|null
    {
        $loans = $this->loan->listByMember($memberId);
        foreach ($loans as $loan) {
            if ($loan->isOverdue($today)) {
                return LendRefusal::Overdue;
            }
        }

        return count($loans) >= self::LOAN_LIMIT ? LendRefusal::LimitReached : null;
    }

    /**
     * Gives everyone in the queue their days, one after another from today, for a book on the shelf.
     *
     * The days are written ahead, so the turn passes to the next person at midnight without a batch. Days already given stay
     * unless someone ahead has left.
     */
    private function arrangeHolds(int $bookId): void
    {
        $from = $this->calendar->today();
        foreach ($this->reservation->listByBook($bookId, $from) as $reservation) {
            $until = $reservation->holdUntil;
            if ($until === null || $reservation->holdFrom > $from) {
                $until = $this->calendar->after($from, self::HOLD_DAYS);
                $this->reservationCmd->hold($reservation->reservationId, $from, $until);
            }

            $from = $this->calendar->after($until, 1);
        }
    }
}
