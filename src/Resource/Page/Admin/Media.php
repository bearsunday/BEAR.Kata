<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page\Admin;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Kata\Entity\Media as MediaEntity;
use BEAR\Kata\Exception\ValidationException;
use BEAR\Kata\Provide\Error\ExceptionStatusMapper;
use BEAR\Kata\Query\MediaQueryInterface;
use BEAR\Kata\Service\Auth\AdminGuard;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use Koriym\HttpConstants\StatusCode;
use PDOException;

use function trim;

/**
 * Shows one media, or without `id` the form that registers a file hosted elsewhere.
 *
 * Media has no update: `alps.json` has no `doUpdateMedia`.
 *
 * @property array{message: string}|array{
 *     media: MediaEntity|null,
 *     values: array{filename: string, mimeType: string, url: string, alt: string|null, width: int, height: int},
 *     errors: array<string, list<string>>,
 *     saved: string|null,
 * }|array{} $body
 */
#[NoHttpCache]
class Media extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
        private readonly AdminGuard $admin,
        private readonly MediaQueryInterface $media,
        private readonly ExceptionStatusMapper $errorMapper,
    ) {
    }

    public function onGet(int|null $id = null, string|null $saved = null): static
    {
        $this->admin->user();
        $media = $id === null ? null : $this->media->item($id);
        if ($id !== null && $media === null) {
            $this->code = StatusCode::NOT_FOUND;
            $this->body = ['message' => 'Media not found'];

            return $this;
        }

        $this->body = [
            'media' => $media,
            'values' => ['filename' => '', 'mimeType' => '', 'url' => '', 'alt' => null, 'width' => 0, 'height' => 0],
            'errors' => [],
            'saved' => $saved,
        ];

        return $this;
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(
        string $filename = '',
        string $mimeType = '',
        string $url = '',
        string $alt = '',
        int $width = 0,
        int $height = 0,
    ): static {
        $this->admin->user();
        $values = [
            'filename' => trim($filename),
            'mimeType' => trim($mimeType),
            'url' => trim($url),
            'alt' => trim($alt) === '' ? null : trim($alt),
            'width' => $width,
            'height' => $height,
        ];

        try {
            $created = $this->resource->post('app://self/media', $values);
        } catch (ValidationException $e) {
            $this->code = 422;
            $this->body = ['media' => null, 'values' => $values, 'errors' => $e->errors, 'saved' => null];

            return $this;
        } catch (PDOException $e) {
            $status = $this->errorMapper->status($e);
            if ($status === null) {
                throw $e;
            }

            $this->code = $status;
            $errors = ['_global' => [$this->errorMapper->message($e, $status)]];
            $this->body = ['media' => null, 'values' => $values, 'errors' => $errors, 'saved' => null];

            return $this;
        }

        $this->code = StatusCode::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = '/admin/media?id=' . $created->body['id'] . '&saved=created';
        $this->body = [];

        return $this;
    }
}
