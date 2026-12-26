<?php

declare(strict_types=1);

namespace MyVendor\Event\Interceptor;

use BEAR\Resource\ResourceObject;
use MyVendor\Event\Attribute\RateLimiter;
use MyVendor\Event\Service\ThrottleInterface;
use Override;
use Ray\Aop\MethodInterceptor;
use Ray\Aop\MethodInvocation;

use function assert;

final readonly class RateLimiterInterceptor implements MethodInterceptor
{
    private const int TOO_MANY_REQUESTS = 429;

    public function __construct(
        private ThrottleInterface $throttle,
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
        $ro = $invocation->getThis();
        assert($ro instanceof ResourceObject);
        $rule = $invocation->getMethod()->getAttributes(RateLimiter::class)[0]->newInstance();
        if ($this->throttle->allows($ro->uri->scheme . '://' . $ro->uri->host . $ro->uri->path, $rule->limit, $rule->interval)) {
            return $invocation->proceed();
        }

        $ro->code = self::TOO_MANY_REQUESTS;
        $ro->body = ['message' => '申込が続いたため、しばらく受け付けません。時間をおいてから申し込んでください'];

        return $ro;
    }
}
