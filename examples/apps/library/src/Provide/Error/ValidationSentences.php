<?php

declare(strict_types=1);

namespace MyVendor\Library\Provide\Error;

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
    private const array FIELD_NAMES = [
        'bookId' => '本の番号',
        'memberId' => '利用者番号',
        'keyword' => '探す言葉',
        'password' => 'パスワード',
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
            return sprintf('%sは %s 文字までで入れてください', $name, $match[1]);
        }

        if (preg_match(self::TOO_SMALL, $rule, $match) === 1) {
            return sprintf('%sは %s 以上の数字で入れてください', $name, $match[1]);
        }

        return sprintf('%sの入力を確認してください', $name);
    }
}
