<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page\Admin;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Kata\Entity\Category;
use BEAR\Kata\Provide\Error\ExceptionStatusMapper;
use BEAR\Kata\Query\CategoryQueryInterface;
use BEAR\Kata\Service\Auth\AdminGuard;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use Koriym\HttpConstants\StatusCode;
use PDOException;

/** @property array{message: string}|array{category: Category, errors: array<string, list<string>>}|array{} $body */
#[NoHttpCache]
class CategoryDelete extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
        private readonly AdminGuard $admin,
        private readonly CategoryQueryInterface $category,
        private readonly ExceptionStatusMapper $errorMapper,
    ) {
    }

    public function onGet(int $id): static
    {
        $this->admin->user();
        $category = $this->category->item($id);
        if ($category === null) {
            return $this->notFound();
        }

        $this->body = ['category' => $category, 'errors' => []];

        return $this;
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(int $id): static
    {
        $this->admin->user();
        $category = $this->category->item($id);
        if ($category === null) {
            return $this->notFound();
        }

        try {
            $deleted = $this->resource->delete('app://self/category', ['id' => $id]);
        } catch (PDOException $e) {
            // A category that still has articles is a foreign key violation (409).
            $status = $this->errorMapper->status($e);
            if ($status === null) {
                throw $e;
            }

            $this->code = $status;
            $this->body = ['category' => $category, 'errors' => ['_global' => [$this->errorMapper->message($e, $status)]]];

            return $this;
        }

        if ($deleted->code === StatusCode::NOT_FOUND) {
            return $this->notFound();
        }

        $this->code = StatusCode::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = '/admin/categories?deleted=1';
        $this->body = [];

        return $this;
    }

    private function notFound(): static
    {
        $this->code = StatusCode::NOT_FOUND;
        $this->body = ['message' => 'Category not found'];

        return $this;
    }
}
