<?php

declare(strict_types=1);

namespace BEAR\Kata\Service\Auth;

use BEAR\Kata\Query\AuthIdentityCommandInterface;
use BEAR\Kata\Query\AuthIdentityQueryInterface;
use BEAR\Kata\Query\AuthorQueryInterface;
use Ray\MediaQuery\Exception\PdoPerformException;

use function str_contains;
use function strtolower;

final readonly class AuthorIdentityResolver
{
    public function __construct(
        private AuthIdentityQueryInterface $authIdentity,
        private AuthIdentityCommandInterface $authIdentityCmd,
        private AuthorQueryInterface $author,
    ) {
    }

    public function resolveAuthorId(AuthenticatedUser $user): int|null
    {
        $identity = $this->authIdentity->byProviderSubject($user->provider, $user->subject);
        if ($identity !== null) {
            return $identity->authorId;
        }

        $author = $user->emailTrusted ? $this->author->byEmail($user->email) : null;
        if ($author === null) {
            return null;
        }

        try {
            $this->authIdentityCmd->add($user->provider, $user->subject, $author->id, $user->email, $user->name);
        } catch (PdoPerformException $e) {
            if (! $this->isUniqueIdentityViolation($e)) {
                throw $e;
            }

            $identity = $this->authIdentity->byProviderSubject($user->provider, $user->subject);
            if ($identity !== null) {
                return $identity->authorId;
            }

            throw $e;
        }

        return $author->id;
    }

    private function isUniqueIdentityViolation(PdoPerformException $e): bool
    {
        $message = strtolower($e->getMessage());

        return str_contains($message, 'uq_auth_identities_provider_subject')
            || str_contains($message, 'duplicate')
            || str_contains($message, 'unique constraint')
            || str_contains($message, 'unique violation');
    }
}
