<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Fake;

use Override;
use Pagerfanta\Adapter\ArrayAdapter;
use Pagerfanta\Pagerfanta;
use Pagerfanta\View\DefaultView;
use Ray\AuraSqlModule\Pagerfanta\DefaultRouteGenerator;
use Ray\AuraSqlModule\Pagerfanta\Page;
use Ray\MediaQuery\Exception\LogicException;
use Ray\MediaQuery\PagesInterface;

use function ceil;
use function count;
use function max;

/** In-memory PagesInterface returning the same Page shape as Ray.MediaQuery's Pages. */
final class FakePages implements PagesInterface
{
    /** @param list<mixed> $items */
    public function __construct(
        private readonly array $items,
        private readonly int $perPage,
        private readonly string $queryTemplate = '/{?page}',
    ) {
    }

    #[Override]
    public function offsetExists($offset): bool
    {
        return (bool) $this->offsetGet($offset);
    }

    #[Override]
    public function offsetGet($offset): Page
    {
        $pagerfanta = new Pagerfanta(new ArrayAdapter($this->items));
        $pagerfanta->setMaxPerPage(max(1, $this->perPage));
        $pagerfanta->setCurrentPage(max(1, (int) $offset));

        $page = new Page($pagerfanta, new DefaultRouteGenerator($this->queryTemplate), new DefaultView(), []);
        $page->maxPerPage = $pagerfanta->getMaxPerPage();
        $page->current = $pagerfanta->getCurrentPage();
        $page->hasNext = (bool) $pagerfanta->hasNextPage();
        $page->hasPrevious = $pagerfanta->hasPreviousPage();
        $page->data = $pagerfanta->getCurrentPageResults();
        $page->total = $pagerfanta->getNbResults();

        return $page;
    }

    /** @codeCoverageIgnore */
    #[Override]
    public function offsetSet(mixed $offset, mixed $value): never
    {
        unset($offset, $value);

        throw new LogicException('Read only');
    }

    /** @codeCoverageIgnore */
    #[Override]
    public function offsetUnset(mixed $offset): never
    {
        unset($offset);

        throw new LogicException('Read only');
    }

    #[Override]
    public function getNbPages(): int
    {
        return max(1, (int) ceil(count($this->items) / max(1, $this->perPage)));
    }

    #[Override]
    public function count(): int
    {
        return count($this->items);
    }
}
