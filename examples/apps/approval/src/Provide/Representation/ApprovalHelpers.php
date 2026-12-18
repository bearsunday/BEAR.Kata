<?php

declare(strict_types=1);

namespace MyVendor\Approval\Provide\Representation;

use BEAR\Csrf\Html\CsrfHiddenInput;
use DateTimeImmutable;
use DateTimeZone;
use MyVendor\Approval\Service\Auth\Member;
use MyVendor\Approval\Service\Auth\UserInterface;
use Qiq\Helper\Html\HtmlHelpers;

use function ceil;
use function number_format;

/** Qiq's HTML helpers plus the words, formats and sign-in state the templates share. */
final class ApprovalHelpers extends HtmlHelpers
{
    private const array STATUS_WORDS = [
        'draft' => '下書き',
        'submitted' => '判断待ち',
        'approved' => '承認済み',
        'rejected' => '却下',
        'returned' => '差し戻し',
        'withdrawn' => '取り下げ',
    ];
    private const array DECISION_WORDS = [
        'approved' => '承認',
        'rejected' => '却下',
        'returned' => '差し戻し',
    ];
    private const string JAPAN = 'Asia/Tokyo';
    private const int BYTES_PER_KB = 1024;

    public function __construct(
        private readonly CsrfHiddenInput $csrfHiddenInput,
        private readonly UserInterface $user,
    ) {
        parent::__construct();
    }

    /** Already escaped: emit it raw, as `{{= csrfField() }}`. */
    public function csrfField(): string
    {
        return ($this->csrfHiddenInput)();
    }

    public function signedInName(): string|null
    {
        return $this->user instanceof Member ? $this->user->name : null;
    }

    public function isApprover(): bool
    {
        return $this->user instanceof Member && $this->user->isApprover;
    }

    public function amount(int $amount): string
    {
        return number_format($amount);
    }

    public function statusWord(string $status): string
    {
        return self::STATUS_WORDS[$status] ?? $status;
    }

    public function decisionWord(string $decision): string
    {
        return self::DECISION_WORDS[$decision] ?? $decision;
    }

    /** `2026-01-06T03:26:32.000000Z` as `2026-01-06 12:26`. */
    public function japanTime(string $utc): string
    {
        return (new DateTimeImmutable($utc))->setTimezone(new DateTimeZone(self::JAPAN))->format('Y-m-d H:i');
    }

    public function kilobytes(int $bytes): string
    {
        return (int) ceil($bytes / self::BYTES_PER_KB) . ' KB';
    }
}
