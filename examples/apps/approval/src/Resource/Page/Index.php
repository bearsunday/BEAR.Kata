<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\Page;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;

class Index extends ResourceObject
{
    public function onGet(): static
    {
        $this->code = Code::SEE_OTHER;
        $this->headers['Location'] = '/requests';
        $this->view = '';

        return $this;
    }
}
