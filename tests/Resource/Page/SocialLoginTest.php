<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page;

use BEAR\Kata\Exception\UnauthenticatedException;
use BEAR\Kata\Fake\FakeMemberSession;
use BEAR\Kata\Fake\FakeSocialClient;
use BEAR\Kata\Fake\FakeSqlQuery;
use BEAR\Kata\Injector;
use BEAR\Kata\Service\SocialLogin\LoginAttempt;
use BEAR\Kata\Service\SocialLogin\MemberSessionInterface;
use BEAR\Kata\Service\SocialLogin\SocialClients;
use BEAR\Kata\Service\SocialLogin\SocialProvider;
use BEAR\Resource\Exception\ParameterException;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ray\Di\AbstractModule;
use Ray\MediaQuery\SqlQueryInterface;

use function array_column;

final class SocialLoginTest extends TestCase
{
    private ResourceInterface $resource;
    private FakeSqlQuery $sql;
    private MemberSessionInterface $session;

    protected function setUp(): void
    {
        $this->boot(new class extends AbstractModule {
            protected function configure(): void
            {
            }
        });
    }

    public function testLoginPageOffersEveryConfiguredProvider(): void
    {
        $html = $this->resource->get('page://self/login')->toString();

        $this->assertStringContainsString('Continue with Google', $html);
        $this->assertStringContainsString('Continue with Facebook', $html);
    }

    public function testUnconfiguredProviderIsNeitherOfferedNorStarted(): void
    {
        $this->boot(new class extends AbstractModule {
            protected function configure(): void
            {
                $this->bind(SocialClients::class)->toInstance(new SocialClients([]));
            }
        });

        $html = $this->resource->get('page://self/login')->toString();
        $this->assertStringContainsString('No login service is configured.', $html);
        $this->assertStringNotContainsString('Continue with', $html);

        $start = $this->resource->post('page://self/login', ['provider' => 'google']);
        $this->assertSame(404, $start->code);
        $this->assertArrayNotHasKey('Location', $start->headers);
    }

    public function testUnknownProviderIsABadRequest(): void
    {
        $this->expectException(ParameterException::class);
        $this->resource->post('page://self/login', ['provider' => 'myspace']);
    }

    public function testFirstLoginCreatesTheMemberAndOpensTheAccount(): void
    {
        $start = $this->resource->post('page://self/login', ['provider' => 'facebook']);
        $this->assertSame(303, $start->code);
        $this->assertSame('https://example.test/facebook/authorize?state=fake-state', $start->headers['Location']);

        $callback = $this->returnFromProvider('new-person');

        $this->assertSame(303, $callback->code);
        $this->assertSame('/account', $callback->headers['Location']);
        $this->assertSame(['member_add', 'member_identity_add'], $this->writes());
        $account = $this->resource->get('page://self/account');
        $this->assertSame('private, no-store, no-cache, must-revalidate', $account->headers['Cache-Control']);
        $html = $account->toString();
        $this->assertStringContainsString('Name of new-person', $html);
        $this->assertStringContainsString('Add Google', $html);
        $this->assertStringNotContainsString('Add Facebook', $html);
        $this->assertSame('/account', $this->resource->get('page://self/login')->headers['Location']);
    }

    public function testReturningMemberIsNotRegisteredAgain(): void
    {
        $this->login('google', 'returning-reader');

        $this->assertSame([], $this->writes());
        $this->assertSame('member-1', $this->memberId());
    }

    /** @return array<string, array{array<string, string>, string}> */
    public static function refusedCallbacks(): array
    {
        return [
            'another state' => [['code' => 'new-person', 'state' => 'other'], 'cancelled or has expired'],
            'no state' => [['code' => 'new-person'], 'cancelled or has expired'],
            'cancelled at the provider' => [['error' => 'access_denied', 'state' => FakeMemberSession::STATE], 'cancelled or has expired'],
            'code the provider rejects' => [
                ['code' => FakeSocialClient::REJECTED_CODE, 'state' => FakeMemberSession::STATE],
                'could not be confirmed',
            ],
        ];
    }

    /** @param array<string, string> $query */
    #[DataProvider('refusedCallbacks')]
    public function testRefusedCallbackLogsNobodyIn(array $query, string $message): void
    {
        $this->resource->post('page://self/login', ['provider' => 'google']);

        $callback = $this->resource->get('page://self/login-callback', $query);

        $this->assertSame(401, $callback->code);
        $html = $callback->toString();
        $this->assertStringContainsString($message, $html);
        $this->assertStringNotContainsString('client_secret', $html);
        $this->assertSame([], $this->writes());
        $this->expectException(UnauthenticatedException::class);
        $this->resource->get('page://self/account');
    }

    public function testStateWorksOnce(): void
    {
        $this->login('google', 'returning-reader');

        $this->assertSame(401, $this->returnFromProvider('new-person')->code);
        $this->assertSame('member-1', $this->memberId());
    }

    public function testSameSubjectAtAnotherProviderIsAnotherMember(): void
    {
        $this->login('facebook', 'returning-reader');

        $this->assertSame(['member_add', 'member_identity_add'], $this->writes());
        $this->assertNotSame('member-1', $this->memberId());
    }

    public function testMemberAddsAProviderAndLogsInWithIt(): void
    {
        $this->login('google', 'returning-reader');

        $start = $this->resource->post('page://self/account', ['provider' => 'facebook']);
        $this->assertSame('https://example.test/facebook/authorize?state=fake-state', $start->headers['Location']);
        $this->assertSame(303, $this->returnFromProvider('same-person-at-facebook')->code);
        $this->assertSame(['member_identity_add'], $this->writes());

        $this->assertSame(303, $this->resource->post('page://self/logout')->code);
        $this->login('facebook', 'same-person-at-facebook');
        $this->assertSame('member-1', $this->memberId());
    }

    public function testIdentityOfAnotherMemberIsNotMoved(): void
    {
        $this->login('facebook', 'new-person');
        $newMember = $this->memberId();
        $this->sql->resetExecLog();

        $this->resource->post('page://self/account', ['provider' => 'google']);
        $callback = $this->returnFromProvider('returning-reader');

        $this->assertSame(409, $callback->code);
        $this->assertStringContainsString('already belongs to another member', $callback->toString());
        $this->assertSame([], $this->writes());
        $this->assertSame($newMember, $this->memberId());
    }

    /** @return array<string, array{string|null}> */
    public static function sessionsOfOthers(): array
    {
        return ['nobody' => [null], 'another member' => ['member-2']];
    }

    #[DataProvider('sessionsOfOthers')]
    public function testLinkStartedByAnotherMemberIsRefused(string|null $current): void
    {
        if ($current !== null) {
            $this->session->login($current);
        }

        $this->session->issueState(LoginAttempt::start(SocialProvider::Facebook, 'member-1'));

        $callback = $this->returnFromProvider('new-person');

        $this->assertSame(401, $callback->code);
        $this->assertStringContainsString('Log in again', $callback->toString());
        $this->assertSame([], $this->writes());
    }

    public function testProviderAlreadyAddedIsNotAddedAgain(): void
    {
        $this->login('google', 'returning-reader');

        $start = $this->resource->post('page://self/account', ['provider' => 'google']);

        $this->assertSame(404, $start->code);
        $this->assertArrayNotHasKey('Location', $start->headers);
    }

    public function testVisitorCannotAddAProvider(): void
    {
        $this->expectException(UnauthenticatedException::class);
        $this->resource->post('page://self/account', ['provider' => 'google']);
    }

    private function boot(AbstractModule $module): void
    {
        $injector = Injector::getOverrideInstance('html-test-hal-api-app', $module);
        $this->resource = $injector->getInstance(ResourceInterface::class);
        $sql = $injector->getInstance(SqlQueryInterface::class);
        $this->assertInstanceOf(FakeSqlQuery::class, $sql);
        $this->sql = $sql;
        $this->session = $injector->getInstance(MemberSessionInterface::class);
    }

    private function login(string $provider, string $person): void
    {
        $this->resource->post('page://self/login', ['provider' => $provider]);
        $this->assertSame(303, $this->returnFromProvider($person)->code);
    }

    private function returnFromProvider(string $person): ResourceObject
    {
        return $this->resource->get('page://self/login-callback', ['code' => $person, 'state' => FakeMemberSession::STATE]);
    }

    private function memberId(): string
    {
        return $this->resource->get('page://self/account')->body['member']->id;
    }

    /** @return list<string> */
    private function writes(): array
    {
        return array_column($this->sql->execLog, 'sqlId');
    }
}
