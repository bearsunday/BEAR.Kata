<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page\Admin;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Kata\Exception\ValidationException;
use BEAR\Kata\Resource\App\MediaUpload as UploadResource;
use BEAR\Kata\Service\Auth\AdminGuard;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Koriym\FileUpload\ErrorFileUpload;
use Koriym\FileUpload\FileUpload;
use Koriym\HttpConstants\ResponseHeader;
use Koriym\HttpConstants\StatusCode;
use Ray\InputQuery\Attribute\InputFile;

use function trim;

/** @property array{alt: string, errors: array<string, list<string>>, deleted: bool}|array{} $body */
#[NoHttpCache]
class MediaUpload extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
        private readonly AdminGuard $admin,
    ) {
    }

    public function onGet(int $deleted = 0): static
    {
        $this->admin->user();
        $this->body = ['alt' => '', 'errors' => [], 'deleted' => $deleted === 1];

        return $this;
    }

    /**
     * The file is checked here, where it arrives: `app://self/media-upload` receives a
     * ready-made `FileUpload`, and its `#[InputFile]` no longer looks into the bytes.
     */
    #[SameOrigin]
    #[CsrfToken]
    public function onPost(
        #[InputFile(
            maxSize: UploadResource::MAX_UPLOAD_BYTES,
            allowedTypes: UploadResource::ALLOWED_MIME_TYPES,
            allowedExtensions: UploadResource::ALLOWED_EXTENSIONS,
        )]
        FileUpload|ErrorFileUpload $file,
        string $alt = '',
    ): static {
        $this->admin->user();
        $alt = trim($alt);

        try {
            $uploaded = $this->resource->post('app://self/media-upload', [
                'file' => $file,
                'alt' => $alt === '' ? null : $alt,
            ]);
        } catch (ValidationException $e) {
            $this->code = 422;
            $this->body = ['alt' => $alt, 'errors' => $e->errors, 'deleted' => false];

            return $this;
        }

        if ($uploaded->code !== Code::CREATED) {
            $this->code = $uploaded->code === Code::BAD_REQUEST ? 422 : $uploaded->code;
            $this->body = ['alt' => $alt, 'errors' => ['file' => [(string) $uploaded->body['message']]], 'deleted' => false];

            return $this;
        }

        $this->code = StatusCode::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = '/admin/media?id=' . $uploaded->body['id'] . '&saved=created';
        $this->body = [];

        return $this;
    }
}
