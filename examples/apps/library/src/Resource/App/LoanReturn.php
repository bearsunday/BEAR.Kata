<?php

declare(strict_types=1);

namespace MyVendor\Library\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\ResourceObject;
use MyVendor\Library\Attribute\RequiredPermission;
use MyVendor\Library\Query\LoanQueryInterface;
use MyVendor\Library\Service\AppResponseInterface;
use MyVendor\Library\Service\Circulation\CirculationInterface;
use MyVendor\Library\Service\Permission\Permission;

#[NoHttpCache]
class LoanReturn extends ResourceObject
{
    public function __construct(
        private readonly LoanQueryInterface $loan,
        private readonly CirculationInterface $circulation,
        private readonly AppResponseInterface $response,
    ) {
    }

    /** By loan, not by book: a repeated return cannot end the next person's loan. */
    #[Alps('doReturnBook')]
    #[RequiredPermission(Permission::Staff)]
    public function onPut(string $loanId): static
    {
        $loan = $this->loan->item($loanId);
        if ($loan === null) {
            return $this->response->loanNotFound($this);
        }

        $this->circulation->giveBack($loan);

        return $this->response->seeOther($this, '/loan?loanId=' . $loan->loanId);
    }
}
