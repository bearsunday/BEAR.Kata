<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Kata\Query\MediaCommandInterface;
use BEAR\Kata\Query\MediaQueryInterface;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;

use function assert;

#[Alps('Media')]
class Media extends ResourceObject
{
    public function __construct(
        private readonly MediaQueryInterface $media,
        private readonly MediaCommandInterface $mediaCmd,
    ) {
    }

    #[Alps('goMedia')]
    #[JsonSchema('media.json')]
    public function onGet(int $id): static
    {
        $media = $this->media->item($id);
        if ($media === null) {
            $this->code = Code::NOT_FOUND;
            $this->body = ['message' => 'Media not found', 'id' => $id];

            return $this;
        }

        $this->body = [
            'id' => $media->id,
            'filename' => $media->filename,
            'mimeType' => $media->mimeType,
            'url' => $media->url,
            'alt' => $media->alt,
            'width' => $media->width,
            'height' => $media->height,
        ];

        return $this;
    }

    #[Alps('doCreateMedia')]
    #[JsonSchema(schema: 'write_response.json', params: 'media_create.json')]
    public function onPost(
        string $filename,
        string $mimeType,
        string $url,
        string|null $alt = null,
        int $width = 0,
        int $height = 0,
    ): static {
        $this->mediaCmd->add(
            $filename,
            $mimeType,
            $url,
            $alt,
            $width,
            $height,
        );
        // byFilename after add is invariant per docs/conventions.md §4.
        $created = $this->media->byFilename($filename);
        assert($created !== null);
        $this->code = Code::CREATED;
        $this->headers[ResponseHeader::LOCATION] = '/media?id=' . $created->id;
        $this->body = ['id' => $created->id, 'filename' => $filename];

        return $this;
    }

    #[Alps('doDeleteMedia')]
    public function onDelete(int $id): static
    {
        if ($this->media->item($id) === null) {
            $this->code = Code::NOT_FOUND;
            $this->body = ['message' => 'Media not found', 'id' => $id];

            return $this;
        }

        $this->mediaCmd->delete($id);
        $this->code = Code::NO_CONTENT;
        $this->body = [];

        return $this;
    }
}
