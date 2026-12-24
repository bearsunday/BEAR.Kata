<?php

declare(strict_types=1);

namespace BEAR\Kata\Smoke;

use Aura\Sql\ExtendedPdoInterface;
use BEAR\Csrf\CsrfTokenInterface;
use BEAR\Csrf\Http\RequestTokenInterface;
use BEAR\Kata\Entity\Member;
use BEAR\Kata\Fake\FakeCsrfToken;
use BEAR\Kata\Fake\FakeMemberSession;
use BEAR\Kata\Fake\FakeRequestToken;
use BEAR\Kata\Fake\FakeSocialClientsProvider;
use BEAR\Kata\Query\MemberQueryInterface;
use BEAR\Kata\Service\SocialLogin\MemberSessionInterface;
use BEAR\Kata\Service\SocialLogin\SocialClients;
use BEAR\Resource\ResourceInterface;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;

use function str_repeat;

final class SocialLoginSqliteTest extends AbstractSqliteTestCase
{
    public function testFirstLoginThenReturn(): void
    {
        $resource = $this->resource('html-hal-app', $this->module());

        $this->login($resource, 'google', 'new-person');
        $resource->post('page://self/logout');
        $this->login($resource, 'google', 'new-person');

        $this->assertSame(1, $this->countRows("SELECT COUNT(*) FROM members WHERE name = 'Name of new-person'"));
        $this->assertSame('Name of new-person', $resource->get('page://self/account')->body['member']->name);
        $this->assertFalse($this->pdo->inTransaction());
    }

    public function testLongNameFitsTheColumn(): void
    {
        $this->login($this->resource('html-hal-app', $this->module()), 'google', str_repeat('長', 150));

        $this->assertSame(1, $this->countRows('SELECT COUNT(*) FROM members WHERE LENGTH(name) = 100'));
    }

    public function testTwoFirstLoginsAtOnceShareOneMember(): void
    {
        $members = $this->membersWhileAnotherRequestRegisters('new-person');
        $resource = $this->resource('html-hal-app', $this->module($members));

        $this->login($resource, 'google', 'new-person');

        $this->assertSame('winner', $resource->get('page://self/account')->body['member']->id);
        $this->assertSame(['member-1', 'winner'], $this->pdo->fetchCol('SELECT id FROM members ORDER BY id'));
        $this->assertFalse($this->pdo->inTransaction());
    }

    /** The first lookup finds nobody, and another request registers the same person right after it. */
    private function membersWhileAnotherRequestRegisters(string $subject): MemberQueryInterface
    {
        return new class ($this->pdo, $subject) implements MemberQueryInterface {
            private bool $raced = false;

            public function __construct(private readonly ExtendedPdoInterface $pdo, private readonly string $subject)
            {
            }

            public function item(string $id): Member|null
            {
                return $this->member('SELECT id, name FROM members WHERE id = :id', ['id' => $id]);
            }

            public function byIdentity(string $provider, string $subject): Member|null
            {
                if (! $this->raced) {
                    $this->raced = true;
                    $this->pdo->perform("INSERT INTO members (id, name) VALUES ('winner', 'Winner')");
                    $this->pdo->perform(
                        "INSERT INTO member_identities (provider, subject, member_id) VALUES ('google', :subject, 'winner')",
                        ['subject' => $this->subject],
                    );

                    return null;
                }

                return $this->member(
                    'SELECT m.id, m.name FROM members m JOIN member_identities i ON i.member_id = m.id'
                        . ' WHERE i.provider = :provider AND i.subject = :subject',
                    ['provider' => $provider, 'subject' => $subject],
                );
            }

            /** @param array<string, string> $values */
            private function member(string $sql, array $values): Member|null
            {
                $row = $this->pdo->fetchOne($sql, $values);

                return $row === false ? null : new Member($row['id'], $row['name']);
            }
        };
    }

    private function login(ResourceInterface $resource, string $provider, string $person): void
    {
        $resource->post('page://self/login', ['provider' => $provider]);
        $callback = $resource->get('page://self/login-callback', ['code' => $person, 'state' => FakeMemberSession::STATE]);
        $this->assertSame(303, $callback->code);
    }

    private function countRows(string $sql): int
    {
        return (int) $this->pdo->fetchValue($sql);
    }

    private function module(MemberQueryInterface|null $members = null): AbstractModule
    {
        return new class ($members) extends AbstractModule {
            public function __construct(private readonly MemberQueryInterface|null $members)
            {
                parent::__construct();
            }

            protected function configure(): void
            {
                $this->bind(CsrfTokenInterface::class)->to(FakeCsrfToken::class);
                $this->bind(RequestTokenInterface::class)->to(FakeRequestToken::class);
                $this->bind(SocialClients::class)->toProvider(FakeSocialClientsProvider::class)->in(Scope::SINGLETON);
                $this->bind(MemberSessionInterface::class)->to(FakeMemberSession::class)->in(Scope::SINGLETON);
                if ($this->members === null) {
                    return;
                }

                $this->bind(MemberQueryInterface::class)->toInstance($this->members);
            }
        };
    }
}
