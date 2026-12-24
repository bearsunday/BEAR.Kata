<?php

declare(strict_types=1);

namespace BEAR\Kata\Service\SocialLogin;

use BEAR\Kata\Entity\Member;
use BEAR\Kata\Query\MemberCommandInterface;
use BEAR\Kata\Query\MemberIdentityCommandInterface;
use BEAR\Kata\Query\MemberQueryInterface;
use PDOException;
use Ray\AuraSqlModule\Annotation\Transactional;
use Ray\AuraSqlModule\Exception\RollbackException;

use function assert;
use function bin2hex;
use function mb_substr;
use function random_bytes;
use function trim;

class MemberRegistrar
{
    private const int NAME_LENGTH = 100;
    private const string DEFAULT_NAME = 'Member';

    public function __construct(
        private readonly MemberQueryInterface $member,
        private readonly MemberCommandInterface $memberCmd,
        private readonly MemberIdentityCommandInterface $memberIdentityCmd,
    ) {
    }

    /** The member this identity belongs to; the first login creates one. */
    public function signIn(SocialIdentity $identity): Member
    {
        $member = $this->owner($identity);
        if ($member !== null) {
            return $member;
        }

        try {
            return $this->register($identity);
        } catch (RollbackException $e) {
            // Two first logins at once: the primary key let only one through.
            return $this->owner($identity) ?? throw $e;
        }
    }

    /** False when the identity already belongs to another member. */
    public function link(string $memberId, SocialIdentity $identity): bool
    {
        $owner = $this->owner($identity);
        if ($owner === null) {
            try {
                $this->memberIdentityCmd->add($identity->provider->value, $identity->subject, $memberId);

                return true;
            } catch (PDOException $e) {
                $owner = $this->owner($identity) ?? throw $e;
            }
        }

        return $owner->id === $memberId;
    }

    #[Transactional]
    public function register(SocialIdentity $identity): Member
    {
        $id = bin2hex(random_bytes(16));
        $name = mb_substr(trim($identity->name), 0, self::NAME_LENGTH);
        $this->memberCmd->add($id, $name === '' ? self::DEFAULT_NAME : $name);
        $this->memberIdentityCmd->add($identity->provider->value, $identity->subject, $id);

        $member = $this->member->item($id);
        assert($member !== null);

        return $member;
    }

    private function owner(SocialIdentity $identity): Member|null
    {
        return $this->member->byIdentity($identity->provider->value, $identity->subject);
    }
}
