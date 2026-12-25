<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page\Admin;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Kata\Entity\Category as CategoryEntity;
use BEAR\Kata\Exception\ValidationException;
use BEAR\Kata\Provide\Error\ExceptionStatusMapper;
use BEAR\Kata\Query\CategoryQueryInterface;
use BEAR\Kata\Service\Auth\AdminGuard;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use Koriym\HttpConstants\StatusCode;
use PDOException;

use function filter_var;
use function trim;

use const FILTER_VALIDATE_INT;

/**
 * Categories belong to no author, so every signed-in author may change them.
 *
 * @property array{message: string}|array{
 *     category: CategoryEntity|null,
 *     values: array{slug: string, name: string, description: string|null, parentId: int|null},
 *     errors: array<string, list<string>>,
 *     categories: list<CategoryEntity>,
 *     saved: string|null,
 * }|array{} $body
 */
#[NoHttpCache]
class Category extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
        private readonly AdminGuard $admin,
        private readonly CategoryQueryInterface $category,
        private readonly ExceptionStatusMapper $errorMapper,
    ) {
    }

    public function onGet(int|null $id = null, string|null $saved = null): static
    {
        $this->admin->user();
        $category = $id === null ? null : $this->category->item($id);
        if ($id !== null && $category === null) {
            return $this->notFound();
        }

        return $this->form($category, [
            'slug' => $category->slug ?? '',
            'name' => $category->name ?? '',
            'description' => $category?->description,
            'parentId' => $category?->parentId,
        ], saved: $saved);
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(
        int|null $id = null,
        string $slug = '',
        string $name = '',
        string $description = '',
        string $parentId = '',
    ): static {
        $this->admin->user();
        $category = $id === null ? null : $this->category->item($id);
        if ($id !== null && $category === null) {
            return $this->notFound();
        }

        $parent = $parentId === '' ? null : filter_var($parentId, FILTER_VALIDATE_INT);
        $values = [
            'slug' => $category->slug ?? trim($slug),
            'name' => trim($name),
            'description' => trim($description) === '' ? null : trim($description),
            'parentId' => $parent === false ? null : $parent,
        ];
        if ($parent === false) {
            $this->code = 422;

            return $this->form($category, $values, ['parentId' => ['Must be a category ID']]);
        }

        try {
            $id = $this->save($category, $values);
            if ($id === null) {
                return $this->notFound();
            }
        } catch (ValidationException $e) {
            $this->code = 422;

            return $this->form($category, $values, $e->errors);
        } catch (PDOException $e) {
            $status = $this->errorMapper->status($e);
            if ($status === null) {
                throw $e;
            }

            $this->code = $status;

            return $this->form($category, $values, ['_global' => [$this->errorMapper->message($e, $status)]]);
        }

        $this->code = StatusCode::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = '/admin/category?id=' . $id . '&saved=' . ($category === null ? 'created' : 'updated');
        $this->body = [];

        return $this;
    }

    /**
     * @param array{slug: string, name: string, description: string|null, parentId: int|null} $values
     *
     * @return int|null the saved category's ID, or null when it is gone
     */
    private function save(CategoryEntity|null $category, array $values): int|null
    {
        if ($category === null) {
            $created = $this->resource->post('app://self/category', $values);

            return (int) $created->body['id'];
        }

        unset($values['slug']);
        $updated = $this->resource->put('app://self/category', ['id' => $category->id] + $values);

        return $updated->code === StatusCode::NOT_FOUND ? null : $category->id;
    }

    /**
     * @param array{slug: string, name: string, description: string|null, parentId: int|null} $values
     * @param array<string, list<string>>                                                     $errors
     */
    private function form(CategoryEntity|null $category, array $values, array $errors = [], string|null $saved = null): static
    {
        $this->body = [
            'category' => $category,
            'values' => $values,
            'errors' => $errors,
            'categories' => $this->category->list(),
            'saved' => $saved,
        ];

        return $this;
    }

    private function notFound(): static
    {
        $this->code = StatusCode::NOT_FOUND;
        $this->body = ['message' => 'Category not found'];

        return $this;
    }
}
