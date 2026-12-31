<?php

declare(strict_types=1);

namespace MyVendor\Library\Resource\Page;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

#[NoHttpCache]
class MyShelf extends ResourceObject
{
    #[Embed(rel: '_self', src: 'app://self/my-shelf')]
    public function onGet(): static
    {
        return $this;
    }
}
