<?php

declare(strict_types=1);

namespace MyVendor\Library\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;

class BookReserve extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(int $bookId): static
    {
        $app = $this->resource->put('app://self/book-reserve', ['bookId' => $bookId]);
        $this->code = $app->code;
        $this->body = $app->body;
        if ($app->code === Code::SEE_OTHER) {
            $this->headers[ResponseHeader::LOCATION] = $app->headers[ResponseHeader::LOCATION];
        }

        return $this;
    }
}
