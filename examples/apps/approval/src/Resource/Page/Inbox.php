<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\Page;

use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

class Inbox extends ResourceObject
{
    #[Embed(rel: '_self', src: 'app://self/inbox{?page}')]
    public function onGet(int $page = 1): static
    {
        return $this;
    }
}
