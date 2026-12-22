<?php

declare(strict_types=1);

namespace BEAR\Kata\Service;

use BEAR\Kata\Entity\Article;
use BEAR\Kata\Input\ArticleCreateInput;
use BEAR\Kata\Input\ArticleUpdateInput;
use BEAR\Kata\Query\ArticleCommandInterface;
use BEAR\Kata\Query\ArticleQueryInterface;
use BEAR\Kata\Query\ArticleTagCommandInterface;
use DateTimeInterface;
use Ray\AuraSqlModule\Annotation\Transactional;

use function assert;

/**
 * Writes an article and its tag links in one transaction.
 *
 * Only a PDOException rolls back, so callers convert and check values first:
 * `$publishedAt` is `$input->publishedAt` in UTC.
 */
class ArticleWriter
{
    public function __construct(
        private readonly ArticleQueryInterface $article,
        private readonly ArticleCommandInterface $articleCmd,
        private readonly ArticleTagCommandInterface $articleTagCmd,
    ) {
    }

    #[Transactional]
    public function create(ArticleCreateInput $input, DateTimeInterface|null $publishedAt): Article
    {
        $this->articleCmd->add(
            $input->slug,
            $input->title,
            $input->body,
            $input->excerpt,
            $input->status,
            $publishedAt,
            $input->authorId,
            $input->categoryId,
        );

        // The unique index on slug makes the row just inserted the only match.
        $created = $this->article->bySlug($input->slug);
        assert($created !== null);
        if ($input->tagIds !== []) {
            $this->syncTags($created->id, $input->tagIds);
        }

        return $created;
    }

    /** Leaves the tag links untouched when `$input->tagIds` is null. */
    #[Transactional]
    public function update(ArticleUpdateInput $input, DateTimeInterface|null $publishedAt): void
    {
        $this->articleCmd->update(
            $input->id,
            $input->title,
            $input->body,
            $input->excerpt,
            $input->status,
            $publishedAt,
        );

        if ($input->tagIds === null) {
            return;
        }

        $this->syncTags($input->id, $input->tagIds);
    }

    /**
     * Replace the article's tag links with the given tag id list.
     *
     * @param list<int> $tagIds
     */
    private function syncTags(int $articleId, array $tagIds): void
    {
        $this->articleTagCmd->clear($articleId);
        foreach ($tagIds as $tagId) {
            $this->articleTagCmd->link($articleId, $tagId);
        }
    }
}
