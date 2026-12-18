<?php

declare(strict_types=1);

namespace MyVendor\Todo\Resource\Page;

use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;

class Lists extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    #[Embed(rel: '_self', src: 'app://self/lists')]
    public function onGet(): static
    {
        return $this;
    }

    public function onPost(string $listName): static
    {
        $app = $this->resource->post('app://self/lists', ['listName' => $listName]);
        if ($app->code === Code::CREATED) {
            $this->code = Code::SEE_OTHER;
            $this->headers[ResponseHeader::LOCATION] = $app->headers[ResponseHeader::LOCATION];

            return $this;
        }

        $this->code = $app->code;
        $this->body = $app->body;

        return $this;
    }
}
