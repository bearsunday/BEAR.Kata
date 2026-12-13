<?php

declare(strict_types=1);

chdir(dirname(__DIR__));

// The file functions only warn when they fail; a warning stops `composer doc` with a non-zero exit.
set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

$samples = glob('var/fake/*.json') ?: [];
$tables  = glob('var/fake/*.jsonl') ?: [];
if ($samples === [] && $tables === []) {
    throw new RuntimeException('No fake data in var/fake.');
}

$clashes = array_intersect(
    array_map(static fn (string $file): string => basename($file, '.json'), $samples),
    array_map(static fn (string $file): string => basename($file, '.jsonl'), $tables),
);
if ($clashes !== []) {
    throw new RuntimeException('Both <name>.json and <name>.jsonl in var/fake would write docs/examples/<name>.json: ' . implode(', ', $clashes));
}

$examples = 'docs/examples';
if (! is_dir($examples)) {
    mkdir($examples, 0777, true);
}

foreach ($samples as $file) {
    copy($file, $examples . '/' . basename($file));
}

// BEAR.ApiDoc reads only .json, so a .jsonl table goes in as a JSON list.
foreach ($tables as $file) {
    $rows = array_map(
        static fn (string $line): mixed => json_decode($line, true, 512, JSON_THROW_ON_ERROR),
        file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [],
    );
    $json = json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
    file_put_contents($examples . '/' . basename($file, '.jsonl') . '.json', $json);
}
