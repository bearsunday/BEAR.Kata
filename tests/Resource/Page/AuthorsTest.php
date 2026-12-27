<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page;

use BEAR\Kata\AbstractPageTestCase;

use function assert;

final class AuthorsTest extends AbstractPageTestCase
{
    public function testOnGetReturnsAuthorList(): void
    {
        $ro = $this->resource->get('page://self/authors');
        assert($ro instanceof Authors);

        $this->assertSame(200, $ro->code);

        $html = $ro->toString();
        $this->assertStringContainsString('<h1 class="AuthorList">Authors</h1>', $html);
        $this->assertStringContainsString('class="goAuthor"', $html);
        $this->assertStringContainsString('href="/author?id=', $html);
    }
}
