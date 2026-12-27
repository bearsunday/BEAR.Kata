<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page\Admin;

use BEAR\Kata\AbstractAdminPageTestCase;
use BEAR\Kata\Resource\App\MediaUpload as UploadResource;
use Koriym\FileUpload\ErrorFileUpload;
use Koriym\FileUpload\FileUpload;
use PHPUnit\Framework\Attributes\DataProvider;
use Ray\InputQuery\Attribute\InputFile;
use ReflectionParameter;

use function array_map;
use function base64_decode;
use function file_put_contents;
use function glob;
use function mkdir;
use function preg_match;
use function putenv;
use function rmdir;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

use const UPLOAD_ERR_NO_FILE;

final class MediaTest extends AbstractAdminPageTestCase
{
    private const string PNG_1X1 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private string $uploadDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->uploadDir = sys_get_temp_dir() . '/cms_admin_upload_' . uniqid();
        mkdir($this->uploadDir);
        putenv('CMS_UPLOAD_DIR=' . $this->uploadDir);
        putenv('CMS_UPLOAD_BASE_URL=/test-uploads');
    }

    protected function tearDown(): void
    {
        putenv('CMS_UPLOAD_DIR');
        putenv('CMS_UPLOAD_BASE_URL');
        array_map(unlink(...), glob($this->uploadDir . '/*') ?: []);
        rmdir($this->uploadDir);
    }

    public function testUploadShowDeleteRoundTrip(): void
    {
        $form = $this->resource->get('page://self/admin/media-upload')->toString();
        $this->assertStringContainsString('action="/admin/media-upload" enctype="multipart/form-data"', $form);

        $path = $this->uploadDir . '/source.png';
        file_put_contents($path, base64_decode(self::PNG_1X1));
        $uploaded = $this->resource->post('page://self/admin/media-upload', ['file' => FileUpload::fromFile($path), 'alt' => 'A "dot"']);

        $this->assertSame(303, $uploaded->code);
        $this->assertSame(1, preg_match('#^/admin/media\?id=(\d+)&saved=created$#', (string) $uploaded->headers['Location'], $matches));
        $id = (int) $matches[1];
        $show = $this->resource->get('page://self/admin/media', ['id' => $id, 'saved' => 'created'])->toString();
        $this->assertStringContainsString('<p class="notice">Media created.</p>', $show);
        $this->assertStringContainsString('alt="A&#x20;&quot;dot&quot;"', $show);
        $this->assertStringContainsString('<img src="/test-uploads/', $show);
        $this->assertStringContainsString('class="doDeleteMedia"', $show);

        $confirm = $this->resource->get('page://self/admin/media-delete', ['id' => $id])->toString();
        $this->assertStringContainsString('<form class="DeleteForm" method="post" action="/admin/media-delete">', $confirm);
        $deleted = $this->resource->post('page://self/admin/media-delete', ['id' => $id]);
        $this->assertSame(303, $deleted->code);
        $this->assertSame('/admin/media-upload?deleted=1', $deleted->headers['Location']);
        $this->assertSame(404, $this->resource->get('app://self/media', ['id' => $id])->code);
    }

    public function testUploadWithoutAFileReturnsFormWithErrors(): void
    {
        $file = new ErrorFileUpload(['name' => '', 'type' => '', 'size' => 0, 'tmp_name' => '', 'error' => UPLOAD_ERR_NO_FILE]);
        $ro = $this->resource->post('page://self/admin/media-upload', ['file' => $file, 'alt' => 'Typed']);

        $this->assertSame(422, $ro->code);
        $html = $ro->toString();
        $this->assertStringContainsString('No file was uploaded', $html);
        $this->assertStringContainsString('value="Typed"', $html);
    }

    /** Without these the bytes of the uploaded file are never looked at. */
    public function testPageChecksTheFileWithTheLimitsOfTheAppResource(): void
    {
        $attribute = (new ReflectionParameter([MediaUpload::class, 'onPost'], 'file'))->getAttributes(InputFile::class)[0]->newInstance();

        $this->assertSame(UploadResource::MAX_UPLOAD_BYTES, $attribute->maxSize);
        $this->assertSame(UploadResource::ALLOWED_MIME_TYPES, $attribute->allowedTypes);
        $this->assertSame(UploadResource::ALLOWED_EXTENSIONS, $attribute->allowedExtensions);
    }

    public function testRegisterMediaHostedElsewhere(): void
    {
        $this->assertStringContainsString(
            '<form class="MediaForm" method="post" action="/admin/media">',
            $this->resource->get('page://self/admin/media')->toString(),
        );
        $created = $this->resource->post('page://self/admin/media', [
            'filename' => uniqid('hosted-') . '.png',
            'mimeType' => 'image/png',
            'url' => 'https://example.com/a.png',
            'alt' => '',
            'width' => '640',
            'height' => '480',
        ]);

        $this->assertSame(303, $created->code);
        $this->assertSame(1, preg_match('/id=(\d+)/', (string) $created->headers['Location'], $matches));
        $media = $this->resource->get('app://self/media', ['id' => (int) $matches[1]])->body;
        $this->assertSame([640, 480, null], [$media['width'], $media['height'], $media['alt']]);
    }

    public function testInvalidRegistrationReturnsFormWithErrors(): void
    {
        $ro = $this->resource->post('page://self/admin/media', ['filename' => 'a.png', 'mimeType' => '', 'url' => '/a.png']);

        $this->assertSame(422, $ro->code);
        $html = $ro->toString();
        $this->assertStringContainsString('<strong>mimeType</strong>', $html);
        $this->assertStringContainsString('value="a.png"', $html);
    }

    public function testMissingMediaReturns404(): void
    {
        $this->assertSame(404, $this->resource->get('page://self/admin/media', ['id' => 99999])->code);
        $this->assertSame(404, $this->resource->get('page://self/admin/media-delete', ['id' => 99999])->code);
        $deleted = $this->resource->post('page://self/admin/media-delete', ['id' => 99999]);
        $this->assertSame(404, $deleted->code);
        $this->assertStringContainsString('<h1>Error 404</h1>', $deleted->toString());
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
        yield 'media' => ['page://self/admin/media'];
        yield 'media-delete' => ['page://self/admin/media-delete'];
    }
}
