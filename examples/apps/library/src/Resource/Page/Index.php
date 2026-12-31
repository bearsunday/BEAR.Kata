<?php

declare(strict_types=1);

namespace MyVendor\Library\Resource\Page;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\Library\Service\Auth\UserGuard;

/** Staff start at the counter, residents at the books. */
#[NoHttpCache]
class Index extends ResourceObject
{
    public function __construct(
        private readonly UserGuard $guard,
    ) {
    }

    public function onGet(): static
    {
        $this->code = Code::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = $this->guard->user()->isStaff ? '/counter' : '/books';
        $this->view = '';

        return $this;
    }
}
