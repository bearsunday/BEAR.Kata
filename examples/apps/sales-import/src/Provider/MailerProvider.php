<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Provider;

use Override;
use Ray\Di\Di\Named;
use Ray\Di\ProviderInterface;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mailer\Transport;

/** @implements ProviderInterface<MailerInterface> */
final readonly class MailerProvider implements ProviderInterface
{
    public function __construct(
        #[Named('mailer_dsn')]
        private string $dsn,
    ) {
    }

    #[Override]
    public function get(): MailerInterface
    {
        return new Mailer(Transport::fromDsn($this->dsn));
    }
}
