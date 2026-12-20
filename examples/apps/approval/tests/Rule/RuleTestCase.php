<?php

declare(strict_types=1);

namespace MyVendor\Approval\Rule;

use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use MyVendor\Approval\Injector;
use MyVendor\Approval\Story\ActorModule;
use PHPUnit\Framework\TestCase;
use Ray\Di\InjectorInterface;

/** Calls the app resources as one user of var/fake/user.jsonl, with the fake data in memory. */
abstract class RuleTestCase extends TestCase
{
    protected const string DRAFT = '20f1a7f9-2b08-4d59-8a34-db81e553d85b';
    protected const string SUBMITTED = 'dc663db3-035c-450e-b46a-d447aebc2c14';
    protected const string RETURNED = '2d85aa35-3469-4f03-9f35-25dcb2bef991';
    protected const string APPROVED = '18fcf2eb-6b58-4e30-a1da-643a49fedea9';
    protected const string REJECTED = '0de968e6-fbf9-4828-8c1b-588620c87747';
    protected const string WITHDRAWN = '4c4bd099-068f-4db2-b3e4-1c554ab86d1c';
    protected const string FIVE_FILES = 'c07dbb2b-1218-4890-8e0c-acd31818a643';
    protected const string PENDING = '9ae11b25-a531-4861-9f51-1b1d654e5b5a';
    protected const string PENDING_AT = '2025-12-09T04:24:49.263992Z';
    protected const int APPLICANT = 1;
    protected const int APPROVER = 2;
    protected const int SECOND_APPROVER = 3;

    /** User 0 is nobody signed in. */
    protected function resource(int $userId): ResourceInterface
    {
        return $this->injector($userId)->getInstance(ResourceInterface::class);
    }

    protected function injector(int $userId): InjectorInterface
    {
        if ($userId === 0) {
            return Injector::getInstance('fake-hal-api-app');
        }

        return Injector::getOverrideInstance('fake-hal-api-app', new ActorModule($userId));
    }

    protected function body(ResourceObject $ro, string $key): mixed
    {
        /** @var array<string, mixed> $body */
        $body = $ro->body;

        return $body[$key];
    }
}
