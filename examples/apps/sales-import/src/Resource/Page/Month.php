<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Resource\Page;

use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

class Month extends ResourceObject
{
    #[Embed(rel: '_self', src: 'app://self/month{?month}')]
    public function onGet(string $month): static
    {
        return $this;
    }
}
