<?php

declare(strict_types=1);

namespace MyVendor\Approval\Rule;

use Aura\Sql\ExtendedPdo;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use Koriym\FileUpload\FileUpload;
use MyVendor\Approval\Injector;
use MyVendor\Approval\Service\Auth\Identity;
use MyVendor\Approval\Service\Auth\MemberDirectory;
use MyVendor\Approval\Story\ActorModule;
use MyVendor\Approval\Story\PersistedModule;
use PHPUnit\Framework\TestCase;
use Ray\AuraSqlModule\Exception\RollbackException;

use function array_column;
use function array_merge;
use function base64_decode;
use function copy;
use function dirname;
use function file_put_contents;
use function is_file;
use function stream_get_contents;
use function strlen;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

use const UPLOAD_ERR_OK;

/** The rules that need several people on one real SQLite database: a copy of var/db/test.sqlite3 for each test. */
final class PersistedRuleTest extends TestCase
{
    private const string DRAFT = '20f1a7f9-2b08-4d59-8a34-db81e553d85b';
    private const string SUBMITTED = 'dc663db3-035c-450e-b46a-d447aebc2c14';
    private const string FIRST_GENERATED_ID = '00000000-0000-4000-8000-000000000001';
    private const string PNG_WITH_NUL_BYTES = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';
    private const int APPLICANT = 1;
    private const int APPROVER = 2;
    private const int SECOND_APPROVER = 3;

    private string $db = '';

    /** @var list<string> */
    private array $temporaryFiles = [];

    protected function setUp(): void
    {
        $dbDir = dirname(__DIR__, 2) . '/var/db';
        if (! is_file($dbDir . '/test.sqlite3')) {
            $this->fail('No var/db/test.sqlite3. Run `composer sqlite:test`.');
        }

        $this->db = $dbDir . '/rule.sqlite3';
        copy($dbDir . '/test.sqlite3', $this->db);
    }

    protected function tearDown(): void
    {
        foreach ($this->temporaryFiles as $path) {
            @unlink($path);
        }
    }

    public function testSubmittedRequestAppearsInTheInboxAndWithdrawnOneLeaves(): void
    {
        $applicant = $this->resource(self::APPLICANT);
        $created = $applicant->post('app://self/requests', ['title' => '研修費', 'body' => '内容', 'amount' => 1000]);
        $requestId = self::FIRST_GENERATED_ID;
        $this->assertSame(Code::CREATED, $created->code);
        $this->assertNotContains($requestId, $this->inbox(self::APPROVER));

        $applicant->put('app://self/request-submit', ['requestId' => $requestId]);
        $this->assertContains($requestId, $this->inbox(self::APPROVER));
        $this->assertContains($requestId, $this->inbox(self::SECOND_APPROVER));

        $applicant->put('app://self/request-withdraw', ['requestId' => $requestId]);
        $this->assertNotContains($requestId, $this->inbox(self::APPROVER));
    }

    public function testDiscardingADraftDeletesItsFilesFromTheTable(): void
    {
        $before = $this->rows('attachments', self::DRAFT);

        $ro = $this->resource(self::APPLICANT)->delete('app://self/request-discard', ['requestId' => self::DRAFT]);

        $this->assertSame(1, $before);
        $this->assertSame(Code::SEE_OTHER, $ro->code);
        $this->assertSame(0, $this->rows('attachments', self::DRAFT));
        $this->assertSame(0, $this->rows('requests', self::DRAFT, 'id'));
    }

    public function testSubmittedRequestKeepsItsFilesWhenDiscardIsRefused(): void
    {
        $before = $this->rows('attachments', self::SUBMITTED);

        $ro = $this->resource(self::APPLICANT)->delete('app://self/request-discard', ['requestId' => self::SUBMITTED]);

        $this->assertSame(409, $ro->code);
        $this->assertSame($before, $this->rows('attachments', self::SUBMITTED));
    }

    public function testStoredBytesAreReturnedUnchanged(): void
    {
        $bytes = (string) base64_decode(self::PNG_WITH_NUL_BYTES, true);
        $path = (string) tempnam(sys_get_temp_dir(), 'png');
        $this->temporaryFiles[] = $path;
        file_put_contents($path, $bytes);
        $file = FileUpload::create(['name' => 'p.png', 'type' => 'image/png', 'size' => strlen($bytes), 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK]);
        $resource = $this->resource(self::APPLICANT);

        $resource->post('app://self/request-attach', ['requestId' => self::DRAFT, 'attachment' => $file]);
        $attachments = $resource->get('app://self/request', ['requestId' => self::DRAFT])->body['attachments'];
        $downloaded = $resource->get('app://self/attachment', ['attachmentId' => array_column($attachments, 'attachmentId')[1]]);

        $this->assertSame('image/png', $downloaded->headers['Content-Type']);
        $this->assertSame($bytes, stream_get_contents($downloaded->body));
    }

    public function testFirstSignInBindsTheIdentityAndTheNextOneFindsIt(): void
    {
        $module = new PersistedModule($this->pdo());
        $directory = Injector::getOverrideInstance('hal-api-app', $module)->getInstance(MemberDirectory::class);
        $identity = new Identity('dev', '2', 'taro@example.com');

        $first = $directory->signIn($identity);
        $again = $directory->signIn($identity);

        $this->assertNotNull($first);
        $this->assertSame(self::APPROVER, $first->userId);
        $this->assertTrue($first->isApprover);
        $this->assertEquals($first, $again);
        $this->assertNull($directory->signIn(new Identity('dev', '99', 'stranger@example.com')));
    }

    public function testDecisionAndHistoryAreRecordedTogether(): void
    {
        $this->pdo()->perform(
            'INSERT INTO decisions (id, request_id, approver_id, decision, comment, decided_at) VALUES (:id, :requestId, 2, :decision, NULL, :at)',
            ['id' => self::FIRST_GENERATED_ID, 'requestId' => self::SUBMITTED, 'decision' => 'returned', 'at' => '2020-01-01T00:00:00.000000Z'],
        );
        $submittedAt = (string) $this->pdo()->fetchValue('SELECT submitted_at FROM requests WHERE id = :id', ['id' => self::SUBMITTED]);

        $failed = false;
        try {
            $this->resource(self::APPROVER)->put('app://self/request-approve', ['requestId' => self::SUBMITTED, 'submittedAt' => $submittedAt]);
        } catch (RollbackException) {
            $failed = true;
        }

        $this->assertTrue($failed, 'The history row clashes with the existing id.');
        $this->assertSame('submitted', $this->pdo()->fetchValue('SELECT status FROM requests WHERE id = :id', ['id' => self::SUBMITTED]));
    }

    public function testSecondApproverCannotDecideAnAlreadyDecidedSubmission(): void
    {
        $submittedAt = (string) $this->pdo()->fetchValue('SELECT submitted_at FROM requests WHERE id = :id', ['id' => self::SUBMITTED]);

        $first = $this->resource(self::APPROVER)->put('app://self/request-approve', ['requestId' => self::SUBMITTED, 'submittedAt' => $submittedAt]);
        $second = $this->resource(self::SECOND_APPROVER)->put('app://self/request-reject', ['requestId' => self::SUBMITTED, 'submittedAt' => $submittedAt, 'comment' => '理由']);

        $this->assertSame(Code::SEE_OTHER, $first->code);
        $this->assertSame(409, $second->code);
        $this->assertSame(
            ['returned', 'approved'],
            $this->pdo()->fetchCol('SELECT decision FROM decisions WHERE request_id = :id ORDER BY decided_at, rowid', ['id' => self::SUBMITTED]),
        );
    }

    public function testHistoryListsDecisionsOldestFirst(): void
    {
        $submittedAt = (string) $this->pdo()->fetchValue('SELECT submitted_at FROM requests WHERE id = :id', ['id' => self::SUBMITTED]);
        $this->resource(self::APPROVER)->put('app://self/request-approve', ['requestId' => self::SUBMITTED, 'submittedAt' => $submittedAt]);

        $history = $this->resource(self::APPLICANT)->get('app://self/request-history', ['requestId' => self::SUBMITTED])->body['decisions'];

        $this->assertSame(['returned', 'approved'], array_column($history, 'decision'));
    }

    private function pdo(): ExtendedPdo
    {
        return new ExtendedPdo('sqlite:' . $this->db);
    }

    private function resource(int $userId): ResourceInterface
    {
        $module = new PersistedModule($this->pdo());
        $module->override(new ActorModule($userId));

        return Injector::getOverrideInstance('hal-api-app', $module)->getInstance(ResourceInterface::class);
    }

    /** @return list<string> */
    private function inbox(int $approverId): array
    {
        $resource = $this->resource($approverId);
        $ids = [];
        $page = 1;
        do {
            $body = $resource->get('app://self/inbox', ['page' => $page])->body;
            $ids = array_merge($ids, array_column($body['requests'], 'requestId'));
        } while (++$page <= $body['lastPage']);

        return $ids;
    }

    private function rows(string $table, string $requestId, string $column = 'request_id'): int
    {
        return (int) $this->pdo()->fetchValue("SELECT COUNT(*) FROM {$table} WHERE {$column} = :id", ['id' => $requestId]);
    }
}
