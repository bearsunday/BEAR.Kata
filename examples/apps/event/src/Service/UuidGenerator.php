<?php

declare(strict_types=1);

namespace MyVendor\Event\Service;

use Override;

use function bin2hex;
use function chr;
use function hash;
use function ord;
use function random_bytes;
use function sprintf;
use function substr;

final class UuidGenerator implements IdGeneratorInterface
{
    private const int VERSION_4 = 0x40;
    private const int VERSION_8 = 0x80;
    private const int VARIANT_RFC_4122 = 0x80;

    #[Override]
    public function next(): string
    {
        return $this->format(random_bytes(16), self::VERSION_4);
    }

    #[Override]
    public function of(string $name): string
    {
        return $this->format(substr(hash('sha256', $name, true), 0, 16), self::VERSION_8);
    }

    private function format(string $bytes, int $version): string
    {
        $bytes[6] = chr(ord($bytes[6]) & 0x0f | $version);
        $bytes[8] = chr(ord($bytes[8]) & 0x3f | self::VARIANT_RFC_4122);
        $hex = bin2hex($bytes);

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20),
        );
    }
}
