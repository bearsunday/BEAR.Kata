<?php

declare(strict_types=1);

namespace MyVendor\Library\Story;

use function str_starts_with;

/**
 * Ids are those of var/fake.
 *
 * @psalm-type Story = array{uri: string, code: int, path: string, body: array<string, mixed>, description: string, flow: string}
 */
final class Stories
{
    public const int RESIDENT = 1001;
    public const int OTHER_RESIDENT = 1006;
    public const int NO_LOANS = 1005;
    public const int STAFF = 9001;

    /** Who signs in for a row: the first words of its title. */
    public static function actor(int|string $title): int
    {
        return match (true) {
            str_starts_with((string) $title, '係') => self::STAFF,
            str_starts_with((string) $title, 'ほかの住民') => self::OTHER_RESIDENT,
            str_starts_with((string) $title, '何も借りていない住民') => self::NO_LOANS,
            default => self::RESIDENT,
        };
    }

    /**
     * Stories the API and the pages both offer.
     *
     * @return array<string, Story>
     */
    public static function followable(): array
    {
        return [
            '住民が著者の名前で本を探す' => [
                'uri' => 'app://self/books#link=self:goBookList?keyword=%E5%A4%8F%E7%9B%AE%E6%BC%B1%E7%9F%B3',
                'code' => 200,
                'path' => '/books',
                'body' => [
                    'keyword' => '夏目漱石',
                    'books.0.title' => 'こころ',
                    'books.0.bookId' => 1,
                    'books.0.availability' => 'available',
                    'books.1.bookId' => 2,
                    'books.1.availability' => 'onLoan',
                ],
                'description' => '空白を入れずに著者の名前で探しても見つかる。同じ題名の本は 1 冊ずつ、今借りられるかと一緒に出る。',
                'flow' => 'flow-resident-find-book',
            ],
            '住民が題名の一部で本を探す' => [
                'uri' => 'app://self/books#link=self:goBookList?keyword=old%20man',
                'code' => 200,
                'path' => '/books',
                'body' => ['books.0.title' => 'The Old Man and the Sea'],
                'description' => '大文字と小文字の違いは関係ない。',
                'flow' => 'flow-resident-find-book',
            ],
            '住民が図書室に無い本を探す' => [
                'uri' => 'app://self/books#link=self:goBookList?keyword=%E6%BA%90%E6%B0%8F%E7%89%A9%E8%AA%9E',
                'code' => 200,
                'path' => '/books',
                'body' => [
                    'books' => [],
                    'lastPage' => 1,
                ],
                'description' => '合う本が無ければ、一覧は空になる。',
                'flow' => 'flow-resident-find-book',
            ],
            '住民が本の一覧の 2 ページ目を見る' => [
                'uri' => 'app://self/books#link=self:goBookList?page=2',
                'code' => 200,
                'path' => '/books',
                'body' => [
                    'page' => 2,
                    'lastPage' => 2,
                ],
                'description' => '26 冊あるので、残りの 6 冊が 2 ページ目に出る。',
                'flow' => 'flow-resident-find-book',
            ],
            '住民が貸出中の本を確かめる' => [
                'uri' => 'app://self/books#link=self:goBook?bookId=3',
                'code' => 200,
                'path' => '/book',
                'body' => [
                    'availability' => 'onLoan',
                    'dueOn' => '2027-01-26',
                    'overdue' => false,
                    'waitingCount' => 2,
                    'position' => 1,
                    'holdUntil' => null,
                ],
                'description' => '返る予定の日と待っている人数が出る。自分が予約していれば、順番も出る。',
                'flow' => 'flow-resident-check-book',
            ],
            '住民が今借りられる本を確かめる' => [
                'uri' => 'app://self/books#link=self:goBook?bookId=1',
                'code' => 200,
                'path' => '/book',
                'body' => [
                    'availability' => 'available',
                    'dueOn' => null,
                    'waitingCount' => 0,
                ],
                'description' => '棚にある本は、借りられると出る。',
                'flow' => 'flow-resident-check-book',
            ],
            '住民が自分に取り置かれた本を確かめる' => [
                'uri' => 'app://self/books#link=self:goBook?bookId=4',
                'code' => 200,
                'path' => '/book',
                'body' => [
                    'availability' => 'held',
                    'waitingCount' => 2,
                    'position' => 1,
                    'holdUntil' => '2027-01-25',
                ],
                'description' => '取り置きの期限は、返却から 7 日後。',
                'flow' => 'flow-resident-check-book',
            ],
            '住民が無い番号の本を開く' => [
                'uri' => 'app://self/book?bookId=999',
                'code' => 404,
                'path' => '/book',
                'body' => ['message' => 'その本は見つかりません'],
                'description' => '見つからないと出る。',
                'flow' => 'flow-resident-check-book',
            ],
            '住民が貸出中の本を予約する' => [
                'uri' => 'app://self/books#link=self:goBook?bookId=2,self:doReserveBook',
                'code' => 200,
                'path' => '/book',
                'body' => [
                    'waitingCount' => 1,
                    'position' => 1,
                    'holdUntil' => null,
                ],
                'description' => '待っている人が 1 人増え、自分が 1 番目になる。',
                'flow' => 'flow-resident-reserve-book',
            ],
            '住民がほかの人に取り置き中の本を予約する' => [
                'uri' => 'app://self/book?bookId=5#link=self:doReserveBook',
                'code' => 200,
                'path' => '/book',
                'body' => [
                    'availability' => 'held',
                    'waitingCount' => 2,
                    'position' => 2,
                    'holdUntil' => null,
                ],
                'description' => '今取り置かれている人の次に並ぶ。',
                'flow' => 'flow-resident-reserve-book',
            ],
            '住民が要らない予約を取り消す' => [
                'uri' => 'app://self/my-shelf#link=self:doCancelReservation?reservationId=b0000000-0000-4000-8000-000000000003',
                'code' => 200,
                'path' => '/my-shelf',
                'body' => [
                    'loans.0.title' => '吾輩は猫である',
                    'loans.0.dueOn' => '2027-01-28',
                    'reservations.0.title' => '坊っちゃん',
                ],
                'description' => '取り置き中の予約を取り消すと、一覧から消える。',
                'flow' => 'flow-resident-tidy-reservations',
            ],
            '何も借りていない住民が自分の本を見る' => [
                'uri' => 'app://self/my-shelf',
                'code' => 200,
                'path' => '/my-shelf',
                'body' => [
                    'loans' => [],
                    'reservations.0.title' => '注文の多い料理店',
                    'reservations.0.holdUntil' => '2027-01-25',
                ],
                'description' => '前の人の取り置きが過ぎて、自分の番になっている。',
                'flow' => 'flow-resident-tidy-reservations',
            ],
            '係が住民に本を貸す' => [
                'uri' => 'app://self/counter#link=self:goCounterBook?bookId=1,self:doLendBook?memberId=1005',
                'code' => 200,
                'path' => '/loan',
                'body' => [
                    'bookId' => 1,
                    'memberName' => '渡辺真由',
                    'lentOn' => '2027-01-20',
                    'dueOn' => '2027-02-03',
                    'returnedOn' => null,
                ],
                'description' => '期限は 14 日後。',
                'flow' => 'flow-staff-lend-book',
            ],
            '係が取り置いた本を待っていた人に貸す' => [
                'uri' => 'app://self/counter#link=self:goCounterBook?bookId=4,self:doLendBook?memberId=1001',
                'code' => 200,
                'path' => '/loan',
                'body' => [
                    'memberName' => '山田花子',
                    'dueOn' => '2027-02-03',
                ],
                'description' => 'いちばん先に予約した人には貸せる。',
                'flow' => 'flow-staff-lend-book',
            ],
            '係は取り置き中の本をほかの人に貸せない' => [
                'uri' => 'app://self/counter-book?bookId=4#link=self:doLendBook?memberId=1006',
                'code' => 409,
                'path' => '/book-lend',
                'body' => ['message' => 'この本はほかの人に取り置き中です'],
                'description' => '2 番目の人にも、まだ貸せない。',
                'flow' => 'flow-staff-lend-book',
            ],
            '係は 3 冊借りている人に貸せない' => [
                'uri' => 'app://self/counter-book?bookId=1#link=self:doLendBook?memberId=1003',
                'code' => 409,
                'path' => '/book-lend',
                'body' => ['message' => 'この人は 3 冊借りているので、貸せません'],
                'description' => '4 冊目は断られる。',
                'flow' => 'flow-staff-lend-book',
            ],
            '係は延滞している人に貸せない' => [
                'uri' => 'app://self/counter-book?bookId=1#link=self:doLendBook?memberId=1004',
                'code' => 409,
                'path' => '/book-lend',
                'body' => ['message' => 'この人は延滞している本があるので、貸せません'],
                'description' => '1 冊でも延滞があれば断られる。',
                'flow' => 'flow-staff-lend-book',
            ],
            '係が無い利用者番号で貸す' => [
                'uri' => 'app://self/counter-book?bookId=1#link=self:doLendBook?memberId=5555',
                'code' => 404,
                'path' => '/book-lend',
                'body' => ['message' => 'その利用者は見つかりません'],
                'description' => '番号の打ち間違いに気づける。',
                'flow' => 'flow-staff-lend-book',
            ],
            '係が貸出を開き直す' => [
                'uri' => 'app://self/counter-book?bookId=2#link=self:goLoan?loanId=a0000000-0000-4000-8000-000000000001',
                'code' => 200,
                'path' => '/loan',
                'body' => [
                    'memberName' => '佐藤太郎',
                    'returnedOn' => null,
                    'hold' => null,
                ],
                'description' => '誰にいつまで貸したかを確かめる。',
                'flow' => 'flow-staff-lend-book',
            ],
            '係が返却を受け付けて次の人の名前を知る' => [
                'uri' => 'app://self/counter#link=self:goCounterBook?bookId=3,self:doReturnBook?loanId=a0000000-0000-4000-8000-000000000002',
                'code' => 200,
                'path' => '/loan',
                'body' => [
                    'returnedOn' => '2027-01-20',
                    'hold.memberName' => '山田花子',
                    'hold.holdUntil' => '2027-01-27',
                ],
                'description' => 'いちばん先に予約した人の名前と、7 日後の期限が出る。',
                'flow' => 'flow-staff-return-book',
            ],
            '係が待つ人のいない本の返却を受け付ける' => [
                'uri' => 'app://self/counter#link=self:goCounterBook?bookId=2,self:doReturnBook?loanId=a0000000-0000-4000-8000-000000000001',
                'code' => 200,
                'path' => '/loan',
                'body' => [
                    'returnedOn' => '2027-01-20',
                    'hold' => null,
                ],
                'description' => '取り置く人はいない。',
                'flow' => 'flow-staff-return-book',
            ],
            '係が取り置いている本を見る' => [
                'uri' => 'app://self/counter',
                'code' => 200,
                'path' => '/counter',
                'body' => [
                    'holds.0.memberName' => '渡辺真由',
                    'holds.0.title' => '注文の多い料理店',
                    'holds.1.memberName' => '山田花子',
                ],
                'description' => '今の番の人だけが、名前と期限と一緒に並ぶ。',
                'flow' => 'flow-staff-return-book',
            ],
            '係が延滞している貸出を見る' => [
                'uri' => 'app://self/counter#link=self:goOverdueLoanList',
                'code' => 200,
                'path' => '/overdue-loans',
                'body' => [
                    'loans.0.memberName' => '高橋健',
                    'loans.0.daysOverdue' => 15,
                    'loans.0.phone' => '000-0000-1004',
                    'loans.1.memberName' => '伊藤美咲',
                    'loans.1.daysOverdue' => 1,
                ],
                'description' => '遅れが長い順に、連絡先と一緒に出る。今日が期限の貸出は出ない。',
                'flow' => 'flow-staff-chase-overdue',
            ],
            '住民は延滞の一覧を見られない' => [
                'uri' => 'app://self/overdue-loans',
                'code' => 403,
                'path' => '/overdue-loans',
                'body' => ['message' => 'この画面は係だけが使えます'],
                'description' => '電話番号は、係にだけ見せる。',
                'flow' => 'flow-staff-chase-overdue',
            ],
        ];
    }

    /**
     * Stories whose link or button the page does not show, or shows with other words.
     *
     * @return array<string, Story>
     */
    public static function apiOnly(): array
    {
        return [
            '住民が返る予定を過ぎた本を確かめる' => [
                'uri' => 'app://self/books#link=self:goBook?bookId=10',
                'code' => 200,
                'path' => '/book',
                'body' => [
                    'availability' => 'onLoan',
                    'dueOn' => '2027-01-05',
                    'overdue' => true,
                ],
                'description' => '予定を過ぎていることが分かる。',
                'flow' => 'flow-resident-check-book',
            ],
            '住民が予約した本をもう一度予約する' => [
                'uri' => 'app://self/book?bookId=3#link=self:doReserveBook',
                'code' => 200,
                'path' => '/book',
                'body' => [
                    'waitingCount' => 2,
                    'position' => 1,
                ],
                'description' => '順番も人数も変わらない。',
                'flow' => 'flow-resident-reserve-book',
            ],
            '住民が今借りられる本は予約できない' => [
                'uri' => 'app://self/book?bookId=1#link=self:doReserveBook',
                'code' => 409,
                'path' => '/book-reserve',
                'body' => ['message' => 'この本は今借りられるので、予約は要りません'],
                'description' => '借りられる本の画面には、予約のボタンが出ない。',
                'flow' => 'flow-resident-reserve-book',
            ],
            '住民が自分の借りている本は予約できない' => [
                'uri' => 'app://self/book?bookId=12#link=self:doReserveBook',
                'code' => 409,
                'path' => '/book-reserve',
                'body' => ['message' => 'この本はあなたが借りています'],
                'description' => '自分が借りている本の画面には、予約のボタンが出ない。',
                'flow' => 'flow-resident-reserve-book',
            ],
            'ほかの住民が他人の予約を取り消そうとしても消えない' => [
                'uri' => 'app://self/my-shelf#link=self:doCancelReservation?reservationId=b0000000-0000-4000-8000-000000000003',
                'code' => 200,
                'path' => '/my-shelf',
                'body' => [
                    'reservations.0.title' => '銀河鉄道の夜',
                    'reservations.1.title' => '坊っちゃん',
                ],
                'description' => '自分の一覧がそのまま出る。',
                'flow' => 'flow-resident-tidy-reservations',
            ],
            '係は貸出中の本を貸せない' => [
                'uri' => 'app://self/counter-book?bookId=2#link=self:doLendBook?memberId=1005',
                'code' => 409,
                'path' => '/book-lend',
                'body' => ['message' => 'この本は貸出中です'],
                'description' => 'もう 1 人の係が先に貸していたときも、こうなる。',
                'flow' => 'flow-staff-lend-book',
            ],
        ];
    }
}
