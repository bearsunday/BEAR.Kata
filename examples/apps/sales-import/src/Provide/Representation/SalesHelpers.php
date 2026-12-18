<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Provide\Representation;

use BEAR\Csrf\Html\CsrfHiddenInput;
use DateTimeImmutable;
use DateTimeZone;
use Qiq\Helper\Html\HtmlHelpers;

use function number_format;

/** Qiq's HTML helpers plus the words and the formats the templates share. */
final class SalesHelpers extends HtmlHelpers
{
    private const array STATUS_WORDS = [
        'waiting' => '待っている',
        'running' => '取り込み中',
        'finished' => '終わった',
    ];
    private const string JAPAN = 'Asia/Tokyo';

    public function __construct(
        private readonly CsrfHiddenInput $csrfHiddenInput,
    ) {
        parent::__construct();
    }

    /** Already escaped: emit it raw, as `{{= csrfField() }}`. */
    public function csrfField(): string
    {
        return ($this->csrfHiddenInput)();
    }

    public function statusWord(string $status): string
    {
        return self::STATUS_WORDS[$status] ?? $status;
    }

    /** `2026-12-17T12:30:00Z` as `2026-12-17 21:30`. */
    public function japanTime(string $utc): string
    {
        return (new DateTimeImmutable($utc))->setTimezone(new DateTimeZone(self::JAPAN))->format('Y-m-d H:i');
    }

    /** 112860 as `112,860 円`. */
    public function yen(int $amount): string
    {
        return number_format($amount) . ' 円';
    }
}
