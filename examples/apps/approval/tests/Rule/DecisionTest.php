<?php

declare(strict_types=1);

namespace MyVendor\Approval\Rule;

use BEAR\Resource\Code;
use BEAR\Resource\Exception\MethodNotAllowedException;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use MyVendor\Approval\Entity\Decision;
use MyVendor\Approval\Interceptor\RequiredPermissionInterceptor;
use MyVendor\Approval\Query\DecisionQueryInterface;
use MyVendor\Approval\Query\RequestQueryInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Ray\Aop\MethodInvocation;
use Ray\Aop\ReflectionMethod;
use Ray\Di\InjectorInterface;

use function array_column;
use function array_values;
use function assert;
use function count;

final class DecisionTest extends RuleTestCase
{
    private const string FIXED_NOW = '2026-01-15T09:00:00.000000Z';
    private const string APPROVER_OWN = '420b4959-6c2d-4a21-a7b0-f44d66d9b72c';

    /** @return array<string, array{string, string}> */
    public static function decisions(): array
    {
        return [
            '承認' => ['request-approve', 'approved'],
            '却下' => ['request-reject', 'rejected'],
            '差し戻し' => ['request-return', 'returned'],
        ];
    }

    #[DataProvider('decisions')]
    public function testRepeatingTheSameDecisionAddsNoHistory(string $name, string $status): void
    {
        $injector = $this->injector(self::APPROVER);
        $resource = $injector->getInstance(ResourceInterface::class);

        $first = $this->decide($resource, $name);
        $before = count($this->history($injector, self::PENDING));
        $again = $this->decide($resource, $name);

        $this->assertSame(Code::SEE_OTHER, $first->code);
        $this->assertSame(Code::SEE_OTHER, $again->code);
        $this->assertSame($before, count($this->history($injector, self::PENDING)));
        $this->assertSame($status, $this->statusOf($injector, self::PENDING));
    }

    /** @return array<string, array{string, string}> */
    public static function conflictingDecisions(): array
    {
        return [
            '却下のあとに承認' => ['request-reject', 'request-approve'],
            '差し戻しのあとに承認' => ['request-return', 'request-approve'],
            '承認のあとに却下' => ['request-approve', 'request-reject'],
            '承認のあとに差し戻し' => ['request-approve', 'request-return'],
        ];
    }

    #[DataProvider('conflictingDecisions')]
    public function testAnotherDecisionAfterwardsIsAConflict(string $first, string $second): void
    {
        $injector = $this->injector(self::APPROVER);
        $resource = $injector->getInstance(ResourceInterface::class);

        $this->decide($resource, $first);
        $ro = $this->decide($resource, $second);

        $this->assertSame(409, $ro->code);
        $this->assertCount(1, $this->history($injector, self::PENDING));
    }

    public function testDecisionRecordsWhoWhenAndComment(): void
    {
        $injector = $this->injector(self::APPROVER);

        $this->decide($injector->getInstance(ResourceInterface::class), 'request-reject');

        $last = $this->history($injector, self::PENDING)[0];
        $this->assertSame('rejected', $last->decision);
        $this->assertSame('佐藤太郎', $last->approverName);
        $this->assertSame(self::FIXED_NOW, $last->decidedAt);
        $this->assertSame('理由です', $last->comment);
    }

    public function testHistoryIsOldestFirst(): void
    {
        $injector = $this->injector(self::APPROVER);
        $submittedAt = $this->resource(self::APPLICANT)->get('app://self/request', ['requestId' => self::SUBMITTED])->body['submittedAt'];

        $ro = $injector->getInstance(ResourceInterface::class)->put('app://self/request-approve', ['requestId' => self::SUBMITTED, 'submittedAt' => $submittedAt]);

        $history = $this->history($injector, self::SUBMITTED);
        $this->assertSame(Code::SEE_OTHER, $ro->code);
        $this->assertSame(['returned', 'approved'], array_column($history, 'decision'));
        $this->assertLessThan($history[1]->decidedAt, $history[0]->decidedAt);
    }

    public function testHistoryCannotBeChanged(): void
    {
        $resource = $this->resource(self::APPROVER);

        $this->expectException(MethodNotAllowedException::class);

        $resource->put('app://self/request-history', ['requestId' => self::SUBMITTED]);
    }

    public function testHistoryCannotBeDeleted(): void
    {
        $this->expectException(MethodNotAllowedException::class);

        $this->resource(self::APPROVER)->delete('app://self/request-history', ['requestId' => self::SUBMITTED]);
    }

    public function testOwnRequestAndDraftsCannotBeDecided(): void
    {
        $resource = $this->resource(self::APPROVER);

        $own = $resource->put('app://self/request-approve', ['requestId' => self::APPROVER_OWN, 'submittedAt' => self::PENDING_AT]);
        $draft = $resource->put('app://self/request-approve', ['requestId' => self::DRAFT, 'submittedAt' => self::PENDING_AT]);

        $this->assertSame(Code::NOT_FOUND, $own->code);
        $this->assertSame(Code::NOT_FOUND, $draft->code);
    }

    public function testApplicantCannotDecide(): void
    {
        $ro = $this->resource(self::APPLICANT)->put('app://self/request-approve', ['requestId' => self::PENDING, 'submittedAt' => self::PENDING_AT]);

        $this->assertSame(Code::FORBIDDEN, $ro->code);
        $this->assertSame('この画面は承認者だけが使えます', $ro->body['message']);
    }

    public function testMethodWithoutAPermissionRuleIsRefused(): void
    {
        $interceptor = $this->injector(self::APPROVER)->getInstance(RequiredPermissionInterceptor::class);
        $ro = new class extends ResourceObject {
            public function onGet(): static
            {
                return $this;
            }
        };
        $invocation = $this->createStub(MethodInvocation::class);
        $invocation->method('getThis')->willReturn($ro);
        $invocation->method('getMethod')->willReturn(new ReflectionMethod($ro, 'onGet'));

        $result = $interceptor->invoke($invocation);

        $this->assertSame(Code::FORBIDDEN, $result->code);
    }

    private function decide(ResourceInterface $resource, string $name): ResourceObject
    {
        return $resource->put("app://self/{$name}", ['requestId' => self::PENDING, 'submittedAt' => self::PENDING_AT, 'comment' => '理由です']);
    }

    /** @return list<Decision> */
    private function history(InjectorInterface $injector, string $requestId): array
    {
        return array_values($injector->getInstance(DecisionQueryInterface::class)->list($requestId));
    }

    private function statusOf(InjectorInterface $injector, string $requestId): string
    {
        $request = $injector->getInstance(RequestQueryInterface::class)->item($requestId);
        assert($request !== null);

        return $request->status->value;
    }
}
