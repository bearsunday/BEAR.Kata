<?php

declare(strict_types=1);

namespace MyVendor\Approval\Service\Auth;

use Aura\Sql\ExtendedPdoInterface;
use Override;

use function array_map;
use function rawurlencode;

/** Lets anyone pick a user of the `users` table. For trying the app only; enabled by APPROVAL_DEV_SIGN_IN=1. */
final class DevIdentityProvider implements IdentityProviderInterface
{
    public const string PROVIDER = 'dev';

    public function __construct(
        private readonly ExtendedPdoInterface $pdo,
    ) {
    }

    #[Override]
    public function authorizeUrl(string $state): string
    {
        return '/dev-sign-in?state=' . rawurlencode($state);
    }

    #[Override]
    public function identity(string $code): Identity|null
    {
        $email = $this->pdo->fetchValue('SELECT email FROM users WHERE id = :id', ['id' => (int) $code]);

        return $email === false || $email === null ? null : new Identity(self::PROVIDER, $code, (string) $email);
    }

    /** @return list<Member> */
    public function staff(): array
    {
        return array_map(
            static fn (array $row): Member => new Member((int) $row['id'], (string) $row['name'], (bool) $row['is_approver']),
            $this->pdo->fetchAll('SELECT id, name, is_approver FROM users ORDER BY id'),
        );
    }
}
