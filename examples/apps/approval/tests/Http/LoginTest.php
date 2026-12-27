<?php

declare(strict_types=1);

namespace MyVendor\Approval\Http;

use BEAR\Csrf\CsrfTokenInterface;
use MyVendor\Approval\Query\UserCommandInterface;
use MyVendor\Approval\Query\UserQueryInterface;
use MyVendor\Approval\Resource\Page\Login;
use MyVendor\Approval\Resource\Page\LoginCallback;
use MyVendor\Approval\Resource\Page\Logout;
use MyVendor\Approval\Service\Auth\AuthSessionInterface;
use MyVendor\Approval\Service\Auth\Identity;
use MyVendor\Approval\Service\Auth\IdentityProviderInterface;
use MyVendor\Approval\Service\Auth\Member;
use MyVendor\Approval\Service\Auth\MemberDirectory;
use MyVendor\Approval\Service\Auth\UserInterface;
use MyVendor\Approval\Service\Auth\Visitor;
use Override;
use PHPUnit\Framework\TestCase;
use Ray\MediaQuery\Result\AffectedRows;

/** The sign-in round trip with a fixed identity provider, a fixed staff list and an in-memory session. */
final class LoginTest extends TestCase
{
    public const string STATE = 'issued-state';
    public const string CODE = 'staff-code';
    private const string OUTSIDER = 'outsider-code';

    private bool $tokenCleared = false;

    public function testLoginSendsBrowserToProviderWithIssuedState(): void
    {
        $page = new Login($this->session(), $this->provider());

        $page->onGet();

        $this->assertSame(303, $page->code);
        $this->assertSame('https://idp.example/authorize?state=' . self::STATE, $page->headers['Location']);
    }

    public function testCallbackSignsStaffInAndDropsTheToken(): void
    {
        $session = $this->session();
        $page = new LoginCallback($session, $this->provider(), $this->members(), $this->token());

        $page->onGet(self::CODE, self::STATE);

        $this->assertSame(303, $page->code);
        $this->assertSame('/', $page->headers['Location']);
        $this->assertInstanceOf(Member::class, $session->currentUser());
        $this->assertTrue($this->tokenCleared);
    }

    public function testCallbackRefusesUnknownState(): void
    {
        $session = $this->session();
        $page = new LoginCallback($session, $this->provider(), $this->members(), $this->token());

        $page->onGet(self::CODE, 'forged');

        $this->assertSame(400, $page->code);
        $this->assertInstanceOf(Visitor::class, $session->currentUser());
    }

    public function testCallbackRefusesNonStaff(): void
    {
        $session = $this->session();
        $page = new LoginCallback($session, $this->provider(), $this->members(), $this->token());

        $page->onGet(self::OUTSIDER, self::STATE);

        $this->assertSame(403, $page->code);
        $this->assertInstanceOf(Visitor::class, $session->currentUser());
    }

    public function testLogoutDropsTheToken(): void
    {
        $session = $this->session();
        $session->login(new Member(1, '山田花子', false));
        $page = new Logout($session, $this->token());

        $page->onPost();

        $this->assertSame('/login', $page->headers['Location']);
        $this->assertInstanceOf(Visitor::class, $session->currentUser());
        $this->assertTrue($this->tokenCleared);
    }

    public function testStateWorksOnce(): void
    {
        $session = $this->session();

        $this->assertTrue($session->consumeState(self::STATE));
        $this->assertFalse($session->consumeState(self::STATE));
    }

    private function provider(): IdentityProviderInterface
    {
        return new class implements IdentityProviderInterface {
            #[Override]
            public function authorizeUrl(string $state): string
            {
                return 'https://idp.example/authorize?state=' . $state;
            }

            #[Override]
            public function identity(string $code): Identity|null
            {
                return new Identity('idp', $code, $code === LoginTest::CODE ? 'hanako@example.com' : 'nobody@example.net');
            }
        };
    }

    private function members(): MemberDirectory
    {
        $hanako = new Member(1, '山田花子', false);

        return new MemberDirectory(
            new class ($hanako) implements UserQueryInterface {
                public function __construct(
                    private readonly Member $member,
                ) {
                }

                #[Override]
                public function byProviderSubject(string $provider, string $subject): Member|null
                {
                    return null;
                }

                #[Override]
                public function byEmail(string $email): Member|null
                {
                    return $email === 'hanako@example.com' ? $this->member : null;
                }
            },
            new class implements UserCommandInterface {
                #[Override]
                public function bind(int $userId, string $provider, string $subject): AffectedRows
                {
                    return new AffectedRows(1);
                }
            },
        );
    }

    private function token(): CsrfTokenInterface
    {
        $test = $this;

        return new class ($test) implements CsrfTokenInterface {
            public function __construct(
                private readonly LoginTest $test,
            ) {
            }

            #[Override]
            public function issue(): string
            {
                return 'token';
            }

            #[Override]
            public function verify(string $candidate): bool
            {
                return $candidate === 'token';
            }

            #[Override]
            public function clear(): void
            {
                $this->test->tokenWasCleared();
            }
        };
    }

    public function tokenWasCleared(): void
    {
        $this->tokenCleared = true;
    }

    private function session(): AuthSessionInterface
    {
        return new class implements AuthSessionInterface {
            private UserInterface $user;
            private string|null $state = LoginTest::STATE;

            public function __construct()
            {
                $this->user = new Visitor();
            }

            #[Override]
            public function currentUser(): UserInterface
            {
                return $this->user;
            }

            #[Override]
            public function issueState(): string
            {
                return LoginTest::STATE;
            }

            #[Override]
            public function consumeState(string $state): bool
            {
                $ok = $this->state === $state;
                $this->state = null;

                return $ok;
            }

            #[Override]
            public function login(Member $member): void
            {
                $this->user = $member;
            }

            #[Override]
            public function logout(): void
            {
                $this->user = new Visitor();
            }
        };
    }
}
