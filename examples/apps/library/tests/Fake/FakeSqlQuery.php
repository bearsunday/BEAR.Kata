<?php

declare(strict_types=1);

namespace MyVendor\Library\Fake;

use LogicException;
use MyVendor\Library\Entity\Book;
use MyVendor\Library\Entity\Loan;
use MyVendor\Library\Entity\Member;
use MyVendor\Library\Entity\OverdueLoan;
use MyVendor\Library\Entity\Reservation;
use Override;
use PDOException;
use Ray\MediaQuery\FetchInterface;
use Ray\MediaQuery\PagesInterface;
use Ray\MediaQuery\Result\AffectedRows;
use Ray\MediaQuery\Result\PostQueryInterface;
use Ray\MediaQuery\SqlQueryInterface;
use Ray\MediaQuery\ToScalarInterface;

use function array_column;
use function array_filter;
use function array_map;
use function array_values;
use function count;
use function dirname;
use function file;
use function file_get_contents;
use function is_file;
use function json_decode;
use function max;
use function mb_strtolower;
use function sprintf;
use function str_contains;
use function str_replace;
use function usort;

use const FILE_IGNORE_NEW_LINES;
use const FILE_SKIP_EMPTY_LINES;
use const JSON_THROW_ON_ERROR;

/**
 * var/fake/*.jsonl as in-memory tables, answering each SQL id of var/db/sql.
 *
 * @psalm-type Row = array<string, mixed>
 */
final class FakeSqlQuery implements SqlQueryInterface
{
    /** @var list<Row> */
    private array $books;

    /** @var list<Row> */
    private array $members;

    /** @var list<Row> */
    private array $loans;

    /** @var list<Row> */
    private array $reservations;

    /** @var list<Row> */
    private array $tokens = [];

    /** @var list<Row> */
    private array $attempts = [];

    public function __construct()
    {
        $this->books = $this->load('book.jsonl');
        $this->members = $this->load('member.jsonl');
        $this->loans = $this->load('loan.jsonl');
        $this->reservations = $this->load('reservation.jsonl');
    }

    /** {@inheritDoc} */
    #[Override]
    public function getRow(string $sqlId, array $values = [], FetchInterface|null $fetch = null): object|null
    {
        $v = $this->scalars($values);
        $open = ['returned_on' => null];

        return match ($sqlId) {
            'book_item' => $this->book($v['bookId'], $v['today']),
            'member_item' => $this->member($v['memberId']),
            'loan_item' => $this->loans(['id' => $v['loanId']])[0] ?? null,
            'loan_by_book' => $this->loans(['book_id' => $v['bookId']] + $open)[0] ?? null,
            'reservation_item' => $this->reservations(['id' => $v['reservationId']], $v['today'])[0] ?? null,
            'reservation_by_book_member' => $this->reservations(['book_id' => $v['bookId'], 'member_id' => $v['memberId']], $v['today'])[0] ?? null,
            'token_by_token_hash' => $this->member(array_column(array_filter(
                $this->where($this->tokens, ['token_hash' => $v['tokenHash']]),
                static fn (array $t): bool => $t['expires_at'] > $v['now'],
            ), 'member_id')[0] ?? 0),
            default => $this->written($sqlId, $v),
        };
    }

    /** {@inheritDoc} */
    #[Override]
    public function getRowList(string $sqlId, array $values = [], FetchInterface|null $fetch = null): array
    {
        $v = $this->scalars($values);

        return match ($sqlId) {
            'loan_list_by_member' => $this->loans(['member_id' => $v['memberId'], 'returned_on' => null]),
            'loan_list_overdue' => array_map(
                fn (Loan $l): OverdueLoan => new OverdueLoan($l->loanId, $l->bookId, $l->title, $l->memberId, $l->memberName, $this->where($this->members, ['id' => $l->memberId])[0]['phone'], $l->dueOn),
                array_values(array_filter($this->loans(['returned_on' => null]), static fn (Loan $l): bool => $l->dueOn < $v['today'])),
            ),
            'reservation_list_by_book' => $this->reservations(['book_id' => $v['bookId']], $v['today']),
            'reservation_list_by_member' => $this->reservations(['member_id' => $v['memberId']], $v['today'], ['reserved_at', 'id']),
            'reservation_list_held' => $this->held($v['today']),
            'attempt_list' => array_values(array_filter(
                $this->where($this->attempts, ['throttle_key' => $v['throttleKey']]),
                static fn (array $a): bool => $a['expires_at'] > $v['now'],
            )),
            default => [$this->written($sqlId, $v)],
        };
    }

    /** {@inheritDoc} */
    #[Override]
    public function exec(string $sqlId, array $values = [], FetchInterface|null $fetch = null): void
    {
        $this->mutate($sqlId, $this->scalars($values));
    }

    /** {@inheritDoc} */
    #[Override]
    public function execPostQuery(string $sqlId, array $values, string $postQueryClass, FetchInterface|null $fetch = null): PostQueryInterface
    {
        if ($postQueryClass !== AffectedRows::class) {
            throw new LogicException("FakeSqlQuery: unknown post query class '{$postQueryClass}'");
        }

        return new AffectedRows($this->mutate($sqlId, $this->scalars($values)));
    }

    /** {@inheritDoc} */
    #[Override]
    public function getCount(string $sqlId, array $values): int
    {
        return count($this->bookRows($sqlId, $this->scalars($values)));
    }

    /** {@inheritDoc} */
    #[Override]
    public function getPages(string $sqlId, array $values, int $perPage, string $queryTemplate = '/{?page}', string|null $entity = null): PagesInterface
    {
        return new FakePages($this->bookRows($sqlId, $this->scalars($values)), $perPage, $queryTemplate);
    }

    /**
     * A write whose method returns void comes through getRow() or getRowList().
     *
     * @param Row $v
     */
    private function written(string $sqlId, array $v): null
    {
        $this->mutate($sqlId, $v);

        return null;
    }

    /**
     * @param Row $v
     *
     * @return int The number of affected rows
     */
    private function mutate(string $sqlId, array $v): int
    {
        return match ($sqlId) {
            'book_lock', 'member_lock' => 1,
            'loan_add' => $this->insert($this->loans, ['id' => $v['loanId'], 'book_id' => $v['bookId'], 'member_id' => $v['memberId'], 'lent_on' => $v['lentOn'], 'due_on' => $v['dueOn'], 'returned_on' => null]),
            'loan_return' => $this->update($this->loans, ['id' => $v['loanId'], 'returned_on' => null], ['returned_on' => $v['returnedOn']]),
            'reservation_add' => $this->addReservation($v),
            'reservation_delete' => $this->remove($this->reservations, static fn (array $r): bool => $r['id'] === $v['reservationId']),
            'reservation_hold' => $this->update($this->reservations, ['id' => $v['reservationId']], ['hold_from' => $v['holdFrom'], 'hold_until' => $v['holdUntil']]),
            'reservation_release_by_book' => $this->update($this->reservations, ['book_id' => $v['bookId']], ['hold_from' => null, 'hold_until' => null]),
            'reservation_purge_expired' => $this->remove(
                $this->reservations,
                static fn (array $r): bool => $r['book_id'] === $v['bookId'] && $r['hold_until'] !== null && $r['hold_until'] < $v['today'],
            ),
            'token_add' => $this->insert($this->tokens, ['token_hash' => $v['tokenHash'], 'member_id' => $v['memberId'], 'expires_at' => $v['expiresAt']]),
            'token_delete' => $this->remove($this->tokens, static fn (array $t): bool => $t['token_hash'] === $v['tokenHash']),
            'token_purge_expired' => $this->remove($this->tokens, static fn (array $t): bool => $t['expires_at'] <= $v['now']),
            'attempt_add' => $this->insert($this->attempts, ['id' => $v['attemptId'], 'throttle_key' => $v['throttleKey'], 'expires_at' => $v['expiresAt']]),
            'attempt_delete' => $this->remove($this->attempts, static fn (array $a): bool => $a['id'] === $v['attemptId']),
            'attempt_delete_by_throttle_key' => $this->remove($this->attempts, static fn (array $a): bool => $a['throttle_key'] === $v['throttleKey']),
            'attempt_purge_expired' => $this->remove($this->attempts, static fn (array $a): bool => $a['expires_at'] <= $v['now']),
            default => throw new LogicException("FakeSqlQuery: unknown sqlId '{$sqlId}'"),
        };
    }

    /** @param Row $v */
    private function addReservation(array $v): int
    {
        if ($this->where($this->reservations, ['book_id' => $v['bookId'], 'member_id' => $v['memberId']]) !== []) {
            throw new PDOException('UNIQUE constraint failed: reservations.book_id, reservations.member_id');
        }

        return $this->insert($this->reservations, [
            'id' => $v['reservationId'],
            'book_id' => $v['bookId'],
            'member_id' => $v['memberId'],
            'queue_no' => max([0, ...array_column($this->where($this->reservations, ['book_id' => $v['bookId']]), 'queue_no')]) + 1,
            'reserved_at' => $v['reservedAt'],
            'hold_from' => null,
            'hold_until' => null,
        ]);
    }

    private function book(int $bookId, string $today): Book|null
    {
        $row = $this->where($this->books, ['id' => $bookId])[0] ?? null;
        $loan = $this->loans(['book_id' => $bookId, 'returned_on' => null])[0] ?? null;

        return $row === null ? null : new Book($bookId, $row['title'], $row['author'], count($this->reservations(['book_id' => $bookId], $today)), $loan?->loanId, $loan?->dueOn);
    }

    /**
     * @param Row $v
     *
     * @return list<Row>
     */
    private function bookRows(string $sqlId, array $v): array
    {
        if ($sqlId !== 'book_list') {
            throw new LogicException("FakeSqlQuery: unknown pages sqlId '{$sqlId}'");
        }

        $plain = static fn (string $text): string => mb_strtolower(str_replace([' ', '　'], '', $text));
        $rows = [];
        foreach ($this->books as $row) {
            $book = $this->book($row['id'], $v['today']);
            if ($book === null || ! (str_contains($plain($book->title), $plain($v['keyword'])) || str_contains($plain($book->author), $plain($v['keyword'])))) {
                continue;
            }

            $rows[] = ['bookId' => $book->bookId, 'title' => $book->title, 'author' => $book->author, 'waitingCount' => $book->waitingCount, 'loanId' => $book->loanId];
        }

        usort($rows, static fn (array $a, array $b): int => [$a['title'], $a['author'], $a['bookId']] <=> [$b['title'], $b['author'], $b['bookId']]);

        return $rows;
    }

    private function member(int $memberId): Member|null
    {
        $row = $this->where($this->members, ['id' => $memberId])[0] ?? null;

        return $row === null ? null : new Member($row['id'], $row['name'], (bool) $row['is_staff'], $row['password_hash']);
    }

    /**
     * @param Row $equals
     *
     * @return list<Loan> Nearest due date first
     */
    private function loans(array $equals): array
    {
        $rows = $this->where($this->loans, $equals);
        usort($rows, static fn (array $a, array $b): int => [$a['due_on'], $a['id']] <=> [$b['due_on'], $b['id']]);

        return array_map(function (array $r): Loan {
            $book = $this->where($this->books, ['id' => $r['book_id']])[0];

            return new Loan($r['id'], $r['book_id'], $book['title'], $book['author'], $r['member_id'], $this->where($this->members, ['id' => $r['member_id']])[0]['name'], $r['lent_on'], $r['due_on'], $r['returned_on']);
        }, $rows);
    }

    /**
     * @param Row          $equals
     * @param list<string> $order  Columns
     *
     * @return list<Reservation>
     */
    private function reservations(array $equals, string $today, array $order = ['queue_no']): array
    {
        $live = static fn (array $r): bool => $r['hold_until'] === null || $r['hold_until'] >= $today;
        $rows = array_values(array_filter($this->where($this->reservations, $equals), $live));
        $key = static fn (array $r): array => array_map(static fn (string $column): mixed => $r[$column], $order);
        usort($rows, static fn (array $a, array $b): int => $key($a) <=> $key($b));

        return array_map(function (array $r) use ($live): Reservation {
            $book = $this->where($this->books, ['id' => $r['book_id']])[0];
            $ahead = array_filter($this->where($this->reservations, ['book_id' => $r['book_id']]), static fn (array $q): bool => $live($q) && $q['queue_no'] <= $r['queue_no']);

            return new Reservation($r['id'], $r['book_id'], $book['title'], $book['author'], $r['member_id'], $this->where($this->members, ['id' => $r['member_id']])[0]['name'], count($ahead), $r['hold_from'], $r['hold_until']);
        }, $rows);
    }

    /** @return list<Reservation> Nearest end first, then by title */
    private function held(string $today): array
    {
        $held = array_values(array_filter($this->reservations([], $today, ['id']), static fn (Reservation $r): bool => $r->holdFrom !== null && $r->holdFrom <= $today));
        usort($held, static fn (Reservation $a, Reservation $b): int => [$a->holdUntil, $a->title] <=> [$b->holdUntil, $b->title]);

        return $held;
    }

    /**
     * @param list<Row> $table
     * @param Row       $row
     */
    private function insert(array &$table, array $row): int
    {
        $table[] = $row;

        return 1;
    }

    /**
     * @param list<Row> $table
     * @param Row       $equals
     * @param Row       $change
     */
    private function update(array &$table, array $equals, array $change): int
    {
        $count = 0;
        foreach ($table as $i => $row) {
            if ($this->where([$row], $equals) === []) {
                continue;
            }

            $table[$i] = $change + $row;
            $count++;
        }

        return $count;
    }

    /**
     * @param list<Row>           $table
     * @param callable(Row): bool $matches
     */
    private function remove(array &$table, callable $matches): int
    {
        $before = count($table);
        $table = array_values(array_filter($table, static fn (array $row): bool => ! $matches($row)));

        return $before - count($table);
    }

    /**
     * @param list<Row> $rows
     * @param Row       $equals
     *
     * @return list<Row>
     */
    private function where(array $rows, array $equals): array
    {
        return array_values(array_filter($rows, static function (array $row) use ($equals): bool {
            foreach ($equals as $column => $value) {
                if ($row[$column] !== $value) {
                    return false;
                }
            }

            return true;
        }));
    }

    /**
     * @param array<string, mixed> $values
     *
     * @return Row
     */
    private function scalars(array $values): array
    {
        return array_map(static fn (mixed $value): mixed => $value instanceof ToScalarInterface ? $value->toScalar() : $value, $values);
    }

    /** @return list<Row> */
    private function load(string $name): array
    {
        return array_map(
            static fn (string $line): array => json_decode($line, true, 512, JSON_THROW_ON_ERROR),
            file(dirname(__DIR__, 2) . '/var/fake/' . $name, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [],
        );
    }
}
