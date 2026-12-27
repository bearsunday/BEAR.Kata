<?php

declare(strict_types=1);

namespace MyVendor\Event\Service;

use DateTimeZone;
use MyVendor\Event\Entity\Application;

use function array_map;
use function implode;
use function in_array;
use function str_replace;

/** The applicants as a CSV file a spreadsheet opens as is: a UTF-8 BOM, CRLF and every value quoted. */
final readonly class ApplicantSheet
{
    private const string BOM = "\u{FEFF}";
    private const string EOL = "\r\n";
    private const string JAPAN = 'Asia/Tokyo';

    /** A spreadsheet runs a value that begins with one of these as a formula. */
    private const array FORMULA_STARTS = ['=', '+', '-', '@', "\t", "\r"];

    /** @param list<Application> $applications */
    public function csv(array $applications): string
    {
        $japan = new DateTimeZone(self::JAPAN);
        $csv = self::BOM . $this->line(['名前', 'メールアドレス', '申し込んだ日時']);
        foreach ($applications as $application) {
            $csv .= $this->line([
                $application->attendeeName,
                $application->email,
                $application->appliedAt->setTimezone($japan)->format('Y-m-d H:i'),
            ]);
        }

        return $csv;
    }

    /** @param list<string> $values */
    private function line(array $values): string
    {
        return implode(',', array_map($this->quote(...), $values)) . self::EOL;
    }

    private function quote(string $value): string
    {
        $text = in_array($value[0] ?? '', self::FORMULA_STARTS, true) ? "'" . $value : $value;

        return '"' . str_replace('"', '""', $text) . '"';
    }
}
