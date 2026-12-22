<?php

declare(strict_types=1);

namespace BEAR\Kata\Hypermedia;

use PHPUnit\Framework\Attributes\DataProvider;

use function array_diff;
use function array_keys;
use function array_values;
use function json_decode;
use function uniqid;

/**
 * Contract pin (not a story): Taxonomy nouns belong under `_embedded`,
 * Choreography verbs under `_links`. Lives apart from the workflow
 * stories so a rename on either side surfaces as a single isolated
 * failure (see docs/conventions.md §3).
 */
final class HalEnvelopeContractTest extends AbstractWorkflowTestCase
{
    public function testArticleSplitsTaxonomyAndChoreography(): void
    {
        $articles = $this->resource->get('app://self/articles', ['perPage' => 1]);
        $article = $this->follow($articles, 'goArticle', ['id' => $articles->body['items'][0]['id']]);
        $rendered = json_decode((string) $article, true);

        $this->assertIsArray($rendered);
        $this->assertSame(['author', 'category', 'tagList'], array_keys($rendered['_embedded']));
        // `self` is added by the HAL renderer; the rest are the resource's own choreography.
        $rels = array_values(array_diff(array_keys($rendered['_links']), ['self']));
        $this->assertSame(['goArticleList', 'goAuthor', 'goCategory'], $rels);
    }

    public function testArticleLinksUseItsOwnForeignKeys(): void
    {
        $created = $this->resource->post('app://self/article', [
            'slug' => 'links-' . uniqid(),
            'title' => 'Links',
            'body' => 'Body.',
            'authorId' => 2,
            'categoryId' => 3,
        ]);
        $rendered = json_decode((string) $this->resource->get('app://self/article', ['id' => $created->body['id']]), true);

        $this->assertSame('app://self/author?id=2', $rendered['_links']['goAuthor']['href']);
        $this->assertSame('app://self/category?id=3', $rendered['_links']['goCategory']['href']);
    }

    /** @param array<string, string> $expected rel => href */
    #[DataProvider('itemLinks')]
    public function testItemLinksPointAtTheRelatedResource(string $uri, array $expected): void
    {
        $rendered = json_decode((string) $this->resource->get($uri), true);

        foreach ($expected as $rel => $href) {
            $this->assertSame($href, $rendered['_links'][$rel]['href'], $rel);
        }
    }

    /** @return iterable<string, array{string, array<string, string>}> */
    public static function itemLinks(): iterable
    {
        yield 'category' => ['app://self/category?id=2', ['goArticleList' => 'app://self/articles?categoryId=2']];
        yield 'tag' => ['app://self/tag?id=2', ['goArticleList' => 'app://self/articles?tagId=2']];
        yield 'author' => ['app://self/author?id=2', ['goArticleList' => 'app://self/articles?authorId=2']];
    }
}
