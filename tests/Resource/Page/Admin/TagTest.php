<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page\Admin;

use BEAR\Kata\AbstractAdminPageTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

use function uniqid;

final class TagTest extends AbstractAdminPageTestCase
{
    public function testCreateFormRendersWritableFields(): void
    {
        $html = $this->resource->get('page://self/admin/tag')->toString();

        $this->assertStringContainsString('<form class="TagForm" method="post" action="/admin/tag">', $html);
        $this->assertStringContainsString('name="slug"', $html);
        $this->assertStringContainsString('name="name"', $html);
    }

    public function testCreateAndDeleteRoundTrip(): void
    {
        $slug = 'admin-tag-' . uniqid();
        $created = $this->resource->post('page://self/admin/tag', ['slug' => $slug, 'name' => 'Admin Tag']);

        $this->assertSame(303, $created->code);
        $this->assertSame('/admin/tags?saved=created', $created->headers['Location']);
        $id = null;
        foreach ($this->resource->get('page://self/admin/tags')->body['tags'] as $tag) {
            $id = $tag->slug === $slug ? $tag->id : $id;
        }

        $this->assertIsInt($id);
        $this->assertSame('Admin Tag', $this->resource->get('app://self/tag', ['id' => $id])->body['name']);

        $confirm = $this->resource->get('page://self/admin/tag-delete', ['id' => $id]);
        $this->assertStringContainsString('<form class="DeleteForm" method="post" action="/admin/tag-delete">', $confirm->toString());
        $deleted = $this->resource->post('page://self/admin/tag-delete', ['id' => $id]);
        $this->assertSame(303, $deleted->code);
        $this->assertSame('/admin/tags?deleted=1', $deleted->headers['Location']);
        $this->assertSame(404, $this->resource->get('app://self/tag', ['id' => $id])->code);
    }

    public function testInvalidCreateReturnsFormWithErrors(): void
    {
        $ro = $this->resource->post('page://self/admin/tag', ['slug' => 'Invalid Slug', 'name' => 'Typed']);

        $this->assertSame(422, $ro->code);
        $html = $ro->toString();
        $this->assertStringContainsString('<strong>slug</strong>', $html);
        $this->assertStringContainsString('value="Typed"', $html);
    }

    public function testMissingTagReturns404(): void
    {
        $this->assertSame(404, $this->resource->get('page://self/admin/tag-delete', ['id' => 99999])->code);
        $deleted = $this->resource->post('page://self/admin/tag-delete', ['id' => 99999]);
        $this->assertSame(404, $deleted->code);
        $this->assertStringContainsString('<h1>Error 404</h1>', $deleted->toString());
    }

    public function testListLinksToTheWrites(): void
    {
        $html = $this->resource->get('page://self/admin/tags', ['saved' => 'created'])->toString();

        $this->assertStringContainsString('<p class="notice">Tag created.</p>', $html);
        $this->assertStringContainsString('class="doCreateTag" href="/admin/tag"', $html);
        $this->assertStringContainsString('class="doDeleteTag" href="/admin/tag-delete?id=1"', $html);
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
        yield 'tag-delete' => ['page://self/admin/tag-delete'];
    }
}
