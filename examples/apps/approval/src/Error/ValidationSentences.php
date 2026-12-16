<?php

declare(strict_types=1);

namespace MyVendor\Approval\Error;

use function array_unique;
use function array_values;
use function preg_match;
use function preg_match_all;
use function sprintf;

use const PREG_SET_ORDER;

/** Turns a JSON Schema validation message (`[field] rule; [field] rule`) into one Japanese sentence per problem. */
final class ValidationSentences
{
    private const string PROBLEM = '/\[(\w+)\] ([^;]+)/';
    private const string TOO_LONG = '/at most (\d+) characters/';
    private const string TOO_SMALL = '/greater than or equal to (\d+)/';
    private const string TOO_SHORT_OR_BLANK = '/at least \d+ characters|regex pattern/';
    private const array FIELD_NAMES = [
        'title' => '題名',
        'amount' => '金額',
        'description' => '説明',
        'reason' => '理由',
        'comment' => 'コメント',
    ];

    /** @return list<string> */
    public function fromMessage(string $message): array
    {
        preg_match_all(self::PROBLEM, $message, $problems, PREG_SET_ORDER);
        $sentences = [];
        foreach ($problems as [, $field, $rule]) {
            $sentences[] = $this->sentence(self::FIELD_NAMES[$field] ?? $field, $rule);
        }

        return array_values(array_unique($sentences));
    }

    private function sentence(string $name, string $rule): string
    {
        if (preg_match(self::TOO_LONG, $rule, $match) === 1) {
            return sprintf('%sは %s 文字までで入力してください。', $name, $match[1]);
        }

        if (preg_match(self::TOO_SMALL, $rule, $match) === 1) {
            return sprintf('%sは %s 円以上の整数で入力してください。', $name, $match[1]);
        }

        if (preg_match(self::TOO_SHORT_OR_BLANK, $rule) === 1) {
            return sprintf('%sを入力してください。空白だけは使えません。', $name);
        }

        return sprintf('%sの入力を確認してください。', $name);
    }
}
