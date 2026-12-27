<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page\Admin;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Kata\Entity\Author as AuthorEntity;
use BEAR\Kata\Exception\ValidationException;
use BEAR\Kata\Provide\Error\ExceptionStatusMapper;
use BEAR\Kata\Query\AuthorQueryInterface;
use BEAR\Kata\Service\Auth\AdminGuard;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use Koriym\HttpConstants\StatusCode;
use PDOException;

use function trim;

/**
 * Every signed-in author may add an author, but may change only their own profile.
 *
 * The first login binds an external identity to the author with the same email
 * (`AuthorIdentityResolver`), and the binding stays. So the email is set when the
 * author is created and does not change here: an unproven new address would let
 * its holder sign in as this author.
 *
 * @property array{message: string}|array{
 *     author: AuthorEntity|null,
 *     values: array{name: string, email: string, bio: string},
 *     errors: array<string, list<string>>,
 *     saved: string|null,
 * }|array{} $body
 */
#[NoHttpCache]
class Author extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
        private readonly AdminGuard $admin,
        private readonly AuthorQueryInterface $author,
        private readonly ExceptionStatusMapper $errorMapper,
    ) {
    }

    public function onGet(int|null $id = null, string|null $saved = null): static
    {
        $admin = $this->admin->user();
        $author = $id === null ? null : $this->author->item($id);
        if ($id !== null && $author?->id !== $admin->authorId()) {
            return $this->notEditable($author);
        }

        return $this->form($author, [
            'name' => $author->name ?? '',
            'email' => $author->email ?? '',
            'bio' => $author->bio ?? '',
        ], saved: $saved);
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(int|null $id = null, string $name = '', string $email = '', string $bio = ''): static
    {
        $admin = $this->admin->user();
        $author = $id === null ? null : $this->author->item($id);
        if ($id !== null && $author?->id !== $admin->authorId()) {
            return $this->notEditable($author);
        }

        $values = ['name' => trim($name), 'email' => $author->email ?? trim($email), 'bio' => trim($bio)];

        try {
            $location = $this->save($author, $values);
            if ($location === null) {
                return $this->notEditable(null);
            }
        } catch (ValidationException $e) {
            $this->code = 422;

            return $this->form($author, $values, $e->errors);
        } catch (PDOException $e) {
            $status = $this->errorMapper->status($e);
            if ($status === null) {
                throw $e;
            }

            $this->code = $status;

            return $this->form($author, $values, ['_global' => [$this->errorMapper->message($e, $status)]]);
        }

        $this->code = StatusCode::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = $location;
        $this->body = [];

        return $this;
    }

    /**
     * @param array{name: string, email: string, bio: string} $values
     *
     * @return string|null where to go next, or null when the author is gone
     */
    private function save(AuthorEntity|null $author, array $values): string|null
    {
        if ($author === null) {
            $this->resource->post('app://self/author', $values);

            // The new author's profile is theirs to edit, so there is no edit page to go to.
            return '/admin/authors?saved=created';
        }

        $updated = $this->resource->put('app://self/author', ['id' => $author->id] + $values);

        return $updated->code === StatusCode::NOT_FOUND ? null : '/admin/author?id=' . $author->id . '&saved=updated';
    }

    /**
     * @param array{name: string, email: string, bio: string} $values
     * @param array<string, list<string>>                     $errors
     */
    private function form(AuthorEntity|null $author, array $values, array $errors = [], string|null $saved = null): static
    {
        $this->body = [
            'author' => $author,
            'values' => $values,
            'errors' => $errors,
            'saved' => $saved,
        ];

        return $this;
    }

    /** @param AuthorEntity|null $author null when no such author exists */
    private function notEditable(AuthorEntity|null $author): static
    {
        $this->code = $author === null ? StatusCode::NOT_FOUND : Code::FORBIDDEN;
        $this->body = ['message' => $author === null ? 'Author not found' : 'Forbidden'];

        return $this;
    }
}
