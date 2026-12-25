<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page\Admin;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Kata\Entity\Media;
use BEAR\Kata\Query\MediaQueryInterface;
use BEAR\Kata\Service\Auth\AdminGuard;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use Koriym\HttpConstants\StatusCode;

/** @property array{message: string}|array{media: Media}|array{} $body */
#[NoHttpCache]
class MediaDelete extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
        private readonly AdminGuard $admin,
        private readonly MediaQueryInterface $media,
    ) {
    }

    public function onGet(int $id): static
    {
        $this->admin->user();
        $media = $this->media->item($id);
        if ($media === null) {
            return $this->notFound();
        }

        $this->body = ['media' => $media];

        return $this;
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(int $id): static
    {
        $this->admin->user();
        $deleted = $this->resource->delete('app://self/media', ['id' => $id]);
        if ($deleted->code === StatusCode::NOT_FOUND) {
            return $this->notFound();
        }

        $this->code = StatusCode::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = '/admin/media-upload?deleted=1';
        $this->body = [];

        return $this;
    }

    private function notFound(): static
    {
        $this->code = StatusCode::NOT_FOUND;
        $this->body = ['message' => 'Media not found'];

        return $this;
    }
}
