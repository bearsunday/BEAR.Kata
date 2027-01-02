<?php

declare(strict_types=1);

namespace MyVendor\Event\Service;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use Override;

use function in_array;

final readonly class PageResponse implements PageResponseInterface
{
    #[Override]
    public function relay(ResourceObject $page, ResourceObject $app): ResourceObject
    {
        if (in_array($app->code, [Code::CREATED, Code::SEE_OTHER], true)) {
            return $this->seeOther($page, $app->headers[ResponseHeader::LOCATION]);
        }

        $page->code = $app->code;
        $page->body = $app->body;

        return $page;
    }

    #[Override]
    public function seeOther(ResourceObject $page, string $location): ResourceObject
    {
        $page->code = Code::SEE_OTHER;
        $page->headers[ResponseHeader::LOCATION] = $location;
        $page->body = [];
        $page->view = '';

        return $page;
    }
}
