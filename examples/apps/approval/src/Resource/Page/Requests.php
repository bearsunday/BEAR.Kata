<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;

class Requests extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    #[Embed(rel: '_self', src: 'app://self/requests{?page}')]
    public function onGet(int $page = 1): static
    {
        return $this;
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(string $title, string $body, int $amount): static
    {
        $app = $this->resource->post('app://self/requests', ['title' => $title, 'body' => $body, 'amount' => $amount]);
        if ($app->code !== Code::CREATED) {
            $this->code = $app->code;
            $this->body = $app->body;

            return $this;
        }

        $this->code = Code::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = $app->headers[ResponseHeader::LOCATION];

        return $this;
    }
}
