<?php

declare(strict_types=1);

namespace MyVendor\Library\Resource\Page;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

#[NoHttpCache]
class Book extends ResourceObject
{
    #[Embed(rel: '_self', src: 'app://self/book{?bookId}')]
    public function onGet(int $bookId): static
    {
        return $this;
    }
}
