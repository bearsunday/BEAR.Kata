<?php

declare(strict_types=1);

namespace MyVendor\Library\Rule;

use function array_map;

/** 1 人 3 冊まで、14 日、延滞している人には貸せない */
final class LendingTest extends RuleTestCase
{
    public function testDueDateIsFourteenDaysLaterInJapan(): void
    {
        // 23:59 on January 20 in UTC is January 21 in Japan.
        $this->now = '2027-01-20T23:59:00Z';
        $loan = $this->body(self::STAFF, '/loan', ['loanId' => $this->lent(self::ON_SHELF, self::MAYU)]);

        $this->assertSame('2027-01-21', $loan['lentOn']);
        $this->assertSame('2027-02-04', $loan['dueOn']);
    }

    public function testTheFourthBookIsRefusedUntilOneComesBack(): void
    {
        foreach ([13, 14, 15] as $bookId) {
            $this->lent($bookId, self::MAYU);
        }

        $this->assertRefused('この人は 3 冊借りているので、貸せません', $this->lend(16, self::MAYU));
        $this->giveBack($this->loanId($this->lend(13, self::MAYU)));
        $this->lent(16, self::MAYU);
    }

    public function testTheDueDateItselfIsNotOverdue(): void
    {
        $this->giveBack($this->seededLoan(4));
        $this->lent(self::ON_SHELF, self::THREE_LOANS);
        $this->goTo('2027-01-21');
        $this->giveBack($this->seededLoan(5));

        $this->assertRefused('この人は延滞している本があるので、貸せません', $this->lend(13, self::THREE_LOANS));
    }

    public function testReturningTheOverdueBookIsEnoughToBorrowAgain(): void
    {
        $this->assertRefused('この人は延滞している本があるので、貸せません', $this->lend(self::ON_SHELF, self::OVERDUE));
        $this->giveBack($this->seededLoan(6));
        $this->lent(self::ON_SHELF, self::OVERDUE);
    }

    public function testLendingAgainToTheSamePersonKeepsTheLoanAndItsDueDate(): void
    {
        $loanId = $this->lent(self::ON_SHELF, self::MAYU);
        $this->goTo('2027-01-22');

        $this->assertSame($loanId, $this->lent(self::ON_SHELF, self::MAYU));
        $this->assertSame('2027-02-03', $this->body(self::STAFF, '/loan', ['loanId' => $loanId])['dueOn']);
    }

    public function testABookOnLoanIsRefused(): void
    {
        $this->assertRefused('この本は貸出中です', $this->lend(self::ON_LOAN, self::MAYU));
    }

    public function testUnknownBookAndMemberAreNotFound(): void
    {
        $this->assertRefused('その本は見つかりません', $this->lend(999, self::MAYU), 404);
        $this->assertRefused('その利用者は見つかりません', $this->lend(self::ON_SHELF, 999), 404);
        $this->assertRefused('その貸出は見つかりません', $this->giveBack('no-such-loan'), 404);
    }

    public function testTheOtherCopyOfATitleIsLentOnItsOwn(): void
    {
        $this->lent(self::ON_SHELF, self::MAYU);

        $this->assertSame('onLoan', $this->body(self::MAYU, '/book', ['bookId' => 2])['availability']);
        $this->giveBack($this->seededLoan(1));
        $this->assertSame('available', $this->body(self::MAYU, '/book', ['bookId' => 2])['availability']);
        $this->assertSame('onLoan', $this->body(self::MAYU, '/book', ['bookId' => 1])['availability']);
    }

    public function testStaffBorrowToo(): void
    {
        $this->lent(self::ON_SHELF, self::STAFF);

        $this->assertCount(1, $this->body(self::STAFF, '/my-shelf')['loans']);
    }

    public function testOverdueListStartsTheDayAfterTheDueDateLongestFirst(): void
    {
        $this->goTo('2027-01-21');
        /** @var list<array{memberId: int, daysOverdue: int}> $loans */
        $loans = $this->body(self::STAFF, '/overdue-loans')['loans'];

        $this->assertSame([[1004, 16], [1006, 2], [1003, 1]], array_map(static fn (array $l): array => [$l['memberId'], $l['daysOverdue']], $loans));
    }
}
