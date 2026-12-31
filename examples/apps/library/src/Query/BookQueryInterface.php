<?php

declare(strict_types=1);

namespace MyVendor\Library\Query;

use MyVendor\Library\Entity\Book;
use Ray\MediaQuery\Annotation\DbQuery;
use Ray\MediaQuery\Annotation\Pager;
use Ray\MediaQuery\PagesInterface;

interface BookQueryInterface
{
    #[DbQuery('book_item')]
    public function item(int $bookId, string $today): Book|null;

    /**
     * The copies whose title or author contains the word, by title, author and number.
     *
     * @param string $keyword Without spaces; empty for every book
     */
    #[DbQuery('book_list')]
    #[Pager(perPage: 'perPage')]
    public function list(string $keyword, string $today, int $perPage = 20): PagesInterface;
}
