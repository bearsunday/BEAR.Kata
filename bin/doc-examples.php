<?php

declare(strict_types=1);

chdir(dirname(__DIR__));

// The file functions only warn when they fail; a warning stops `composer doc` with a non-zero exit.
set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

$samples = glob('var/fake/*.json') ?: [];
if ($samples === []) {
    throw new RuntimeException('No response samples in var/fake.');
}

$examples = 'docs/examples';
if (! is_dir($examples)) {
    mkdir($examples, 0777, true);
}

foreach ($samples as $file) {
    copy($file, $examples . '/' . basename($file));
}
