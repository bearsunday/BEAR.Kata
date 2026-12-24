<?php

declare(strict_types=1);

namespace BEAR\Kata\Service\SocialLogin;

use BEAR\Kata\Fake\FakeCsrfToken;
use BEAR\Kata\Service\Auth\PhpSession;
use Override;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

use function session_id;
use function session_status;

use const PHP_SESSION_NONE;

final class NativeMemberSessionTest extends TestCase
{
    private NativeMemberSession $session;

    #[Override]
    protected function setUp(): void
    {
        $this->session = new NativeMemberSession(new PhpSession(new FakeCsrfToken()));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testVisitorWithoutACookieStartsNoSession(): void
    {
        $this->assertNull($this->session->memberId());
        $this->assertNull($this->session->consumeState('state'));
        $this->assertSame(PHP_SESSION_NONE, session_status());
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testStateReturnsItsAttemptOnce(): void
    {
        $attempt = new LoginAttempt(SocialProvider::Facebook, 'member-1');
        $state = $this->session->issueState($attempt);

        $this->assertEquals($attempt, $this->session->consumeState($state));
        $this->assertNull($this->session->consumeState($state));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testAWrongStateSpendsTheAttempt(): void
    {
        $state = $this->session->issueState(new LoginAttempt(SocialProvider::Google, null));

        $this->assertNull($this->session->consumeState('other'));
        $this->assertNull($this->session->consumeState($state));
    }

    /** Otherwise the next person at this browser would complete a link into the previous member's account. */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testLoginAndLogoutDropAPendingLink(): void
    {
        $this->session->login('member-1');
        $state = $this->session->issueState(new LoginAttempt(SocialProvider::Google, 'member-1'));
        $this->session->login('member-2');
        $this->assertNull($this->session->consumeState($state));

        $state = $this->session->issueState(new LoginAttempt(SocialProvider::Google, 'member-2'));
        $this->session->logout();
        $this->assertNull($this->session->memberId());
        $this->assertNull($this->session->consumeState($state));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testLoginRotatesTheSessionId(): void
    {
        $this->session->issueState(new LoginAttempt(SocialProvider::Google, null));
        $before = session_id();

        $this->session->login('member-1');

        $this->assertNotSame($before, session_id());
        $this->assertSame('member-1', $this->session->memberId());
    }
}
