<?php

declare(strict_types=1);

namespace MyVendor\Event\Attribute;

use Attribute;

/** The method answers only a signed-in organizer. Put it before #[JsonSchema]: a visitor is told to sign in, not what is wrong with the input. */
#[Attribute(Attribute::TARGET_METHOD)]
final class OrganizerOnly
{
}
