<?php

declare(strict_types=1);

namespace MyVendor\Todo\Resource\Page;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;

use function in_array;
use function is_array;

abstract class AbstractPage extends ResourceObject
{
    /** Shows what the app resource answered: its body, or a 303 to the Location of a 201 or a 303. */
    protected function show(ResourceObject $app): static
    {
        if (in_array($app->code, [Code::CREATED, Code::SEE_OTHER], true)) {
            $this->code = Code::SEE_OTHER;
            $this->headers['Location'] = $app->headers['Location'];
            $this->body = [];

            return $this;
        }

        $this->code = $app->code;
        $this->body = is_array($app->body) ? $app->body : [];

        return $this;
    }
}
