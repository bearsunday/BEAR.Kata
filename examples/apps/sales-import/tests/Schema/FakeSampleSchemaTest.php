<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Schema;

use JsonSchema\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function basename;
use function dirname;
use function file_get_contents;
use function glob;
use function implode;
use function json_decode;
use function sprintf;
use function strstr;

use const JSON_THROW_ON_ERROR;

/**
 * A response sample in var/fake is a response its schema accepts: `<state>.json` and its variants
 * (`<state>.page2.json`, `<state>.waiting.json`) against var/json_schema/<state>.json.
 */
final class FakeSampleSchemaTest extends TestCase
{
    #[DataProvider('samples')]
    public function testSampleMatchesSchema(string $sample, string $schema): void
    {
        $this->assertFileExists($schema, sprintf('%s has no schema', basename($sample)));

        $data = json_decode((string) file_get_contents($sample), false, 512, JSON_THROW_ON_ERROR);
        $validator = new Validator();
        $validator->validate($data, (object) ['$ref' => 'file://' . $schema]);

        $errors = [];
        foreach ($validator->getErrors() as $error) {
            $errors[] = sprintf('[%s] %s', $error['property'], $error['message']);
        }

        $this->assertTrue($validator->isValid(), basename($sample) . ":\n" . implode("\n", $errors));
    }

    /** @return iterable<string, array{string, string}> */
    public static function samples(): iterable
    {
        $root = dirname(__DIR__, 2);
        foreach (glob($root . '/var/fake/*.json') ?: [] as $sample) {
            $state = strstr(basename($sample, '.json'), '.', true) ?: basename($sample, '.json');

            yield basename($sample) => [$sample, $root . '/var/json_schema/' . $state . '.json'];
        }
    }
}
