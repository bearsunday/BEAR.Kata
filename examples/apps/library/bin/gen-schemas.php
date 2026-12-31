<?php

declare(strict_types=1);

/**
 * Writes one response schema per ALPS state to var/json_schema/, and the input schemas to var/json_validate/.
 */

const DRAFT = 'https://json-schema.org/draft/2020-12/schema';
const PER_PAGE = 20;

$id = static fn (string $description): array => ['type' => 'integer', 'description' => $description, 'minimum' => 1];
$text = static fn (string $description, int $max): array => ['type' => 'string', 'description' => $description, 'minLength' => 1, 'maxLength' => $max];
$date = static fn (string $description): array => ['type' => 'string', 'description' => $description, 'format' => 'date'];
$count = static fn (string $description, int $min): array => ['type' => 'integer', 'description' => $description, 'minimum' => $min];
$flag = static fn (string $description): array => ['type' => 'boolean', 'description' => $description];
$orNull = static fn (array $schema): array => ['type' => [$schema['type'], 'null']] + $schema;
$fields = [
    'bookId' => $id('Number on the label of the copy'),
    'title' => $text('Book title', 200),
    'author' => $text('Author', 100),
    'availability' => ['type' => 'string', 'description' => 'Whether the copy can be borrowed', 'enum' => ['available', 'onLoan', 'held']],
    'waitingCount' => $count('Number of people in the queue', 0),
    'position' => $count('Place in the queue; 1 is the next to borrow', 1),
    'holdUntil' => $date('Last day in Japan the copy is held for the person'),
    'reservationId' => $text('Reservation ID', 36),
    'loanId' => $text('Loan ID', 36),
    'lentOn' => $date('Date of the loan in Japan'),
    'dueOn' => $date('Due date in Japan'),
    'returnedOn' => $date('Date of the return in Japan'),
    'overdue' => $flag('Whether the due date has passed'),
    'borrowedByMe' => $flag('Whether the person signed in has the copy'),
    'daysOverdue' => $count('Days since the due date', 1),
    'memberId' => $id('Number on the library card'),
    'memberName' => $text('Member name', 50),
    'phone' => $text('Phone number', 20),
    'keyword' => ['type' => 'string', 'description' => 'Part of a title or of an author\'s name', 'maxLength' => 100],
    'page' => $count('Page number', 1),
    'lastPage' => $count('Last page number', 1),
    'token' => ['type' => 'string', 'description' => 'Send it as `Authorization: Bearer <token>`', 'pattern' => '^[0-9a-f]{64}$'],
    'expiresAt' => ['type' => 'string', 'description' => 'When the token ends', 'format' => 'date-time'],
];
$only = static fn (string ...$names): array => array_replace(array_flip($names), array_intersect_key($fields, array_flip($names)));
$object = static fn (array $properties): array => ['type' => 'object', 'required' => array_keys($properties), 'properties' => $properties, 'additionalProperties' => false];
$root = static fn (string $title, string $description, array $properties): array => ['$schema' => DRAFT, 'title' => $title, 'description' => $description] + $object($properties);
$list = static fn (array $properties): array => ['type' => 'array', 'items' => $object($properties)];
$hold = $orNull(['description' => 'Who the copy is held for now'] + $object($only('memberId', 'memberName', 'holdUntil')));

$responses = [
    'bookList' => $root('BookList', 'The copies that match the search word.', $only('keyword', 'page', 'lastPage') + [
        'books' => $list($only('bookId', 'title', 'author', 'availability')) + ['maxItems' => PER_PAGE],
    ]),
    // additionalProperties is false: a name of the borrower or of someone waiting never slips in.
    'book' => $root('Book', 'One copy as residents see it.', $only('bookId', 'title', 'author', 'availability') + [
        'dueOn' => $orNull($fields['dueOn']),
    ] + $only('overdue', 'waitingCount', 'borrowedByMe') + [
        'position' => $orNull($fields['position']),
        'holdUntil' => $orNull($fields['holdUntil']),
    ]),
    'myShelf' => $root('MyShelf', 'The loans and reservations of the person signed in.', [
        'loans' => $list($only('bookId', 'title', 'author', 'dueOn', 'overdue')),
        'reservations' => $list($only('reservationId', 'bookId', 'title', 'author', 'position') + ['holdUntil' => $orNull($fields['holdUntil'])]),
    ]),
    'counter' => $root('Counter', 'The copies being held now.', [
        'holds' => $list($only('bookId', 'title', 'memberId', 'memberName', 'holdUntil')),
    ]),
    'counterBook' => $root('CounterBook', 'One copy as staff see it.', $only('bookId', 'title', 'author', 'availability', 'waitingCount') + [
        'loan' => $orNull(['description' => 'The open loan'] + $object($only('loanId', 'memberId', 'memberName', 'lentOn', 'dueOn', 'overdue'))),
        'hold' => $hold,
    ]),
    'loan' => $root('Loan', 'One loan, and who to hold the copy for after the return.', $only('loanId', 'bookId', 'title', 'author', 'memberId', 'memberName', 'lentOn', 'dueOn') + [
        'returnedOn' => $orNull($fields['returnedOn']),
        'hold' => $hold,
    ]),
    'overdueLoanList' => $root('OverdueLoanList', 'Overdue loans, longest overdue first.', [
        'loans' => $list($only('loanId', 'bookId', 'title', 'memberId', 'memberName', 'phone', 'dueOn', 'daysOverdue')),
    ]),
    'tokenRef' => $root('TokenRef', 'A new token of the API.', $only('token', 'expiresAt')),
];
$input = static fn (string $title, string $description, array $properties, array $required): array => [
    '$schema' => DRAFT,
    'title' => $title,
    'description' => $description,
    'type' => 'object',
    'required' => $required,
    'properties' => $properties,
];
$inputs = [
    'books' => $input('Books', 'The search.', $only('keyword'), []),
    'book_lend' => $input('BookLend', 'Which copy to whom.', $only('bookId', 'memberId'), ['bookId', 'memberId']),
    'token_create' => $input('TokenCreate', 'Signing in to the API.', $only('memberId') + ['password' => $text('Password', 200)], ['memberId', 'password']),
];

foreach (['json_schema' => $responses, 'json_validate' => $inputs] as $dir => $schemas) {
    @mkdir(dirname(__DIR__) . '/var/' . $dir, 0755, true);
    foreach ($schemas as $name => $schema) {
        $json = json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        file_put_contents(dirname(__DIR__) . "/var/{$dir}/{$name}.json", $json . "\n");
    }
}
