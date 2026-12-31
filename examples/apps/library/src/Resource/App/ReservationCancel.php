<?php

declare(strict_types=1);

namespace MyVendor\Library\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\ResourceObject;
use MyVendor\Library\Attribute\RequiredPermission;
use MyVendor\Library\Query\ReservationQueryInterface;
use MyVendor\Library\Service\AppResponseInterface;
use MyVendor\Library\Service\Auth\UserGuard;
use MyVendor\Library\Service\Circulation\CirculationInterface;
use MyVendor\Library\Service\Circulation\JapanCalendarInterface;
use MyVendor\Library\Service\Permission\Permission;

#[NoHttpCache]
class ReservationCancel extends ResourceObject
{
    public function __construct(
        private readonly UserGuard $guard,
        private readonly ReservationQueryInterface $reservation,
        private readonly CirculationInterface $circulation,
        private readonly JapanCalendarInterface $calendar,
        private readonly AppResponseInterface $response,
    ) {
    }

    /** A reservation already gone and one of someone else get the same answer: the list, unchanged. */
    #[Alps('doCancelReservation')]
    #[RequiredPermission(Permission::Resident)]
    public function onDelete(string $reservationId): static
    {
        $reservation = $this->reservation->item($reservationId, $this->calendar->today());
        if ($reservation?->memberId === $this->guard->user()->memberId) {
            $this->circulation->cancel($reservation);
        }

        return $this->response->seeOther($this, '/my-shelf');
    }
}
