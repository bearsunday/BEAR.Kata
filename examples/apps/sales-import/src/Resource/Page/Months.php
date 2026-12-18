<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Resource\Page;

use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

class Months extends ResourceObject
{
    #[Embed(rel: '_self', src: 'app://self/months{?page}')]
    public function onGet(int $page = 1): static
    {
        return $this;
    }
}
