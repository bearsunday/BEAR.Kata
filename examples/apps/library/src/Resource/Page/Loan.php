<?php

declare(strict_types=1);

namespace MyVendor\Library\Resource\Page;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

#[NoHttpCache]
class Loan extends ResourceObject
{
    #[Embed(rel: '_self', src: 'app://self/loan{?loanId}')]
    public function onGet(string $loanId): static
    {
        return $this;
    }
}
