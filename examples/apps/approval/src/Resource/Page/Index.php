<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\Page;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;

class Index extends ResourceObject
{
    public function onGet(): static
    {
        $this->code = Code::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = '/requests';
        $this->view = '';

        return $this;
    }
}
