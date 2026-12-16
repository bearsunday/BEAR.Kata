<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;

/** A page that answers with what the app resource it called answered: 303 with its Location, or its refusal. */
abstract class AbstractPageForward extends ResourceObject
{
    protected function forward(ResourceObject $app): static
    {
        $this->code = $app->code;
        $this->body = $app->body;
        if ($app->code === Code::SEE_OTHER) {
            $this->headers['Location'] = $app->headers['Location'];
        }

        return $this;
    }
}
