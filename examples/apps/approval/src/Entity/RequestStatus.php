<?php

declare(strict_types=1);

namespace MyVendor\Approval\Entity;

enum RequestStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Returned = 'returned';
    case Withdrawn = 'withdrawn';

    /** The states in which the applicant may edit, attach to and submit the request. */
    public function isEditable(): bool
    {
        return $this === self::Draft || $this === self::Returned;
    }

    /** What the status says in a sentence such as 「提出済みなので直せません」. */
    public function inWords(): string
    {
        return match ($this) {
            self::Draft => '下書き',
            self::Submitted => '提出済み',
            self::Approved => '承認済み',
            self::Rejected => '却下済み',
            self::Returned => '差し戻し済み',
            self::Withdrawn => '取り下げ済み',
        };
    }
}
