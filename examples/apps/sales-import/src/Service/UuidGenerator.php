<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Service;

use Override;

use function bin2hex;
use function chr;
use function ord;
use function random_bytes;
use function sprintf;
use function substr;

final class UuidGenerator implements IdGeneratorInterface
{
    private const int VERSION_4 = 0x40;
    private const int VARIANT_RFC_4122 = 0x80;

    #[Override]
    public function next(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr(ord($bytes[6]) & 0x0f | self::VERSION_4);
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
