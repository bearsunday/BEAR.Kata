<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page\Admin;

use BEAR\Kata\AbstractPageTestCase;
use BEAR\Kata\Exception\UnauthenticatedException;
use Koriym\FileUpload\ErrorFileUpload;
use PHPUnit\Framework\Attributes\DataProvider;

use const UPLOAD_ERR_NO_FILE;

final class AuthBoundaryTest extends AbstractPageTestCase
{
    public function testVisitorCannotReachAdminIndex(): void
    {
        $this->expectException(UnauthenticatedException::class);
        $this->expectExceptionCode(401);

        $this->resource->get('page://self/admin/index');
    }

    public function testVisitorCannotReachAdminArticles(): void
    {
        $this->expectException(UnauthenticatedException::class);
        $this->expectExceptionCode(401);

        $this->resource->get('page://self/admin/articles');
    }

    /** @return iterable<string, array{0: 'get'|'post', 1: string, 2: array<string, mixed>}> */
    public static function sharedResourceProvider(): iterable
    {
        foreach (['categories', 'category', 'tags', 'tag', 'authors', 'author', 'media', 'media-upload'] as $path) {
            yield 'get ' . $path => ['get', $path, []];
        }

        foreach (['category', 'tag', 'author', 'media'] as $path) {
            yield 'post ' . $path => ['post', $path, ['slug' => 'visitor', 'name' => 'Visitor']];
        }

        foreach (['category-delete', 'tag-delete', 'media-delete'] as $path) {
            yield 'get ' . $path => ['get', $path, ['id' => 1]];
            yield 'post ' . $path => ['post', $path, ['id' => 1]];
        }

        $noFile = new ErrorFileUpload(['name' => '', 'type' => '', 'size' => 0, 'tmp_name' => '', 'error' => UPLOAD_ERR_NO_FILE]);

        yield 'post mediaupload' => ['post', 'media-upload', ['file' => $noFile]];
    }

    /**
     * @param 'get'|'post'         $method
     * @param array<string, mixed> $query
     */
    #[DataProvider('sharedResourceProvider')]
    public function testVisitorCannotReachSharedResourceAdministration(string $method, string $path, array $query): void
    {
        $this->expectException(UnauthenticatedException::class);
        $this->expectExceptionCode(401);

        $this->resource->{$method}('page://self/admin/' . $path, $query);
    }
}
