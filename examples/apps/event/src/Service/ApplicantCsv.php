<?php

declare(strict_types=1);

namespace MyVendor\Event\Service;

use DateTimeZone;
use MyVendor\Event\Entity\Application;
use Override;

use function array_map;
use function implode;
use function preg_match;
use function str_replace;

final readonly class ApplicantCsv implements ApplicantCsvInterface
{
    private const string BOM = "\u{FEFF}";
    private const string TIMEZONE = 'Asia/Tokyo';
    private const string STARTS_A_FORMULA = '/\A[=+\-@＝＋－＠\t\r\n]/u';

    /** {@inheritDoc} */
    #[Override]
    public function write(array $applications): string
    {
        $japan = new DateTimeZone(self::TIMEZONE);
        $lines = array_map(fn (Application $application): string => $this->line([
            $application->attendeeName,
            $application->email,
            $application->appliedAt->setTimezone($japan)->format('Y-m-d H:i'),
        ]), $applications);

        return self::BOM . $this->line(['名前', 'メールアドレス', '申し込んだ日時']) . implode('', $lines);
    }

    /** @param list<string> $values */
    private function line(array $values): string
    {
        return implode(',', array_map($this->quote(...), $values)) . "\r\n";
    }

    private function quote(string $value): string
    {
        $text = preg_match(self::STARTS_A_FORMULA, $value) === 1 ? "'" . $value : $value;

        return '"' . str_replace('"', '""', $text) . '"';
    }
}
