<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\Page;

use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

class RequestHistory extends ResourceObject
{
    #[Embed(rel: '_self', src: 'app://self/request-history{?requestId}')]
    public function onGet(string $requestId): static
    {
        return $this;
    }
}
