<?php

declare(strict_types=1);

namespace MyVendor\Event\Service;

use DateTimeImmutable;
use DateTimeZone;
use Override;

use function array_filter;
use function array_map;
use function assert;
use function filter_var;
use function hash;
use function in_array;
use function is_array;
use function is_int;
use function is_string;
use function json_decode;
use function json_encode;
use function str_contains;
use function str_replace;

use const ARRAY_FILTER_USE_BOTH;
use const FILTER_VALIDATE_INT;
use const JSON_THROW_ON_ERROR;

final readonly class EventForm implements EventFormInterface
{
    private const string TIMEZONE = 'Asia/Tokyo';
    private const string LOCAL = 'Y-m-d\TH:i';
    private const array FIELDS = ['title', 'startsAt', 'endsAt', 'place', 'capacity', 'description'];
    private const array TIMES = ['startsAt', 'endsAt'];

    /** {@inheritDoc} */
    #[Override]
    public function values(array $event): array
    {
        $values = [];
        foreach (self::FIELDS as $field) {
            $value = $event[$field];
            assert(is_string($value) || is_int($value));
            $values[$field] = in_array($field, self::TIMES, true)
                ? new DateTimeImmutable((string) $value)->setTimezone(new DateTimeZone(self::TIMEZONE))->format(self::LOCAL)
                : (string) $value;
        }

        return $values;
    }

    /** {@inheritDoc} */
    #[Override]
    public function shown(array $values): string
    {
        return json_encode(array_map($this->digest(...), $values), JSON_THROW_ON_ERROR);
    }

    /** {@inheritDoc} */
    #[Override]
    public function changed(array $sent, string $shown): array
    {
        $digests = json_decode($shown, true);
        if (! is_array($digests)) {
            return $this->arguments($sent);
        }

        return $this->arguments(array_filter(
            $sent,
            fn (string|null $value, string $field): bool => $value !== null && $this->digest($value) !== ($digests[$field] ?? null),
            ARRAY_FILTER_USE_BOTH,
        ));
    }

    /** {@inheritDoc} */
    #[Override]
    public function arguments(array $sent): array
    {
        $arguments = [];
        foreach (array_filter($sent, is_string(...)) as $field => $value) {
            $arguments[$field] = match (true) {
                in_array($field, self::TIMES, true) => $this->rfc3339($value),
                // Not a number becomes 0, which the app refuses as it does any other capacity out of range.
                $field === 'capacity' => (int) filter_var($value, FILTER_VALIDATE_INT),
                default => $this->text($value),
            };
        }

        return $arguments;
    }

    /** `2027-01-16T10:00` of a datetime-local field is a time in Japan. Anything else goes to the app as it is. */
    private function rfc3339(string $value): string
    {
        if (str_contains($value, "\0")) {
            return $value;
        }

        $at = DateTimeImmutable::createFromFormat('!' . self::LOCAL, $value, new DateTimeZone(self::TIMEZONE));

        // February 30 is read as March 2.
        return $at === false || $at->format(self::LOCAL) !== $value ? $value : $at->format('Y-m-d\TH:i:sP');
    }

    private function digest(string $value): string
    {
        return hash('xxh128', $this->text($value));
    }

    /** A browser sends the line breaks of a textarea as CRLF. */
    private function text(string $value): string
    {
        return str_replace("\r\n", "\n", $value);
    }
}
