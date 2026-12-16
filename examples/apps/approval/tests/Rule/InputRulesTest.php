<?php

declare(strict_types=1);

namespace MyVendor\Approval\Rule;

use BEAR\Resource\Code;
use BEAR\Resource\Exception\BadRequestException;
use BEAR\Resource\Exception\JsonSchemaException;
use BEAR\Resource\Exception\ParameterException;
use MyVendor\Approval\Exception\UnauthenticatedException;
use PHPUnit\Framework\Attributes\DataProvider;

use function str_repeat;

/** Rules of stories.md that the input JSON Schemas decide: lengths, ranges, required comments. */
final class InputRulesTest extends RuleTestCase
{
    /** @return array<string, array{array<string, mixed>}> */
    public static function acceptedDrafts(): array
    {
        return [
            '題名は 50 文字まで' => [['title' => str_repeat('題', 50), 'body' => '内容', 'amount' => 1]],
            '内容は 1,000 文字まで' => [['title' => '題名', 'body' => str_repeat('内', 1000), 'amount' => 1]],
            '金額は 0 円から' => [['title' => '題名', 'body' => '内容', 'amount' => 0]],
            '金額は 10 億円まで' => [['title' => '題名', 'body' => '内容', 'amount' => 1_000_000_000]],
        ];
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function rejectedDrafts(): array
    {
        return [
            '題名が空' => [['title' => '', 'body' => '内容', 'amount' => 1]],
            '題名が 51 文字' => [['title' => str_repeat('題', 51), 'body' => '内容', 'amount' => 1]],
            '内容が空' => [['title' => '題名', 'body' => '', 'amount' => 1]],
            '内容が 1,001 文字' => [['title' => '題名', 'body' => str_repeat('内', 1001), 'amount' => 1]],
            '金額が負' => [['title' => '題名', 'body' => '内容', 'amount' => -1]],
            '金額が 10 億円を超える' => [['title' => '題名', 'body' => '内容', 'amount' => 1_000_000_001]],
        ];
    }

    public function testNonNumericAmountIsRejected(): void
    {
        $this->expectException(BadRequestException::class);

        $this->resource(self::APPLICANT)->post('app://self/requests', ['title' => '題名', 'body' => '内容', 'amount' => 'abc']);
    }

    public function testMissingAmountIsRejected(): void
    {
        $this->expectException(ParameterException::class);

        $this->resource(self::APPLICANT)->post('app://self/requests', ['title' => '題名', 'body' => '内容']);
    }

    /** @param array<string, mixed> $input */
    #[DataProvider('acceptedDrafts')]
    public function testDraftIsAccepted(array $input): void
    {
        $ro = $this->resource(self::APPLICANT)->post('app://self/requests', $input);

        $this->assertSame(Code::CREATED, $ro->code);
    }

    /** @param array<string, mixed> $input */
    #[DataProvider('rejectedDrafts')]
    public function testDraftIsRejected(array $input): void
    {
        $this->expectException(JsonSchemaException::class);

        $this->resource(self::APPLICANT)->post('app://self/requests', $input);
    }

    public function testUpdateKeepsOmittedFieldsAndChecksTheOnesSent(): void
    {
        $resource = $this->resource(self::APPLICANT);
        $resource->put('app://self/request-edit', ['requestId' => self::DRAFT, 'amount' => 0]);
        $ro = $resource->get('app://self/request', ['requestId' => self::DRAFT]);

        $this->assertSame(0, $this->body($ro, 'amount'));
        $this->assertSame('研修参加費', $this->body($ro, 'title'));
    }

    public function testUpdateRejectsAnEmptyTitle(): void
    {
        $this->expectException(JsonSchemaException::class);

        $this->resource(self::APPLICANT)->put('app://self/request-edit', ['requestId' => self::DRAFT, 'title' => '']);
    }

    /** @return array<string, array{string}> */
    public static function decisions(): array
    {
        return ['却下' => ['request-reject'], '差し戻し' => ['request-return']];
    }

    #[DataProvider('decisions')]
    public function testRejectionAndReturnNeedAComment(string $resourceName): void
    {
        $this->expectException(ParameterException::class);

        $this->resource(self::APPROVER)->put("app://self/{$resourceName}", ['requestId' => self::PENDING, 'submittedAt' => self::PENDING_AT]);
    }

    #[DataProvider('decisions')]
    public function testBlankCommentIsRefused(string $resourceName): void
    {
        $this->expectException(JsonSchemaException::class);

        $this->resource(self::APPROVER)->put("app://self/{$resourceName}", ['requestId' => self::PENDING, 'submittedAt' => self::PENDING_AT, 'comment' => ' ']);
    }

    #[DataProvider('decisions')]
    public function testCommentIsAtMost500Characters(string $resourceName): void
    {
        $this->expectException(JsonSchemaException::class);

        $this->resource(self::APPROVER)->put("app://self/{$resourceName}", [
            'requestId' => self::PENDING,
            'submittedAt' => self::PENDING_AT,
            'comment' => str_repeat('理', 501),
        ]);
    }

    public function testCommentOf500CharactersIsAccepted(): void
    {
        $ro = $this->resource(self::APPROVER)->put('app://self/request-reject', [
            'requestId' => self::PENDING,
            'submittedAt' => self::PENDING_AT,
            'comment' => str_repeat('理', 500),
        ]);

        $this->assertSame(Code::SEE_OTHER, $ro->code);
    }

    public function testApprovalCommentIsOptionalButAtMost500Characters(): void
    {
        $this->expectException(JsonSchemaException::class);

        $this->resource(self::APPROVER)->put('app://self/request-approve', [
            'requestId' => self::PENDING,
            'submittedAt' => self::PENDING_AT,
            'comment' => str_repeat('理', 501),
        ]);
    }

    public function testNobodySignedInIsUnauthenticated(): void
    {
        $this->expectException(UnauthenticatedException::class);

        $this->resource(0)->get('app://self/requests');
    }
}
