<?php

declare(strict_types=1);

namespace MyVendor\Library\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\ResourceObject;
use MyVendor\Library\Attribute\RequiredPermission;
use MyVendor\Library\Query\BookQueryInterface;
use MyVendor\Library\Query\MemberQueryInterface;
use MyVendor\Library\Service\AppResponseInterface;
use MyVendor\Library\Service\Circulation\CirculationInterface;
use MyVendor\Library\Service\Circulation\JapanCalendarInterface;
use MyVendor\Library\Service\Circulation\LendRefusal;
use MyVendor\Library\Service\Permission\Permission;

#[NoHttpCache]
class BookLend extends ResourceObject
{
    public function __construct(
        private readonly BookQueryInterface $book,
        private readonly MemberQueryInterface $member,
        private readonly CirculationInterface $circulation,
        private readonly JapanCalendarInterface $calendar,
        private readonly AppResponseInterface $response,
    ) {
    }

    /** Lending the same book to the same person again changes nothing and answers 303 to the loan they have. */
    #[Alps('doLendBook')]
    #[RequiredPermission(Permission::Staff)]
    #[JsonSchema(params: 'book_lend.json')]
    public function onPut(int $bookId, int $memberId): static
    {
        if ($this->book->item($bookId, $this->calendar->today()) === null) {
            return $this->response->bookNotFound($this);
        }

        if ($this->member->item($memberId) === null) {
            return $this->response->memberNotFound($this);
        }

        $lent = $this->circulation->lend($bookId, $memberId);

        return $lent instanceof LendRefusal
            ? $this->response->conflict($this, $lent->inWords())
            : $this->response->seeOther($this, '/loan?loanId=' . $lent);
    }
}
