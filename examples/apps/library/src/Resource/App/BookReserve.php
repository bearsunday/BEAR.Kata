<?php

declare(strict_types=1);

namespace MyVendor\Library\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\ResourceObject;
use MyVendor\Library\Attribute\RequiredPermission;
use MyVendor\Library\Query\BookQueryInterface;
use MyVendor\Library\Service\AppResponseInterface;
use MyVendor\Library\Service\Auth\UserGuard;
use MyVendor\Library\Service\Circulation\CirculationInterface;
use MyVendor\Library\Service\Circulation\JapanCalendarInterface;
use MyVendor\Library\Service\Permission\Permission;

#[NoHttpCache]
class BookReserve extends ResourceObject
{
    public function __construct(
        private readonly UserGuard $guard,
        private readonly BookQueryInterface $book,
        private readonly CirculationInterface $circulation,
        private readonly JapanCalendarInterface $calendar,
        private readonly AppResponseInterface $response,
    ) {
    }

    /** Reserving again keeps the place in the queue and answers 303. */
    #[Alps('doReserveBook')]
    #[RequiredPermission(Permission::Resident)]
    public function onPut(int $bookId): static
    {
        if ($this->book->item($bookId, $this->calendar->today()) === null) {
            return $this->response->bookNotFound($this);
        }

        $refusal = $this->circulation->reserve($bookId, $this->guard->user()->memberId);

        return $refusal === null
            ? $this->response->seeOther($this, '/book?bookId=' . $bookId)
            : $this->response->conflict($this, $refusal->inWords());
    }
}
