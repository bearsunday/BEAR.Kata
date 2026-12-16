<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\Page;

use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

class Review extends ResourceObject
{
    #[Embed(rel: '_self', src: 'app://self/review{?requestId}')]
    public function onGet(string $requestId): static
    {
        return $this;
    }
}
