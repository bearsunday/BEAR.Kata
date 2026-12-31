<?php

declare(strict_types=1);

namespace MyVendor\Library\Resource\Page;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

#[NoHttpCache]
class Books extends ResourceObject
{
    #[Embed(rel: '_self', src: 'app://self/books{?keyword,page}')]
    public function onGet(string $keyword = '', int $page = 1): static
    {
        return $this;
    }
}
