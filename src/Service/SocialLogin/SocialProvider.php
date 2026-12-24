<?php

declare(strict_types=1);

namespace BEAR\Kata\Service\SocialLogin;

/** The value is stored in member_identities.provider, so it must not change once members exist. */
enum SocialProvider: string
{
    case Google = 'google';
    case Facebook = 'facebook';
}
