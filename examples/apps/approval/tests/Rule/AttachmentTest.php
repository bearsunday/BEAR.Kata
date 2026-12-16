<?php

declare(strict_types=1);

namespace MyVendor\Approval\Rule;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use Koriym\FileUpload\ErrorFileUpload;
use Koriym\FileUpload\FileUpload;

use function base64_decode;
use function count;
use function file_put_contents;
use function filesize;
use function stream_get_contents;
use function strlen;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

use const UPLOAD_ERR_OK;

final class AttachmentTest extends RuleTestCase
{
    private const string DRAFT_ATTACHMENT = '38cd8c50-67a3-4631-8f67-5d834c0103fd';
    private const string OTHER_DRAFT_ATTACHMENT = '92a98f3c-5a15-4594-9b45-fe00fa8498e8';
    private const string PNG_1X1 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';
    private const int TEN_MB = 10_485_760;

    /** @var list<string> */
    private array $temporaryFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->temporaryFiles as $path) {
            @unlink($path);
        }
    }

    public function testPdfAndImageAreAccepted(): void
    {
        $resource = $this->resource(self::APPLICANT);

        $pdf = $resource->post('app://self/request-attach', ['requestId' => self::DRAFT, 'attachment' => $this->upload(__DIR__ . '/../fixtures/receipt.pdf', 'receipt.pdf', 'application/pdf')]);
        $png = $resource->post('app://self/request-attach', ['requestId' => self::DRAFT, 'attachment' => $this->upload($this->temporary((string) base64_decode(self::PNG_1X1, true)), 'photo.png', 'image/png')]);

        $this->assertSame(Code::SEE_OTHER, $pdf->code);
        $this->assertSame('/request?requestId=' . self::DRAFT, $pdf->headers['Location']);
        $this->assertSame(Code::SEE_OTHER, $png->code);
        $this->assertSame(3, count($this->attachments($resource, self::DRAFT)));
    }

    public function testOtherTypesAreRejected(): void
    {
        $resource = $this->resource(self::APPLICANT);

        $ro = $resource->post('app://self/request-attach', ['requestId' => self::DRAFT, 'attachment' => $this->upload(__DIR__ . '/../fixtures/note.txt', 'note.txt', 'text/plain')]);

        $this->assertSame(Code::BAD_REQUEST, $ro->code);
        $this->assertSame(1, count($this->attachments($resource, self::DRAFT)));
    }

    public function testFileOver10MbIsRejected(): void
    {
        $path = $this->temporary('%PDF-');
        $file = FileUpload::create(['name' => 'big.pdf', 'type' => 'application/pdf', 'size' => self::TEN_MB + 1, 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK], ['maxSize' => self::TEN_MB]);

        $ro = $this->resource(self::APPLICANT)->post('app://self/request-attach', ['requestId' => self::DRAFT, 'attachment' => $file]);

        $this->assertInstanceOf(ErrorFileUpload::class, $file);
        $this->assertSame(Code::BAD_REQUEST, $ro->code);
    }

    public function testSixthFileIsRefused(): void
    {
        $resource = $this->resource(self::APPLICANT);

        $ro = $resource->post('app://self/request-attach', ['requestId' => self::FIVE_FILES, 'attachment' => $this->upload(__DIR__ . '/../fixtures/receipt.pdf', 'f.pdf', 'application/pdf')]);

        $this->assertSame(409, $ro->code);
        $this->assertSame(5, count($this->attachments($resource, self::FIVE_FILES)));
    }

    public function testFilesCannotBeAddedAfterSubmission(): void
    {
        $ro = $this->resource(self::APPLICANT)->post('app://self/request-attach', ['requestId' => self::SUBMITTED, 'attachment' => $this->upload(__DIR__ . '/../fixtures/receipt.pdf', 'f.pdf', 'application/pdf')]);

        $this->assertSame(409, $ro->code);
    }

    public function testReturnedRequestAcceptsFiles(): void
    {
        $ro = $this->resource(self::APPLICANT)->post('app://self/request-attach', ['requestId' => self::RETURNED, 'attachment' => $this->upload(__DIR__ . '/../fixtures/receipt.pdf', 'f.pdf', 'application/pdf')]);

        $this->assertSame(Code::SEE_OTHER, $ro->code);
    }

    public function testOtherPeoplesRequestIsNotFound(): void
    {
        $ro = $this->resource(self::SECOND_APPROVER)->post('app://self/request-attach', ['requestId' => self::DRAFT, 'attachment' => $this->upload(__DIR__ . '/../fixtures/receipt.pdf', 'f.pdf', 'application/pdf')]);

        $this->assertSame(Code::NOT_FOUND, $ro->code);
    }

    public function testStoredFileIsServedAsADownload(): void
    {
        $ro = $this->resource(self::APPLICANT)->get('app://self/attachment', ['attachmentId' => self::DRAFT_ATTACHMENT]);

        $this->assertSame(Code::OK, $ro->code);
        $this->assertSame('application/pdf', $ro->headers['Content-Type']);
        $this->assertStringStartsWith('attachment;', $ro->headers['Content-Disposition']);
        $this->assertIsResource($ro->body);
        $this->assertSame((int) $ro->headers['Content-Length'], strlen((string) stream_get_contents($ro->body)));
    }

    public function testOtherPeoplesFileIsNotFound(): void
    {
        $ro = $this->resource(self::APPLICANT)->get('app://self/attachment', ['attachmentId' => self::OTHER_DRAFT_ATTACHMENT]);

        $this->assertSame(Code::NOT_FOUND, $ro->code);
    }

    public function testDiscardingADraftRemovesItsFiles(): void
    {
        $resource = $this->resource(self::APPLICANT);

        $ro = $resource->delete('app://self/request-discard', ['requestId' => self::DRAFT]);
        $file = $resource->get('app://self/attachment', ['attachmentId' => self::DRAFT_ATTACHMENT]);

        $this->assertSame(Code::SEE_OTHER, $ro->code);
        $this->assertSame(Code::NOT_FOUND, $file->code);
    }

    /** @return list<array<string, mixed>> */
    private function attachments(ResourceInterface $resource, string $requestId): array
    {
        /** @var list<array<string, mixed>> $files */
        $files = $resource->get('app://self/request', ['requestId' => $requestId])->body['attachments'];

        return $files;
    }

    private function upload(string $path, string $name, string $type): FileUpload|ErrorFileUpload
    {
        return FileUpload::create(
            ['name' => $name, 'type' => $type, 'size' => (int) filesize($path), 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK],
            ['maxSize' => self::TEN_MB, 'allowedTypes' => ['application/pdf', 'image/png', 'image/jpeg'], 'allowedExtensions' => ['pdf', 'png', 'jpg', 'jpeg']],
        );
    }

    private function temporary(string $bytes): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'att');
        file_put_contents($path, $bytes);
        $this->temporaryFiles[] = $path;

        return $path;
    }
}
