<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Notice;

use Override;
use Ray\Di\Di\Named;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Email;

/** Sends the notice through the mail server of MAILER_DSN. */
final readonly class SymfonyNoticeMailer implements NoticeMailerInterface
{
    public function __construct(
        #[Named('mailer_dsn')]
        private string $dsn,
        #[Named('notice_from')]
        private string $from,
        #[Named('notice_to')]
        private string $to,
    ) {
    }

    #[Override]
    public function send(ImportNotice $notice): void
    {
        $email = (new Email())
            ->from($this->from)
            ->to($this->to)
            ->subject($notice->subject)
            ->text($notice->body);
        (new Mailer(Transport::fromDsn($this->dsn)))->send($email);
    }
}
