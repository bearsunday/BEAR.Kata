<?php

declare(strict_types=1);

namespace BEAR\Kata\Integration;

use BEAR\Kata\Injector;
use BEAR\Kata\Service\Auth\AuthenticatedUser;
use BEAR\Kata\Service\Auth\AuthorIdentityResolver;

final class AuthIdentityMySQLTest extends AbstractMySQLTestCase
{
    public function testSubjectThatDiffersOnlyInCaseIsNotTheSameAuthor(): void
    {
        $resolver = Injector::getInstance('hal-api-app')->getInstance(AuthorIdentityResolver::class);
        $email = (string) $this->pdo->query('SELECT email FROM authors ORDER BY id LIMIT 1')->fetchColumn();

        $this->assertNotNull($resolver->resolveAuthorId($this->user('auth0|Subject', $email)));
        $this->assertNull($resolver->resolveAuthorId($this->user('auth0|subject', 'stranger@example.com')));
    }

    private function user(string $subject, string $email): AuthenticatedUser
    {
        return new AuthenticatedUser(
            id: $subject,
            email: $email,
            name: 'Name',
            provider: 'auth0',
            subject: $subject,
            emailTrusted: true,
        );
    }
}
