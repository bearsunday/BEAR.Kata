<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page\Admin;

use BEAR\Kata\Entity\Author;
use BEAR\Kata\Query\AuthorQueryInterface;
use BEAR\Kata\Service\Auth\AdminGuard;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\ResourceObject;

/** @property array{authors: list<Author>, ownAuthorId: int, saved: string|null} $body */
#[NoHttpCache]
class Authors extends ResourceObject
{
    public function __construct(
        private readonly AdminGuard $admin,
        private readonly AuthorQueryInterface $author,
    ) {
    }

    public function onGet(string|null $saved = null): static
    {
        $this->body = [
            'ownAuthorId' => $this->admin->user()->authorId(),
            'authors' => $this->author->list(),
            'saved' => $saved,
        ];

        return $this;
    }
}
