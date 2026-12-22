<?php

declare(strict_types=1);

namespace BEAR\Kata\Integration;

use Aura\Sql\ExtendedPdo;
use Aura\Sql\ExtendedPdoInterface;
use BEAR\Kata\Injector;
use BEAR\Resource\ResourceInterface;
use PHPUnit\Framework\TestCase;
use Ray\Di\AbstractModule;

use function assert;
use function copy;
use function dirname;
use function escapeshellarg;
use function exec;
use function implode;
use function sprintf;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

use const PHP_BINARY;

/**
 * Base for tests that need real unique and foreign keys but no database server.
 *
 * Each test gets its own copy of a migrated and seeded SQLite file.
 */
abstract class AbstractSqliteTestCase extends TestCase
{
    private static string $template = '';

    private string $dbFile;
    protected ExtendedPdoInterface $pdo;

    public static function setUpBeforeClass(): void
    {
        self::$template = self::tempFile();
        foreach (['vendor/bin/doctrine-migrations migrate --no-interaction', 'bin/seed.php'] as $script) {
            $output = [];
            exec(
                sprintf(
                    'cd %s && DB_DSN=%s DB_USER= DB_PASSWORD= %s %s 2>&1',
                    escapeshellarg(dirname(__DIR__, 2)),
                    escapeshellarg('sqlite:' . self::$template),
                    escapeshellarg(PHP_BINARY),
                    $script,
                ),
                $output,
                $code,
            );
            if ($code === 0) {
                continue;
            }

            self::fail($script . ' failed: ' . implode("\n", $output));
        }
    }

    public static function tearDownAfterClass(): void
    {
        unlink(self::$template);
    }

    protected function setUp(): void
    {
        $this->dbFile = self::tempFile();
        copy(self::$template, $this->dbFile);
        // SQLite checks foreign keys only when the connection asks for it.
        $this->pdo = new ExtendedPdo('sqlite:' . $this->dbFile, '', '', [], ['PRAGMA foreign_keys = ON']);
    }

    protected function tearDown(): void
    {
        $this->pdo->disconnect();
        unlink($this->dbFile);
    }

    /** @param non-empty-string $context */
    protected function resource(string $context, AbstractModule|null $module = null): ResourceInterface
    {
        $pdo = $this->pdo;
        $override = new class ($pdo, $module) extends AbstractModule {
            public function __construct(private readonly ExtendedPdoInterface $pdo, AbstractModule|null $module)
            {
                parent::__construct($module);
            }

            protected function configure(): void
            {
                $this->bind(ExtendedPdoInterface::class)->toInstance($this->pdo);
            }
        };

        return Injector::getOverrideInstance($context, $override)->getInstance(ResourceInterface::class);
    }

    private static function tempFile(): string
    {
        $file = tempnam(sys_get_temp_dir(), 'bear_kata_');
        assert($file !== false);

        return $file;
    }
}
