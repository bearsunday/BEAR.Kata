<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page\Admin;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Kata\Entity\Tag;
use BEAR\Kata\Query\TagQueryInterface;
use BEAR\Kata\Service\Auth\AdminGuard;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use Koriym\HttpConstants\StatusCode;

/** @property array{message: string}|array{tag: Tag}|array{} $body */
#[NoHttpCache]
class TagDelete extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
        private readonly AdminGuard $admin,
        private readonly TagQueryInterface $tag,
    ) {
    }

    public function onGet(int $id): static
    {
        $this->admin->user();
        $tag = $this->tag->item($id);
        if ($tag === null) {
            return $this->notFound();
        }

        $this->body = ['tag' => $tag];

        return $this;
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(int $id): static
    {
        $this->admin->user();
        $deleted = $this->resource->delete('app://self/tag', ['id' => $id]);
        if ($deleted->code === StatusCode::NOT_FOUND) {
            return $this->notFound();
        }

        $this->code = StatusCode::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = '/admin/tags?deleted=1';
        $this->body = [];

        return $this;
    }

    private function notFound(): static
    {
        $this->code = StatusCode::NOT_FOUND;
        $this->body = ['message' => 'Tag not found'];

        return $this;
    }
}
