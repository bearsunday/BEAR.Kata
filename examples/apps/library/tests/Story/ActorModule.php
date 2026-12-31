<?php

declare(strict_types=1);

namespace MyVendor\Library\Story;

use MyVendor\Library\Service\Auth\LibraryUser;
use MyVendor\Library\Service\Auth\UserInterface;
use MyVendor\Library\Service\Auth\Visitor;
use Override;
use Ray\Di\AbstractModule;
use RuntimeException;

use function dirname;
use function file;
use function json_decode;

use const FILE_IGNORE_NEW_LINES;
use const FILE_SKIP_EMPTY_LINES;
use const JSON_THROW_ON_ERROR;

/** Signs in as a member of var/fake/member.jsonl; null is a visitor. */
final class ActorModule extends AbstractModule
{
    public function __construct(
        private readonly int|null $memberId,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this->bind(UserInterface::class)->toInstance($this->memberId === null ? new Visitor() : $this->user($this->memberId));
    }

    private function user(int $memberId): LibraryUser
    {
        foreach (file(dirname(__DIR__, 2) . '/var/fake/member.jsonl', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            /** @var array{id: int, name: string, is_staff: int} $row */
            $row = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
            if ($row['id'] === $memberId) {
                return new LibraryUser($row['id'], $row['name'], (bool) $row['is_staff']);
            }
        }

        throw new RuntimeException("No member {$memberId} in var/fake/member.jsonl");
    }
}
