<?php

declare(strict_types=1);

namespace MyVendor\Event\Attribute;

use Attribute;

/** Put it before the other attributes: a visitor is refused before the input is looked at. */
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class OrganizerOnly
{
}
