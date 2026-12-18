<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\Page;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;

use function is_resource;
use function stream_get_contents;

class Attachment extends ResourceObject
{
    private const string BINARY = 'application/octet-stream';

    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    /** The file itself, always as a download so the browser never runs it. */
    public function onGet(string $attachmentId): static
    {
        $app = $this->resource->get('app://self/attachment', ['attachmentId' => $attachmentId]);
        if ($app->code !== Code::OK || ! is_resource($app->body)) {
            $this->code = $app->code;
            $this->body = $app->body;

            return $this;
        }

        $this->view = (string) stream_get_contents($app->body);
        $this->headers[ResponseHeader::CONTENT_TYPE] = self::BINARY;
        $this->headers[ResponseHeader::CONTENT_LENGTH] = $app->headers[ResponseHeader::CONTENT_LENGTH];
        $this->headers[ResponseHeader::CONTENT_DISPOSITION] = $app->headers[ResponseHeader::CONTENT_DISPOSITION];
        $this->headers[ResponseHeader::X_CONTENT_TYPE_OPTIONS] = 'nosniff';

        return $this;
    }
}
