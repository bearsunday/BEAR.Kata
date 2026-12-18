<?php

declare(strict_types=1);

namespace MyVendor\Approval\Provide\Error;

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
    private const string TOO_LARGE = '/less than or equal to (\d+)/';
    private const array FIELD_NAMES = [
        'title' => '題名',
        'body' => '本文',
        'amount' => '金額',
        'comment' => '理由',
    ];
    private const array BLANK_SENTENCES = [
        'title' => '題名を入れてください',
        'body' => '本文を入れてください',
        'amount' => '金額を入れてください',
        'comment' => '理由を入れてください',
    ];

    /** @return list<string> */
    public function fromMessage(string $message): array
    {
        preg_match_all(self::PROBLEM, $message, $problems, PREG_SET_ORDER);
        $sentences = [];
        foreach ($problems as [, $field, $rule]) {
            $sentences[] = $this->sentence($field, $rule);
        }

        return array_values(array_unique($sentences));
    }

    private function sentence(string $field, string $rule): string
    {
        $name = self::FIELD_NAMES[$field] ?? $field;
        if (preg_match(self::TOO_LONG, $rule, $match) === 1) {
            return sprintf('%sは %s 文字までで入力してください', $name, $match[1]);
        }

        if (preg_match(self::TOO_SMALL, $rule) === 1 || preg_match(self::TOO_LARGE, $rule) === 1) {
            return sprintf('%sは 0 円以上 1,000,000,000 円以下の整数で入力してください', $name);
        }

        if (preg_match(self::TOO_SHORT_OR_BLANK, $rule) === 1) {
            return self::BLANK_SENTENCES[$field] ?? sprintf('%sを入れてください', $name);
        }

        return sprintf('%sの入力を確認してください', $name);
    }
}
