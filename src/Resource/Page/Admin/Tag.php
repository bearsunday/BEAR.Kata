<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page\Admin;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Kata\Exception\ValidationException;
use BEAR\Kata\Provide\Error\ExceptionStatusMapper;
use BEAR\Kata\Service\Auth\AdminGuard;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use Koriym\HttpConstants\StatusCode;
use PDOException;

use function trim;

/**
 * Create form only: `alps.json` has no `doUpdateTag`.
 *
 * @property array{
 *     values: array{slug: string, name: string},
 *     errors: array<string, list<string>>,
 * }|array{} $body
 */
#[NoHttpCache]
class Tag extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
        private readonly AdminGuard $admin,
        private readonly ExceptionStatusMapper $errorMapper,
    ) {
    }

    public function onGet(): static
    {
        $this->admin->user();
        $this->body = ['values' => ['slug' => '', 'name' => ''], 'errors' => []];

        return $this;
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(string $slug = '', string $name = ''): static
    {
        $this->admin->user();
        $values = ['slug' => trim($slug), 'name' => trim($name)];

        try {
            $this->resource->post('app://self/tag', $values);
        } catch (ValidationException $e) {
            $this->code = 422;
            $this->body = ['values' => $values, 'errors' => $e->errors];

            return $this;
        } catch (PDOException $e) {
            $status = $this->errorMapper->status($e);
            if ($status === null) {
                throw $e;
            }

            $this->code = $status;
            $this->body = ['values' => $values, 'errors' => ['_global' => [$this->errorMapper->message($e, $status)]]];

            return $this;
        }

        $this->code = StatusCode::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = '/admin/tags?saved=created';
        $this->body = [];

        return $this;
    }
}
