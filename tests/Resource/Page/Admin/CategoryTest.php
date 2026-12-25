<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page\Admin;

use BEAR\Kata\AbstractAdminPageTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

use function preg_match;
use function uniqid;

final class CategoryTest extends AbstractAdminPageTestCase
{
    public function testCreateFormRendersWritableFields(): void
    {
        $ro = $this->resource->get('page://self/admin/category');

        $this->assertSame(200, $ro->code);
        $html = $ro->toString();
        $this->assertStringContainsString('<h1 class="AdminCategory">Create Category</h1>', $html);
        $this->assertStringContainsString('<form class="CategoryForm" method="post" action="/admin/category">', $html);
        foreach (['slug', 'name', 'description', 'parentId'] as $field) {
            $this->assertStringContainsString('name="' . $field . '"', $html);
        }
    }

    public function testCreateUpdateDeleteRoundTrip(): void
    {
        $slug = 'admin-category-' . uniqid();
        $created = $this->resource->post('page://self/admin/category', [
            'slug' => $slug,
            'name' => 'Admin Category',
            'description' => '',
            'parentId' => '1',
        ]);

        $this->assertSame(303, $created->code);
        $this->assertSame('', $created->toString());
        $location = (string) $created->headers['Location'];
        $this->assertSame(1, preg_match('#^/admin/category\?id=(\d+)&saved=created$#', $location, $matches));
        $id = (int) $matches[1];
        $category = $this->resource->get('app://self/category', ['id' => $id]);
        $this->assertSame(['id' => $id, 'slug' => $slug, 'name' => 'Admin Category', 'description' => null, 'parentId' => 1], $category->body);

        $html = $this->resource->get('page://self/admin/category', ['id' => $id, 'saved' => 'created'])->toString();
        $this->assertStringContainsString('<p class="notice">Category created.</p>', $html);
        $this->assertStringContainsString('<code>' . $slug . '</code>', $html);
        $this->assertStringNotContainsString('name="slug"', $html);
        $this->assertStringNotContainsString('<option value="' . $id . '"', $html, 'A category is not offered as its own parent');

        $updated = $this->resource->post('page://self/admin/category', [
            'id' => $id,
            'name' => 'Renamed',
            'description' => 'Described',
            'parentId' => '',
        ]);
        $this->assertSame(303, $updated->code);
        $this->assertSame('/admin/category?id=' . $id . '&saved=updated', $updated->headers['Location']);
        $category = $this->resource->get('app://self/category', ['id' => $id]);
        $this->assertSame(['id' => $id, 'slug' => $slug, 'name' => 'Renamed', 'description' => 'Described', 'parentId' => null], $category->body);

        $confirm = $this->resource->get('page://self/admin/category-delete', ['id' => $id]);
        $this->assertStringContainsString('<form class="DeleteForm" method="post" action="/admin/category-delete">', $confirm->toString());
        $deleted = $this->resource->post('page://self/admin/category-delete', ['id' => $id]);
        $this->assertSame(303, $deleted->code);
        $this->assertSame('/admin/categories?deleted=1', $deleted->headers['Location']);
        $this->assertSame(404, $this->resource->get('app://self/category', ['id' => $id])->code);
    }

    public function testInvalidCreateReturnsFormWithEscapedValues(): void
    {
        $ro = $this->resource->post('page://self/admin/category', ['slug' => 'Invalid Slug', 'name' => '<script>alert(1)</script>']);

        $this->assertSame(422, $ro->code);
        $html = $ro->toString();
        $this->assertStringContainsString('<section class="ErrorList">', $html);
        $this->assertStringContainsString('<strong>slug</strong>', $html);
        $this->assertStringContainsString('value="Invalid&#x20;Slug"', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
    }

    public function testMissingCategoryReturns404(): void
    {
        $this->assertSame(404, $this->resource->get('page://self/admin/category', ['id' => 99999])->code);
        $this->assertSame(404, $this->resource->post('page://self/admin/category', ['id' => 99999, 'name' => 'x'])->code);
        $this->assertSame(404, $this->resource->get('page://self/admin/category-delete', ['id' => 99999])->code);
        $deleted = $this->resource->post('page://self/admin/category-delete', ['id' => 99999]);
        $this->assertSame(404, $deleted->code);
        $this->assertStringContainsString('<h1>Error 404</h1>', $deleted->toString());
    }

    public function testListLinksToTheWrites(): void
    {
        $html = $this->resource->get('page://self/admin/categories', ['deleted' => 1])->toString();

        $this->assertStringContainsString('<p class="notice">Category deleted.</p>', $html);
        $this->assertStringContainsString('class="doCreateCategory" href="/admin/category"', $html);
        $this->assertStringContainsString('class="doUpdateCategory" href="/admin/category?id=1"', $html);
        $this->assertStringContainsString('class="doDeleteCategory" href="/admin/category-delete?id=1"', $html);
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
        yield 'category' => ['page://self/admin/category'];
        yield 'category-delete' => ['page://self/admin/category-delete'];
    }

    public function testMalformedParentIdReturnsFormWithErrors(): void
    {
        $slug = 'malformed-parent-' . uniqid();
        $ro = $this->resource->post('page://self/admin/category', ['slug' => $slug, 'name' => 'Typed', 'parentId' => '1garbage']);

        $this->assertSame(422, $ro->code);
        $this->assertStringContainsString('<strong>parentId</strong>', $ro->toString());
        $this->assertStringNotContainsString($slug, $this->resource->get('page://self/admin/categories')->toString());
    }
}
