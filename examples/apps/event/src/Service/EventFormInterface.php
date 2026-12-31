<?php

declare(strict_types=1);

namespace MyVendor\Event\Service;

/**
 * Between the form of an event and the app resource: the form has Japanese times and text, the app UTC and numbers.
 */
interface EventFormInterface
{
    /**
     * @param array<string, mixed> $event The body of app://self/organizer-event
     *
     * @return array<string, string> What each field of the form shows
     */
    public function values(array $event): array;

    /**
     * What the form showed, sent back with it so that changed() can tell what the organizer changed.
     *
     * @param array<string, string> $values
     */
    public function shown(array $values): string;

    /**
     * The fields the organizer changed. A field left as it was is not sent, or it would undo what another organizer has
     * changed since the form was opened.
     *
     * @param array<string, string|null> $sent
     *
     * @return array<string, string|int> The arguments of the app resource
     */
    public function changed(array $sent, string $shown): array;

    /**
     * @param array<string, string|null> $sent
     *
     * @return array<string, string|int> The arguments of the app resource
     */
    public function arguments(array $sent): array;
}
