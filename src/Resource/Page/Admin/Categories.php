<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page\Admin;

use BEAR\Kata\Entity\Category;
use BEAR\Kata\Query\CategoryQueryInterface;
use BEAR\Kata\Service\Auth\AdminGuard;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\ResourceObject;

/** @property array{categories: list<Category>, deleted: bool} $body */
#[NoHttpCache]
class Categories extends ResourceObject
{
    public function __construct(
        private readonly AdminGuard $admin,
        private readonly CategoryQueryInterface $category,
    ) {
    }

    public function onGet(int $deleted = 0): static
    {
        $this->admin->user();
        $this->body = [
            'categories' => $this->category->list(),
            'deleted' => $deleted === 1,
        ];

        return $this;
    }
}
