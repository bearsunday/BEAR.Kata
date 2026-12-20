<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Result;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use MyVendor\SalesImport\Entity\ImportLine;
use Override;
use Ray\MediaQuery\Result\PostQueryContext;
use Ray\MediaQuery\Result\PostQueryInterface;

use function array_filter;
use function array_slice;
use function array_values;
use function count;

/**
 * Every row of one import, in file order, split into imported, duplicate and failed.
 *
 * @implements IteratorAggregate<int, ImportLine>
 */
final readonly class ImportOutcome implements PostQueryInterface, IteratorAggregate, Countable
{
    /** @param list<ImportLine> $lines */
    public function __construct(
        public array $lines,
    ) {
    }

    #[Override]
    public static function fromContext(PostQueryContext $context): static
    {
        /** @var list<ImportLine> $lines */
        $lines = $context->rows;

        return new static($lines);
    }

    /** @return list<ImportLine> */
    public function imported(): array
    {
        return $this->only(ImportLine::IMPORTED);
    }

    /** @return list<ImportLine> */
    public function duplicates(): array
    {
        return $this->only(ImportLine::DUPLICATE);
    }

    /** @return list<ImportLine> */
    public function failed(): array
    {
        return $this->only(ImportLine::FAILED);
    }

    /** @return list<ImportLine> The first $limit failed rows, for a notice */
    public function firstFailed(int $limit): array
    {
        return array_slice($this->failed(), 0, $limit);
    }

    public function importedCount(): int
    {
        return count($this->imported());
    }

    public function duplicateCount(): int
    {
        return count($this->duplicates());
    }

    public function failedCount(): int
    {
        return count($this->failed());
    }

    /** True when every row was already there: nothing new and nothing failed. */
    public function isAllDuplicate(): bool
    {
        return $this->duplicateCount() > 0 && $this->importedCount() === 0 && $this->failedCount() === 0;
    }

    #[Override]
    public function count(): int
    {
        return count($this->lines);
    }

    /** @return ArrayIterator<int, ImportLine> */
    #[Override]
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->lines);
    }

    /** @return list<ImportLine> */
    private function only(string $outcome): array
    {
        return array_values(array_filter($this->lines, static fn (ImportLine $line): bool => $line->outcome === $outcome));
    }
}
