<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Resource\Page;

use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

class Import extends ResourceObject
{
    #[Embed(rel: '_self', src: 'app://self/import{?importId}')]
    public function onGet(string $importId): static
    {
        return $this;
    }
}
