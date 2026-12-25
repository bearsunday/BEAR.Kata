<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page\Admin;

use BEAR\Kata\Entity\Tag;
use BEAR\Kata\Query\TagQueryInterface;
use BEAR\Kata\Service\Auth\AdminGuard;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\ResourceObject;

/** @property array{tags: list<Tag>, saved: string|null, deleted: bool} $body */
#[NoHttpCache]
class Tags extends ResourceObject
{
    public function __construct(
        private readonly AdminGuard $admin,
        private readonly TagQueryInterface $tag,
    ) {
    }

    public function onGet(string|null $saved = null, int $deleted = 0): static
    {
        $this->admin->user();
        $this->body = [
            'tags' => $this->tag->list(),
            'saved' => $saved,
            'deleted' => $deleted === 1,
        ];

        return $this;
    }
}
