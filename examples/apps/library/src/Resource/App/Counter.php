<?php

declare(strict_types=1);

namespace MyVendor\Library\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;
use MyVendor\Library\Attribute\RequiredPermission;
use MyVendor\Library\Entity\Reservation;
use MyVendor\Library\Query\ReservationQueryInterface;
use MyVendor\Library\Service\Circulation\JapanCalendarInterface;
use MyVendor\Library\Service\Permission\Permission;

use function array_map;
use function array_values;

#[Alps('Counter')]
#[NoHttpCache]
class Counter extends ResourceObject
{
    public function __construct(
        private readonly ReservationQueryInterface $reservation,
        private readonly JapanCalendarInterface $calendar,
    ) {
    }

    #[Alps('goCounter')]
    #[RequiredPermission(Permission::Staff)]
    #[Link(rel: 'goCounterBook', href: 'app://self/counter-book{?bookId}')]
    #[Link(rel: 'goOverdueLoanList', href: 'app://self/overdue-loans')]
    #[Link(rel: 'goBookList', href: 'app://self/books')]
    #[JsonSchema(schema: 'counter.json')]
    public function onGet(): static
    {
        $this->body = [
            'holds' => array_map(static fn (Reservation $hold): array => [
                'bookId' => $hold->bookId,
                'title' => $hold->title,
                'memberId' => $hold->memberId,
                'memberName' => $hold->memberName,
                'holdUntil' => $hold->holdUntil,
            ], array_values($this->reservation->listHeld($this->calendar->today()))),
        ];

        return $this;
    }
}
