<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page;

use BEAR\Kata\AbstractPageTestCase;

use function assert;
use function uniqid;

final class ArticleTest extends AbstractPageTestCase
{
    public function testOnGetReturnsHtml(): void
    {
        $ro = $this->resource->get('page://self/article', ['id' => 1]);
        assert($ro instanceof Article);

        $this->assertSame(200, $ro->code);

        $html = $ro->toString();
        $this->assertSame($html, $ro->view);
    }

    public function testHtmlStructureFollowsAlpsConventions(): void
    {
        $ro = $this->resource->get('page://self/article', ['id' => 1]);
        $html = $ro->toString();

        $this->assertStringContainsString('<!DOCTYPE html>', $html);
        $this->assertStringContainsString('<link rel="profile" href="/profile/alps.json">', $html);
        $this->assertStringContainsString('<link rel="stylesheet" href="/css/level3.css">', $html);
        $this->assertStringContainsString('<header>', $html);
        $this->assertStringContainsString('<main>', $html);
        $this->assertStringContainsString('<nav class="Related">', $html);
        $this->assertStringContainsString('<footer>', $html);
    }

    public function testArticleAlpsClassesArePresent(): void
    {
        $ro = $this->resource->get('page://self/article', ['id' => 1]);
        $html = $ro->toString();

        $this->assertStringContainsString('<article class="Article">', $html);
        $this->assertStringContainsString('class="title"', $html);
        $this->assertStringContainsString('class="status"', $html);
        $this->assertStringContainsString('class="publishedAt"', $html);
        $this->assertStringContainsString('class="slug"', $html);
        $this->assertStringContainsString('class="body"', $html);
        $this->assertStringContainsString('class="Author"', $html);
        $this->assertStringContainsString('class="Category"', $html);
    }

    public function testNavLinksUseAlpsTransitionIds(): void
    {
        $ro = $this->resource->get('page://self/article', ['id' => 1]);
        $html = $ro->toString();

        $this->assertStringContainsString('class="goArticleList"', $html);
        $this->assertStringContainsString('class="goAuthor"', $html);
        $this->assertStringContainsString('class="goCategory"', $html);
    }

    public function testArticleFieldsAreEscaped(): void
    {
        $this->resource->put('app://self/article', [
            'id' => 51,
            'title' => '<script>alert("xss")</script>Bad',
            'body' => 'Escaping sample body.',
            'excerpt' => 'Excerpt with <em>html</em> and & ampersand.',
            'status' => 'published',
        ]);
        $ro = $this->resource->get('page://self/article', ['id' => 51]);
        $html = $ro->toString();

        $this->assertStringNotContainsString('<script>alert("xss")</script>Bad', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString('Excerpt with &lt;em&gt;html&lt;/em&gt; and &amp; ampersand.', $html);
    }

    public function testBodyHtmlIsRawOutput(): void
    {
        $ro = $this->resource->get('page://self/article', ['id' => 1]);
        $html = $ro->toString();

        $this->assertStringContainsString('<div class="body"><p>Lorem ipsum', $html);
    }

    public function testMarkdownBodyEscapesRawHtmlAndUnsafeLinks(): void
    {
        $created = $this->resource->post('app://self/article', [
            'slug' => 'unsafe-markdown-' . uniqid(),
            'title' => 'Unsafe markdown regression',
            'body' => "<script>alert(1)</script>\n\n[bad](javascript:alert(1))\n\n**safe**",
            'authorId' => 1,
            'categoryId' => 1,
            'status' => 'published',
        ]);
        $this->assertSame(201, $created->code);

        $ro = $this->resource->get('page://self/article', ['id' => $created->body['id']]);
        $html = $ro->toString();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('href="javascript:alert(1)"', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('<a>bad</a>', $html);
        $this->assertStringContainsString('<strong>safe</strong>', $html);
    }

    public function testDraftReturns404(): void
    {
        $draft = $this->resource->get('app://self/article', ['id' => 6]);
        $this->assertSame('draft', $draft->body['status']);

        $ro = $this->resource->get('page://self/article', ['id' => 6]);

        $this->assertSame(404, $ro->code);
        $this->assertSame(['message' => 'Article not found'], $ro->body);
        $this->assertStringNotContainsString((string) $draft->body['slug'], $ro->toString());
    }

    public function testNotFoundReturns404(): void
    {
        $ro = $this->resource->get('page://self/article', ['id' => 99999]);

        $this->assertSame(404, $ro->code);
    }

    public function testNotFoundRendersErrorTemplate(): void
    {
        $ro = $this->resource->get('page://self/article', ['id' => 99999]);
        $html = $ro->toString();

        $this->assertStringContainsString('<h1>Error 404</h1>', $html);
        $this->assertStringContainsString('An unexpected error occurred.', $html);
        $this->assertStringNotContainsString('<article class="Article">', $html);
    }

    public function testCssLevelDefaultsToThreeAndIsOverridableByQuery(): void
    {
        $defaultRo = $this->resource->get('page://self/article', ['id' => 1]);
        $defaultHtml = $defaultRo->toString();
        $this->assertStringContainsString('href="/css/level3.css"', $defaultHtml);
        $this->assertStringContainsString('<strong>level3</strong>', $defaultHtml);

        $level2Ro = $this->resource->get('page://self/article', ['id' => 1, 'css' => 2]);
        $level2Html = $level2Ro->toString();
        $this->assertStringContainsString('href="/css/level2.css"', $level2Html);
        $this->assertStringContainsString('<strong>level2</strong>', $level2Html);
    }

    public function testInvalidCssLevelFallsBackToDefault(): void
    {
        $ro = $this->resource->get('page://self/article', ['id' => 1, 'css' => 99]);
        $html = $ro->toString();

        $this->assertStringContainsString('href="/css/level3.css"', $html);
    }
}
