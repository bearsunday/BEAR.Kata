<?php

declare(strict_types=1);

namespace MyVendor\Library\Provide\Representation;

use BEAR\Csrf\Html\CsrfHiddenInput;
use DateTimeImmutable;
use MyVendor\Library\Service\Auth\LibraryUser;
use MyVendor\Library\Service\Auth\UserInterface;
use Qiq\Helper\Html\HtmlHelpers;

/** Qiq's HTML helpers plus the words, formats and sign-in state the templates share. */
final class LibraryHelpers extends HtmlHelpers
{
    private const array AVAILABILITY_WORDS = [
        'available' => '借りられます',
        'onLoan' => '貸出中',
        'held' => '取り置き中',
    ];
    private const array DAYS_OF_WEEK = ['日', '月', '火', '水', '木', '金', '土'];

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
        return $this->user instanceof LibraryUser ? $this->user->name : null;
    }

    public function isStaff(): bool
    {
        return $this->user instanceof LibraryUser && $this->user->isStaff;
    }

    public function availabilityWord(string $availability): string
    {
        return self::AVAILABILITY_WORDS[$availability] ?? $availability;
    }

    /** `2027-02-03` as `2027年2月3日（水）`. */
    public function dateWord(string $date): string
    {
        $day = new DateTimeImmutable($date);

        return $day->format('Y年n月j日') . '（' . self::DAYS_OF_WEEK[(int) $day->format('w')] . '）';
    }
}
