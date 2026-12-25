<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page\Admin;

use BEAR\Kata\AbstractAdminPageTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

use function uniqid;

final class AuthorTest extends AbstractAdminPageTestCase
{
    public function testCreateAddsAnAuthor(): void
    {
        $form = $this->resource->get('page://self/admin/author')->toString();
        $this->assertStringContainsString('<form class="AuthorForm" method="post" action="/admin/author">', $form);

        $email = uniqid('author-') . '@example.com';
        $created = $this->resource->post('page://self/admin/author', ['name' => 'New Author', 'email' => $email, 'bio' => '']);

        $this->assertSame(303, $created->code);
        $this->assertSame('/admin/authors?saved=created', $created->headers['Location']);
        $list = $this->resource->get('page://self/admin/authors', ['saved' => 'created'])->toString();
        $this->assertStringContainsString('<p class="notice">Author created.</p>', $list);
        $this->assertStringContainsString($email, $list);
    }

    /** The email decides who signs in as the author, so a posted one is ignored. */
    public function testOwnProfileCanBeUpdatedExceptTheEmail(): void
    {
        $before = $this->resource->get('app://self/author', ['id' => 1])->body;
        $form = $this->resource->get('page://self/admin/author', ['id' => 1])->toString();
        $this->assertStringContainsString('value="Evelyn&#x20;Moore"', $form);
        $this->assertStringNotContainsString('name="email"', $form);

        $updated = $this->resource->post('page://self/admin/author', [
            'id' => 1,
            'name' => 'Evelyn M.',
            'email' => 'someone-else@example.com',
            'bio' => 'New bio',
        ]);

        $this->assertSame(303, $updated->code);
        $this->assertSame('/admin/author?id=1&saved=updated', $updated->headers['Location']);
        $after = $this->resource->get('app://self/author', ['id' => 1])->body;
        $this->assertSame(['id' => 1, 'name' => 'Evelyn M.', 'email' => $before['email'], 'bio' => 'New bio'], $after);

        $this->resource->put('app://self/author', $before);
    }

    /** An author's email decides who signs in as that author, so only the author may change it. */
    public function testOtherAuthorsProfileReturns403(): void
    {
        $before = $this->resource->get('app://self/author', ['id' => 2])->body;

        $form = $this->resource->get('page://self/admin/author', ['id' => 2]);
        $this->assertSame(403, $form->code);
        $this->assertStringContainsString('<h1>Error 403</h1>', $form->toString());
        $ro = $this->resource->post('page://self/admin/author', ['id' => 2, 'name' => 'Taken over', 'email' => 'attacker@example.com']);

        $this->assertSame(403, $ro->code);
        $this->assertSame($before, $this->resource->get('app://self/author', ['id' => 2])->body);
    }

    public function testInvalidEmailReturnsFormWithErrors(): void
    {
        $ro = $this->resource->post('page://self/admin/author', ['name' => 'Typed', 'email' => 'not-an-email']);

        $this->assertSame(422, $ro->code);
        $html = $ro->toString();
        $this->assertStringContainsString('<strong>email</strong>', $html);
        $this->assertStringContainsString('value="Typed"', $html);
    }

    public function testMissingAuthorReturns404(): void
    {
        $this->assertSame(404, $this->resource->get('page://self/admin/author', ['id' => 99999])->code);
        $this->assertSame(404, $this->resource->post('page://self/admin/author', ['id' => 99999])->code);
    }

    public function testListOffersOnlyTheOwnProfileForEditing(): void
    {
        $html = $this->resource->get('page://self/admin/authors')->toString();

        $this->assertStringContainsString('class="doCreateAuthor" href="/admin/author"', $html);
        $this->assertStringContainsString('class="doUpdateAuthor" href="/admin/author?id=1"', $html);
        $this->assertStringNotContainsString('href="/admin/author?id=2"', $html);
    }

    #[DataProvider('missing')]
    public function testNotFoundRendersErrorTemplate(string $uri): void
    {
        $ro = $this->resource->get($uri, ['id' => 99999]);

        $this->assertSame(404, $ro->code);
        $this->assertStringContainsString('<h1>Error 404</h1>', $ro->toString());
        $this->assertSame(404, $ro->code);
    }

    /** @return iterable<string, array{string}> */
    public static function missing(): iterable
    {
        yield 'author' => ['page://self/admin/author'];
    }
}
