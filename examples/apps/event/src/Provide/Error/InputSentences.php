<?php

declare(strict_types=1);

namespace MyVendor\Event\Provide\Error;

use function array_unique;
use function array_values;
use function preg_match;
use function preg_match_all;

use const PREG_SET_ORDER;

/** Turns the message of a JSON Schema refusal (`[field] rule; [field] rule`) into one sentence per problem. */
final class InputSentences
{
    private const string PROBLEM = '/\[(\w+)\] ([^;]+)/';
    private const string TOO_LONG = '/at most (\d+) characters/';
    private const array NAMES = [
        'title' => '題名',
        'startsAt' => '始まる日時',
        'endsAt' => '終わる日時',
        'place' => '場所',
        'description' => '説明',
        'attendeeName' => '名前',
    ];

    /** @return list<string> */
    public function fromMessage(string $message): array
    {
        preg_match_all(self::PROBLEM, $message, $problems, PREG_SET_ORDER);
        $sentences = [];
        foreach ($problems as [, $field, $rule]) {
            $sentence = $this->sentence($field, $rule);
            if ($sentence === null) {
                continue;
            }

            $sentences[] = $sentence;
        }

        return array_values(array_unique($sentences));
    }

    private function sentence(string $field, string $rule): string|null
    {
        if ($field === 'email') {
            return 'メールアドレスを正しく入れてください';
        }

        if ($field === 'capacity') {
            return '定員は 1 から 500 までの数で入れてください';
        }

        $name = self::NAMES[$field] ?? null;

        return match (true) {
            $name === null => null,
            preg_match(self::TOO_LONG, $rule, $matches) === 1 => "{$name}は {$matches[1]} 文字までで入れてください",
            default => "{$name}を入れてください",
        };
    }
}
