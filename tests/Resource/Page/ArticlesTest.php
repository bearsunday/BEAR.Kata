<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page;

use BEAR\Kata\AbstractPageTestCase;

use function assert;

final class ArticlesTest extends AbstractPageTestCase
{
    public function testOnGetReturnsHtmlWithArticleLinks(): void
    {
        $ro = $this->resource->get('page://self/articles');
        assert($ro instanceof Articles);

        $this->assertSame(200, $ro->code);

        $html = $ro->toString();
        $this->assertStringContainsString('<h1 class="ArticleList">Article List</h1>', $html);
        $this->assertStringContainsString('class="goArticle"', $html);
        $this->assertStringContainsString('href="/article?id=', $html);
    }

    public function testCategoryFilterShowsCategoryName(): void
    {
        $ro = $this->resource->get('page://self/articles', ['categoryId' => 1]);
        $html = $ro->toString();

        $this->assertStringContainsString('Filtered by category:', $html);
        $this->assertStringContainsString('data-status="published"', $html);
        $this->assertStringNotContainsString('data-status="draft"', $html);
    }

    public function testNextLinkAppearsWhenPageIsFull(): void
    {
        $ro = $this->resource->get('page://self/articles', ['perPage' => 5]);
        $html = $ro->toString();

        $this->assertStringContainsString('class="goNext"', $html);
        $this->assertStringContainsString('href="/articles?page=2&amp;perPage=5"', $html);
    }

    public function testPreviousLinkEscapesQueryStringAttributes(): void
    {
        $ro = $this->resource->get('page://self/articles', ['page' => 2, 'perPage' => 5]);
        $html = $ro->toString();

        $this->assertStringContainsString('class="goPrev"', $html);
        $this->assertStringContainsString('href="/articles?page=1&amp;perPage=5"', $html);
    }

    public function testStatusFilterCannotExposeDraftArticles(): void
    {
        $ro = $this->resource->get('page://self/articles', ['status' => 'draft', 'perPage' => 100]);
        $html = $ro->toString();

        $this->assertStringContainsString('data-status="published"', $html);
        $this->assertStringNotContainsString('data-status="draft"', $html);
        $this->assertStringNotContainsString('Filtered by status:', $html);
        $this->assertStringNotContainsString('<script>alert("xss")</script>Bad', $html);
    }
}
