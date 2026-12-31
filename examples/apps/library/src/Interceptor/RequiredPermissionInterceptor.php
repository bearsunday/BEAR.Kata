<?php

declare(strict_types=1);

namespace MyVendor\Library\Interceptor;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\Library\Attribute\RequiredPermission;
use MyVendor\Library\Service\Auth\UserGuard;
use MyVendor\Library\Service\Permission\Permission;
use MyVendor\Library\Service\Permission\PermissionPolicy;
use Override;
use Ray\Aop\MethodInterceptor;
use Ray\Aop\MethodInvocation;

use function assert;

final readonly class RequiredPermissionInterceptor implements MethodInterceptor
{
    private const string STAFF_ONLY = 'この画面は係だけが使えます';
    private const string NO_RULE = 'この操作は許可されていません';

    public function __construct(
        private UserGuard $guard,
        private PermissionPolicy $policy,
    ) {
    }

    /**
     * @param MethodInvocation<T> $invocation
     *
     * @template T of object
     */
    #[Override]
    public function invoke(MethodInvocation $invocation): mixed
    {
        $rules = $invocation->getMethod()->getAttributes(RequiredPermission::class);
        $permission = $rules === [] ? null : $rules[0]->newInstance()->permission;
        if ($permission === Permission::Anyone) {
            return $invocation->proceed();
        }

        $user = $this->guard->user();
        if ($permission !== null && $this->policy->allows($user, $permission)) {
            return $invocation->proceed();
        }

        $ro = $invocation->getThis();
        assert($ro instanceof ResourceObject);
        $ro->code = Code::FORBIDDEN;
        $ro->body = ['message' => $permission === null ? self::NO_RULE : self::STAFF_ONLY];

        return $ro;
    }
}
