<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Resource\Page;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;

/** `/` opens the list of imports, the first page of the app. */
class Index extends ResourceObject
{
    public function onGet(): static
    {
        $this->code = Code::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = '/imports';
        $this->view = '';

        return $this;
    }
}
