<?php

declare(strict_types=1);

namespace MyVendor\Library\Rule;

/** 予約の順番と、返却から 7 日の取り置き */
final class HoldTest extends RuleTestCase
{
    public function testReturnHoldsTheBookForTheFirstInTheQueue(): void
    {
        $ro = $this->giveBack($this->seededLoan(2));

        $this->assertSame(303, $ro->code);
        $loan = $this->body(self::STAFF, '/loan', ['loanId' => $this->seededLoan(2)]);
        $this->assertSame(self::TODAY, $loan['returnedOn']);
        $this->assertSame(['memberId' => self::HANAKO, 'memberName' => '山田花子', 'holdUntil' => '2027-01-27'], $loan['hold']);
        $this->assertRefused('この本はほかの人に取り置き中です', $this->lend(self::ON_LOAN_WITH_QUEUE, self::MISAKI));
        $this->assertRefused('この本はほかの人に取り置き中です', $this->lend(self::ON_LOAN_WITH_QUEUE, self::MAYU));
    }

    public function testTheTurnPassesTheDayAfterTheSeventh(): void
    {
        $this->giveBack($this->seededLoan(2));
        $this->goTo('2027-01-27');
        $this->assertSame(self::HANAKO, $this->hold(self::ON_LOAN_WITH_QUEUE)['memberId'] ?? null);

        $this->goTo('2027-01-28');
        $this->assertSame(['memberId' => self::MISAKI, 'memberName' => '伊藤美咲', 'holdUntil' => '2027-02-04'], $this->hold(self::ON_LOAN_WITH_QUEUE));
        $this->assertRefused('この本はほかの人に取り置き中です', $this->lend(self::ON_LOAN_WITH_QUEUE, self::HANAKO));
        $this->assertNull($this->body(self::HANAKO, '/book', ['bookId' => self::ON_LOAN_WITH_QUEUE])['position']);
    }

    public function testWhenEveryTurnIsOverAnyoneMayBorrow(): void
    {
        $this->giveBack($this->seededLoan(2));
        $this->goTo('2027-02-05');

        $this->assertNull($this->hold(self::ON_LOAN_WITH_QUEUE));
        $this->assertSame('available', $this->body(self::MAYU, '/book', ['bookId' => self::ON_LOAN_WITH_QUEUE])['availability']);
        $this->lent(self::ON_LOAN_WITH_QUEUE, self::MAYU);
    }

    public function testBorrowingOnTheSeventhDayUsesUpTheReservation(): void
    {
        $this->giveBack($this->seededLoan(2));
        $this->goTo('2027-01-27');
        $loanId = $this->lent(self::ON_LOAN_WITH_QUEUE, self::HANAKO);

        $book = $this->body(self::HANAKO, '/book', ['bookId' => self::ON_LOAN_WITH_QUEUE]);
        $this->assertSame([null, 1, true], [$book['position'], $book['waitingCount'], $book['borrowedByMe']]);

        // The other person keeps waiting however long the loan is, and has seven days from its return.
        $this->goTo('2027-03-01');
        $this->giveBack($loanId);
        $this->assertSame(['memberId' => self::MISAKI, 'memberName' => '伊藤美咲', 'holdUntil' => '2027-03-08'], $this->hold(self::ON_LOAN_WITH_QUEUE));
    }

    public function testCancellingTheTurnGivesItToTheNextFromThatDay(): void
    {
        $ro = $this->cancel($this->seededReservation(3), self::HANAKO);

        $this->assertSame([303, '/my-shelf'], [$ro->code, $ro->headers['Location']]);
        $this->assertSame(['memberId' => self::MISAKI, 'memberName' => '伊藤美咲', 'holdUntil' => '2027-01-27'], $this->hold(self::HELD));
    }

    public function testCancellingALaterPlaceLeavesTheTurnAsItIs(): void
    {
        $this->reserve(self::HELD, self::MAYU);
        $this->cancel($this->seededReservation(4), self::MISAKI);

        $this->assertSame(['memberId' => self::HANAKO, 'memberName' => '山田花子', 'holdUntil' => '2027-01-25'], $this->hold(self::HELD));
        $this->goTo('2027-01-26');
        $this->assertSame(['memberId' => self::MAYU, 'memberName' => '渡辺真由', 'holdUntil' => '2027-02-02'], $this->hold(self::HELD));
    }

    public function testReservingAHeldBookJoinsTheEndOfTheQueue(): void
    {
        $this->reserve(self::HELD, self::MAYU);

        $this->assertSame(3, $this->body(self::MAYU, '/book', ['bookId' => self::HELD])['position']);
        $this->goTo('2027-02-03');
        $this->assertSame(['memberId' => self::MAYU, 'memberName' => '渡辺真由', 'holdUntil' => '2027-02-10'], $this->hold(self::HELD));
    }

    public function testCancellingTwiceAndCancellingForSomeoneElseChangeNothing(): void
    {
        $this->assertSame(303, $this->cancel($this->seededReservation(1), self::MISAKI)->code);
        $this->assertSame(2, $this->body(self::MAYU, '/book', ['bookId' => self::ON_LOAN_WITH_QUEUE])['waitingCount']);

        $this->cancel($this->seededReservation(1), self::HANAKO);
        $this->assertSame(303, $this->cancel($this->seededReservation(1), self::HANAKO)->code);
        $this->assertSame(1, $this->body(self::MAYU, '/book', ['bookId' => self::ON_LOAN_WITH_QUEUE])['waitingCount']);
        $this->assertSame(1, $this->body(self::MISAKI, '/book', ['bookId' => self::ON_LOAN_WITH_QUEUE])['position']);
    }

    public function testReturningTwiceKeepsTheFirstReturnAndTheNextLoan(): void
    {
        $this->giveBack($this->seededLoan(2));
        $this->goTo('2027-01-23');
        $next = $this->lent(self::ON_LOAN_WITH_QUEUE, self::HANAKO);
        $this->assertSame(303, $this->giveBack($this->seededLoan(2))->code);

        $first = $this->body(self::STAFF, '/loan', ['loanId' => $this->seededLoan(2)]);
        $this->assertSame([self::TODAY, null], [$first['returnedOn'], $first['hold']]);
        $this->assertNull($this->body(self::STAFF, '/loan', ['loanId' => $next])['returnedOn']);
    }

    public function testReservingAgainKeepsThePlace(): void
    {
        $this->assertSame(303, $this->reserve(self::ON_LOAN_WITH_QUEUE, self::HANAKO)->code);

        $book = $this->body(self::HANAKO, '/book', ['bookId' => self::ON_LOAN_WITH_QUEUE]);
        $this->assertSame([1, 2], [$book['position'], $book['waitingCount']]);
    }

    public function testAfterTheTurnIsOverOneReservesAgainAtTheEnd(): void
    {
        // 1006 had the turn until January 17; now it is 1005's.
        $this->assertSame(303, $this->reserve(5, self::MISAKI)->code);

        $this->assertSame(2, $this->body(self::MISAKI, '/book', ['bookId' => 5])['position']);
    }

    public function testABookThatCanBeBorrowedNowIsNotReserved(): void
    {
        $this->assertRefused('この本は今借りられるので、予約は要りません', $this->reserve(self::ON_SHELF, self::HANAKO));
        // The only reservation of this book is over.
        $this->assertRefused('この本は今借りられるので、予約は要りません', $this->reserve(6, self::HANAKO));
        $this->assertRefused('この本はあなたが借りています', $this->reserve(12, self::HANAKO));
    }

    public function testThePersonWhoseTurnItIsStillNeedsToMeetTheRules(): void
    {
        $this->reserve(self::ON_LOAN, self::OVERDUE);
        $this->giveBack($this->seededLoan(1));

        $this->assertRefused('この人は延滞している本があるので、貸せません', $this->lend(self::ON_LOAN, self::OVERDUE));
        $this->assertSame(self::OVERDUE, $this->hold(self::ON_LOAN)['memberId'] ?? null);
    }

    public function testTheTurnPassesAtMidnightInJapan(): void
    {
        $this->giveBack($this->seededLoan(2));
        $this->now = '2027-01-27T14:59:59Z';
        $this->assertSame(self::HANAKO, $this->hold(self::ON_LOAN_WITH_QUEUE)['memberId'] ?? null);
        $this->now = '2027-01-27T15:00:00Z';
        $this->assertSame(self::MISAKI, $this->hold(self::ON_LOAN_WITH_QUEUE)['memberId'] ?? null);
    }
}
