<?php

declare(strict_types=1);

/**
 * Writes one response schema per ALPS state to var/json_schema/, and the input schemas to var/json_validate/.
 * Every length and range is a rule of stories.md, written here once for both.
 */

const DRAFT = 'https://json-schema.org/draft/2020-12/schema';
const UUID = '^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$';
const PER_PAGE = 20;

$text = static fn (string $description, int $max): array => ['type' => 'string', 'description' => $description, 'minLength' => 1, 'maxLength' => $max];
$time = static fn (string $description): array => ['type' => 'string', 'description' => $description, 'format' => 'date-time'];
$count = static fn (string $description, int $min, int|null $max = null): array => ['type' => 'integer', 'description' => $description, 'minimum' => $min] + ($max === null ? [] : ['maximum' => $max]);
$choice = static fn (string $description, array $values): array => ['type' => 'string', 'description' => $description, 'enum' => $values];

$fields = [
    'eventId' => ['type' => 'string', 'description' => 'Event ID', 'pattern' => UUID],
    'title' => $text('Event title', 60),
    'startsAt' => $time('Start of the event'),
    'endsAt' => $time('End of the event, on the same day in Japan'),
    'place' => $text('Place', 100),
    'description' => $text('Description in Markdown', 4000),
    'capacity' => $count('Number of seats', 1, 500),
    'remainingSeats' => $count('Seats left', 0, 500),
    'applicationCount' => $count('Number of applications', 0, 500),
    'status' => $choice('Event status', ['draft', 'published', 'closed', 'cancelled']),
    'started' => ['type' => 'boolean', 'description' => 'Whether the event has started'],
    'availability' => $choice('What an attendee sees', ['open', 'full', 'closed', 'started', 'cancelled']),
    'applicationToken' => ['type' => 'string', 'description' => 'The token in the link to the application', 'minLength' => 1],
    'attendeeName' => $text('Attendee name', 50),
    'email' => ['type' => 'string', 'description' => 'Email address', 'format' => 'email', 'maxLength' => 254],
    'appliedAt' => $time('Time of the application in UTC'),
    'page' => $count('Page number', 1),
    'lastPage' => $count('Last page number', 1),
];
$only = static fn (string ...$names): array => array_replace(array_flip($names), array_intersect_key($fields, array_flip($names)));
$object = static fn (string $title, string $description, array $properties): array => [
    '$schema' => DRAFT,
    'title' => $title,
    'description' => $description,
    'type' => 'object',
    'required' => array_keys($properties),
    'properties' => $properties,
];
$list = static fn (array $properties, int|null $max = null): array => ['type' => 'array']
    + ($max === null ? [] : ['maxItems' => $max])
    + ['items' => ['type' => 'object', 'required' => array_keys($properties), 'properties' => $properties]];

$responses = [
    'eventList' => $object('EventList', 'Events that take or took applications and have not started, nearest start first.', [
        'events' => $list($only('eventId', 'title', 'startsAt', 'place', 'availability')),
    ]),
    'event' => $object('Event', 'One event as attendees see it.', $only('eventId', 'title', 'startsAt', 'endsAt', 'place', 'description', 'capacity', 'remainingSeats', 'availability')),
    'application' => $object('Application', 'One application with its event.', $only('applicationToken', 'eventId', 'title', 'startsAt', 'endsAt', 'place', 'availability', 'attendeeName', 'email', 'appliedAt')),
    'applicationRef' => $object('ApplicationRef', 'The token of a new application.', $only('applicationToken')),
    'organizerEventList' => $object('OrganizerEventList', 'Every event in every status, latest start first.', $only('page', 'lastPage') + [
        'events' => $list($only('eventId', 'title', 'startsAt', 'status', 'started', 'applicationCount'), PER_PAGE),
    ]),
    'organizerEvent' => $object('OrganizerEvent', 'One event as organizers see it.', $only('eventId', 'title', 'startsAt', 'endsAt', 'place', 'description', 'capacity', 'remainingSeats', 'status', 'started', 'applicationCount')),
    'eventRef' => $object('EventRef', 'The id of a new event.', $only('eventId')),
    'applicantList' => $object('ApplicantList', 'Everyone who applied and has not cancelled, in application order.', $only('eventId', 'title') + [
        'applicants' => $list($only('attendeeName', 'email', 'appliedAt'), 500),
    ]),
];

// An input text of spaces alone is refused, full-width spaces too.
$notBlank = static fn (array $properties): array => array_map(
    static fn (array $property): array => $property + (isset($property['minLength']) ? ['pattern' => '\\S'] : []),
    $properties,
);
$editable = $notBlank($only('title', 'startsAt', 'endsAt', 'place', 'capacity', 'description'));
$inputs = [
    'event_create' => $object('EventCreate', 'A new draft.', $editable),
    // PUT passes an argument left out as null.
    'event_update' => ['required' => []] + $object('EventUpdate', 'The fields to change; one left out or null keeps its value.', array_map(
        static fn (array $property): array => ['type' => [$property['type'], 'null']] + $property,
        $editable,
    )),
    'application_create' => ['required' => ['attendeeName', 'email']] + $object('ApplicationCreate', 'An application for one seat.', $notBlank($only('attendeeName', 'email')) + [
        'idempotencyKey' => ['type' => ['string', 'null'], 'description' => 'A UUID made for this application; sending it again with the same key gives the same link', 'pattern' => UUID],
    ]),
];

foreach (['json_schema' => $responses, 'json_validate' => $inputs] as $dir => $schemas) {
    @mkdir(dirname(__DIR__) . '/var/' . $dir, 0755, true);
    foreach ($schemas as $name => $schema) {
        $json = json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        file_put_contents(dirname(__DIR__) . "/var/{$dir}/{$name}.json", $json . "\n");
    }
}
