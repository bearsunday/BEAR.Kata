<?php

declare(strict_types=1);

namespace BEAR\Kata\Integration;

use BEAR\Kata\Injector;
use BEAR\Kata\Service\SocialLogin\MemberRegistrar;
use BEAR\Kata\Service\SocialLogin\SocialIdentity;
use BEAR\Kata\Service\SocialLogin\SocialProvider;

final class MemberMySQLTest extends AbstractMySQLTestCase
{
    public function testSubjectsThatDifferOnlyInCaseAreDifferentPeople(): void
    {
        $registrar = Injector::getInstance('hal-api-app')->getInstance(MemberRegistrar::class);

        $upper = $registrar->signIn(new SocialIdentity(SocialProvider::Google, 'Subject', 'Upper'));
        $lower = $registrar->signIn(new SocialIdentity(SocialProvider::Google, 'subject', 'Lower'));

        $this->assertNotSame($upper->id, $lower->id);
        $this->assertSame($upper->id, $registrar->signIn(new SocialIdentity(SocialProvider::Google, 'Subject', 'Upper'))->id);
    }
}
