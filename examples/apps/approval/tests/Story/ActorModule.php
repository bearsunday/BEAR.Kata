<?php

declare(strict_types=1);

namespace MyVendor\Approval\Story;

use MyVendor\Approval\Service\Auth\Member;
use MyVendor\Approval\Service\Auth\UserInterface;
use Override;
use Ray\Di\AbstractModule;
use RuntimeException;

use function dirname;
use function file;
use function json_decode;

use const FILE_IGNORE_NEW_LINES;
use const FILE_SKIP_EMPTY_LINES;
use const JSON_THROW_ON_ERROR;

/** Signs in as a user of var/fake/user.jsonl. */
final class ActorModule extends AbstractModule
{
    public function __construct(
        private readonly int $userId,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this->bind(UserInterface::class)->toInstance($this->member());
    }

    private function member(): Member
    {
        $lines = file(dirname(__DIR__, 2) . '/var/fake/user.jsonl', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            /** @var array{id: int, name: string, isApprover: bool} $user */
            $user = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
            if ($user['id'] === $this->userId) {
                return new Member($user['id'], $user['name'], $user['isApprover']);
            }
        }

        throw new RuntimeException("No user {$this->userId} in var/fake/user.jsonl");
    }
}
