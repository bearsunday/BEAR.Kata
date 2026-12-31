<?php

declare(strict_types=1);

namespace MyVendor\Library\Query;

use Ray\MediaQuery\Annotation\DbQuery;

interface BookCommandInterface
{
    /** Changes nothing, but makes other transactions on the book wait. The first statement of a transaction. */
    #[DbQuery('book_lock')]
    public function lock(int $bookId): void;
}
