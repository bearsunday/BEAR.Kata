<?php

declare(strict_types=1);

namespace MyVendor\Approval\Interceptor;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\Approval\Attribute\RequiredPermission;
use MyVendor\Approval\Service\Auth\MemberGuard;
use MyVendor\Approval\Service\Permission\PermissionPolicy;
use Override;
use Ray\Aop\MethodInterceptor;
use Ray\Aop\MethodInvocation;

use function assert;

final readonly class RequiredPermissionInterceptor implements MethodInterceptor
{
    private const string APPROVERS_ONLY = 'この画面は承認者だけが使えます';
    private const string NO_RULE = 'この操作は許可されていません';

    public function __construct(
        private MemberGuard $guard,
        private PermissionPolicy $policy,
    ) {
    }

    /** @param MethodInvocation<object> $invocation */
    #[Override]
    public function invoke(MethodInvocation $invocation): mixed
    {
        $member = $this->guard->member();
        $ro = $invocation->getThis();
        assert($ro instanceof ResourceObject);
        $rules = $invocation->getMethod()->getAttributes(RequiredPermission::class);
        if ($rules === []) {
            return $this->refuse($ro, self::NO_RULE);
        }

        if (! $this->policy->allows($member, $rules[0]->newInstance()->permission)) {
            return $this->refuse($ro, self::APPROVERS_ONLY);
        }

        return $invocation->proceed();
    }

    private function refuse(ResourceObject $ro, string $message): ResourceObject
    {
        $ro->code = Code::FORBIDDEN;
        $ro->body = ['message' => $message];

        return $ro;
    }
}
