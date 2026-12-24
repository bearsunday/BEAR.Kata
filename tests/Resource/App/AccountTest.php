<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\App;

use BEAR\Kata\AbstractAppTestCase;
use BEAR\Kata\Exception\UnauthenticatedException;
use BEAR\Kata\Injector;
use BEAR\Kata\Service\SocialLogin\MemberSessionInterface;

use function json_decode;

use const JSON_THROW_ON_ERROR;

final class AccountTest extends AbstractAppTestCase
{
    private MemberSessionInterface $session;

    protected function setUp(): void
    {
        parent::setUp();

        $this->session = Injector::getInstance('test-hal-api-app')->getInstance(MemberSessionInterface::class);
    }

    protected function tearDown(): void
    {
        $this->session->logout();
    }

    public function testMemberReadsTheirOwnAccount(): void
    {
        $this->session->login('member-1');

        $ro = $this->resource->get('app://self/account');
        $json = json_decode($ro->toString(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('private, no-store, no-cache, must-revalidate', $ro->headers['Cache-Control']);
        $this->assertSame('member-1', $json['id']);
        $this->assertSame(['google'], $json['linked']);
        $this->assertStringNotContainsString('returning-reader', $ro->toString());
    }

    public function testVisitorIsRefusedEvenWithAMemberId(): void
    {
        $this->expectException(UnauthenticatedException::class);

        $this->resource->get('app://self/account', ['id' => 'member-1', 'memberId' => 'member-1']);
    }
}
