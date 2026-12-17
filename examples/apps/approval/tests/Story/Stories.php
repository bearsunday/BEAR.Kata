<?php

declare(strict_types=1);

namespace MyVendor\Approval\Story;

use function http_build_query;
use function str_starts_with;

/**
 * Ids are those of var/fake.
 *
 * @psalm-type Story = array{
 *     uri: string,
 *     code: int,
 *     path: string,
 *     body: array<string, mixed>,
 *     files?: array<string, string>,
 *     description?: string,
 *     flow?: string|list<string>,
 *     notes?: array<string, string>
 * }
 */
final class Stories
{
    public const int APPLICANT = 1;
    public const int APPROVER = 2;
    public const int OTHER_APPLICANT = 4;
    public const int NO_REQUESTS = 5;

    private const string DRAFT = '20f1a7f9-2b08-4d59-8a34-db81e553d85b';
    private const string DRAFT_ATTACHMENT = '38cd8c50-67a3-4631-8f67-5d834c0103fd';
    private const string SUBMITTED = 'dc663db3-035c-450e-b46a-d447aebc2c14';
    private const string RETURNED = '2d85aa35-3469-4f03-9f35-25dcb2bef991';
    private const string APPROVED = '18fcf2eb-6b58-4e30-a1da-643a49fedea9';
    private const string REJECTED = '0de968e6-fbf9-4828-8c1b-588620c87747';
    private const string WITHDRAWN = '4c4bd099-068f-4db2-b3e4-1c554ab86d1c';
    private const string OLDEST_PENDING = '9ae11b25-a531-4861-9f51-1b1d654e5b5a';
    private const string OLDEST_PENDING_AT = '2025-12-09T04:24:49.263992Z';
    private const string OTHER_DRAFT = 'a118ecc2-475f-4cc2-829a-105cc29f27b1';
    private const string OTHER_APPROVED = '9b83c089-d8b7-4d90-9549-cb104dfbd753';
    private const string APPROVER_OWN = '420b4959-6c2d-4a21-a7b0-f44d66d9b72c';
    private const string STALE_AT = '2020-01-01T00:00:00.000000Z';

    /** Who signs in for a row: the first word of its title, otherwise the applicant. */
    public static function actor(string $title): int
    {
        return match (true) {
            str_starts_with($title, '承認者が'), str_starts_with($title, '承認者は'), str_starts_with($title, '承認者も') => self::APPROVER,
            str_starts_with($title, '別の申請者') => self::OTHER_APPLICANT,
            str_starts_with($title, '稟議のない申請者') => self::NO_REQUESTS,
            default => self::APPLICANT,
        };
    }

    /** @return array<string, Story> */
    public static function followable(): array
    {
        return [
            '申請者が稟議を下書きとして書き留める' => [
                'uri' => 'app://self/requests#link=self:doCreateRequest?' . http_build_query([
                    'title' => '大阪出張の宿泊費',
                    'body' => '2 泊分です。',
                    'amount' => 18000,
                ]),
                'code' => 200,
                'path' => '/request',
                'body' => [
                    'status' => 'draft',
                    'title' => '大阪出張の宿泊費',
                    'body' => '2 泊分です。',
                    'amount' => 18000,
                    'submittedAt' => null,
                    'attachments' => [],
                ],
                'description' => '申請者が題名・内容・金額を書いて、下書きの稟議を作る。作った稟議は下書きで、提出日時は無い。',
                'flow' => 'flow-applicant-draft-request',
            ],
            '申請者は金額 0 円の下書きを書ける' => [
                'uri' => 'app://self/requests#link=self:doCreateRequest?' . http_build_query([
                    'title' => '無償の寄贈',
                    'body' => '備品を寄贈していただく。',
                    'amount' => 0,
                ]),
                'code' => 200,
                'path' => '/request',
                'body' => ['status' => 'draft', 'amount' => 0],
                'description' => '金額が 0 円でも、下書きとして書き留められる。',
                'flow' => 'flow-applicant-draft-request',
            ],
            '申請者が下書きの題名だけを直す' => [
                'uri' => 'app://self/request?requestId=' . self::DRAFT . '#link=self:doUpdateRequest?'
                    . http_build_query(['title' => '研修参加費（春）']),
                'code' => 200,
                'path' => '/request',
                'body' => ['title' => '研修参加費（春）', 'status' => 'draft', 'amount' => 18200, 'body' => '部内の育成計画に沿った受講です。'],
                'description' => '申請者が下書きの題名だけを直す。送らなかった内容と金額は元のまま残る。',
                'flow' => 'flow-applicant-fix-draft',
            ],
            '申請者は差し戻された稟議を直せる' => [
                'uri' => 'app://self/request?requestId=' . self::RETURNED . '#link=self:doUpdateRequest?'
                    . http_build_query(['amount' => 50000]),
                'code' => 200,
                'path' => '/request',
                'body' => ['status' => 'returned', 'amount' => 50000, 'title' => '部内懇親会の費用'],
                'description' => '差し戻された稟議の金額を直す。状態は差し戻しのまま。',
                'flow' => 'flow-applicant-fix-draft',
            ],
            '申請者が下書きに資料を添える' => [
                'uri' => 'app://self/request?requestId=' . self::DRAFT . '#link=self:doAttachFile',
                'code' => 200,
                'path' => '/request',
                'body' => ['status' => 'draft'],
                'files' => ['attachment' => 'tests/fixtures/receipt.pdf'],
                'description' => '申請者が下書きに PDF を添える。',
                'flow' => 'flow-applicant-attach-evidence',
            ],
            '申請者が下書きに添えた資料を開く' => [
                'uri' => 'app://self/request?requestId=' . self::DRAFT . '#link=self:goAttachment?attachmentId=' . self::DRAFT_ATTACHMENT,
                'code' => 200,
                'path' => '/attachment',
                'body' => [],
                'description' => '申請者が下書きに添えた資料を開く。',
                'flow' => 'flow-applicant-attach-evidence',
            ],
            '申請者が要らなくなった下書きを捨てる' => [
                'uri' => 'app://self/request?requestId=' . self::DRAFT . '#link=self:doDeleteRequest',
                'code' => 200,
                'path' => '/requests',
                'body' => ['requests.4.requestId' => self::RETURNED],
                'description' => '申請者が下書きを捨てて、自分の稟議の一覧に戻る。捨てた下書きは一覧に出ない。',
                'flow' => 'flow-applicant-discard-draft',
            ],
            '申請者は捨てた下書きを開けない' => [
                'uri' => 'app://self/request?requestId=' . self::DRAFT . '#link=self:doDeleteRequest,self:goRequest?requestId=' . self::DRAFT,
                'code' => 404,
                'path' => '/request',
                'body' => ['message' => 'その稟議は見つかりません'],
                'description' => '捨てた下書きをもう一度開こうとすると、見つからない。',
                'flow' => 'flow-applicant-discard-draft',
            ],
            '申請者が下書きを提出する' => [
                'uri' => 'app://self/request?requestId=' . self::DRAFT . '#link=self:doSubmitRequest',
                'code' => 200,
                'path' => '/request',
                'body' => ['status' => 'submitted', 'submittedAt' => '2026-01-15T09:00:00.000000Z'],
                'description' => '申請者が下書きを提出する。状態は判断待ちになり、提出した日時が残る。',
                'flow' => 'flow-applicant-submit-request',
            ],
            '申請者が差し戻された稟議を出し直す' => [
                'uri' => 'app://self/request?requestId=' . self::RETURNED . '#link=self:doSubmitRequest',
                'code' => 200,
                'path' => '/request',
                'body' => ['status' => 'submitted', 'submittedAt' => '2026-01-15T09:00:00.000000Z'],
                'description' => '申請者が差し戻された稟議を出し直す。提出した日時は出し直した日時になる。',
                'flow' => 'flow-applicant-submit-request',
            ],
            '申請者が提出した稟議を取り下げる' => [
                'uri' => 'app://self/request?requestId=' . self::SUBMITTED . '#link=self:doWithdrawRequest',
                'code' => 200,
                'path' => '/request',
                'body' => ['status' => 'withdrawn'],
                'description' => '申請者が判断待ちの稟議を取り下げる。状態は取り下げになる。',
                'flow' => 'flow-applicant-withdraw-request',
            ],
            '申請者が差し戻された稟議を取り下げる' => [
                'uri' => 'app://self/request?requestId=' . self::RETURNED . '#link=self:doWithdrawRequest',
                'code' => 200,
                'path' => '/request',
                'body' => ['status' => 'withdrawn'],
                'description' => '申請者が差し戻された稟議を取り下げる。',
                'flow' => 'flow-applicant-withdraw-request',
            ],
            '申請者は取り下げた稟議を自分の一覧で見られる' => [
                'uri' => 'app://self/request?requestId=' . self::SUBMITTED . '#link=self:doWithdrawRequest,self:goMyRequestList',
                'code' => 200,
                'path' => '/requests',
                'body' => ['requests.0.requestId' => self::SUBMITTED, 'requests.0.status' => 'withdrawn'],
                'description' => '取り下げた稟議は、自分の一覧に取り下げの状態で残る。',
                'flow' => 'flow-applicant-withdraw-request',
            ],
            '申請者が自分の稟議の一覧を見る' => [
                'uri' => 'app://self/requests',
                'code' => 200,
                'path' => '/requests',
                'body' => [
                    'page' => 1,
                    'lastPage' => 2,
                    'requests.0.requestId' => self::SUBMITTED,
                    'requests.0.status' => 'submitted',
                    'requests.2.status' => 'approved',
                    'requests.3.status' => 'withdrawn',
                    'requests.4.status' => 'draft',
                    'requests.5.status' => 'returned',
                    'requests.7.status' => 'rejected',
                ],
                'description' => '申請者が自分の稟議の一覧を見る。新しく書いた順に並び、どの状態の稟議も出て、状態で見分けられる。',
                'flow' => 'flow-applicant-track-requests',
            ],
            '申請者が自分の稟議の 2 ページ目を見る' => [
                'uri' => 'app://self/requests?page=2',
                'code' => 200,
                'path' => '/requests',
                'body' => ['page' => 2, 'lastPage' => 2, 'requests.7.requestId' => 'cd119df9-5b25-4ae2-8772-8c0eb4bf1fd8'],
                'description' => '1 ページに 20 件までで、残りは次のページに出る。2 ページ目は最後の 8 件。',
                'flow' => 'flow-applicant-track-requests',
            ],
            '申請者が存在しないページを開くと最後のページが出る' => [
                'uri' => 'app://self/requests?page=99',
                'code' => 200,
                'path' => '/requests',
                'body' => ['page' => 2, 'lastPage' => 2],
                'description' => '範囲外のページを開くと、最後のページが出る。',
                'flow' => 'flow-applicant-track-requests',
            ],
            '稟議のない申請者の一覧は空になる' => [
                'uri' => 'app://self/requests',
                'code' => 200,
                'path' => '/requests',
                'body' => ['page' => 1, 'lastPage' => 1, 'requests' => []],
                'description' => '稟議を 1 つも書いていない人の一覧は空で、最初のページだけがある。',
                'flow' => 'flow-applicant-track-requests',
            ],
            '申請者は却下された稟議を開いて理由を見る' => [
                'uri' => 'app://self/requests#link=self:goRequest?requestId=' . self::REJECTED,
                'code' => 200,
                'path' => '/request',
                'body' => ['status' => 'rejected', 'comment' => '予算の範囲を超えています。'],
                'description' => '却下された稟議を開くと、却下の理由が見られる。',
                'flow' => 'flow-applicant-track-requests',
            ],
            '申請者は差し戻された稟議を開いて理由を見る' => [
                'uri' => 'app://self/requests#link=self:goRequest?requestId=' . self::RETURNED,
                'code' => 200,
                'path' => '/request',
                'body' => ['status' => 'returned', 'comment' => '内容を詳しく書いてください。'],
                'description' => '差し戻された稟議を開くと、差し戻しの理由が見られる。',
                'flow' => 'flow-applicant-track-requests',
            ],
            '承認者が判断待ちの稟議を古い順に見る' => [
                'uri' => 'app://self/inbox',
                'code' => 200,
                'path' => '/inbox',
                'body' => [
                    'page' => 1,
                    'lastPage' => 2,
                    'requests.0.requestId' => self::OLDEST_PENDING,
                    'requests.0.title' => '会議室用ホワイトボードの購入',
                    'requests.0.applicantName' => '高橋健',
                    'requests.0.amount' => 30800,
                    'requests.0.submittedAt' => self::OLDEST_PENDING_AT,
                ],
                'description' => '承認者が判断待ちの稟議を、提出の古い順に見る。題名・申請者・金額・提出日時が分かる。',
                'flow' => 'flow-approver-find-pending',
            ],
            '承認者が自分の稟議の一覧から承認待ちの一覧へ移る' => [
                'uri' => 'app://self/requests#link=self:goApprovalInbox',
                'code' => 200,
                'path' => '/inbox',
                'body' => ['page' => 1, 'requests.0.requestId' => self::OLDEST_PENDING],
                'description' => '承認者が自分の稟議の一覧から、判断待ちの稟議の一覧へ移る。',
                'flow' => 'flow-approver-find-pending',
            ],
            '承認者が判断待ちの 2 ページ目を見る' => [
                'uri' => 'app://self/inbox?page=2',
                'code' => 200,
                'path' => '/inbox',
                'body' => ['page' => 2, 'lastPage' => 2, 'requests.7.requestId' => '6663f520-dcfd-46dd-9164-681696f95a09'],
                'description' => '判断待ちは 1 ページに 20 件までで、残りは次のページに出る。自分の稟議は出ない。',
                'flow' => 'flow-approver-find-pending',
            ],
            '承認者が存在しないページを開くと最後のページが出る' => [
                'uri' => 'app://self/inbox?page=99',
                'code' => 200,
                'path' => '/inbox',
                'body' => ['page' => 2, 'lastPage' => 2],
                'description' => '範囲外のページを開くと、最後のページが出る。',
                'flow' => 'flow-approver-find-pending',
            ],
            '承認者が判断待ちの稟議を開いて内容を確かめる' => [
                'uri' => 'app://self/inbox#link=self:goReview?requestId=' . self::OLDEST_PENDING,
                'code' => 200,
                'path' => '/review',
                'body' => [
                    'title' => '会議室用ホワイトボードの購入',
                    'body' => '現在のものが壊れています。',
                    'amount' => 30800,
                    'applicantName' => '高橋健',
                    'submittedAt' => self::OLDEST_PENDING_AT,
                    'attachments.0.fileName' => '見積書.pdf',
                ],
                'description' => '承認者が判断待ちの稟議を開く。題名・内容・金額・申請者・提出日時と、添えられた資料が見える。',
                'flow' => 'flow-approver-check-request',
            ],
            '承認者は添えられた資料を開ける' => [
                'uri' => 'app://self/review?requestId=' . self::OLDEST_PENDING
                    . '#link=self:goAttachment?attachmentId=d3fb121d-12f6-4c69-9e32-a850c884931c',
                'code' => 200,
                'path' => '/attachment',
                'body' => [],
                'description' => '承認者が稟議に添えられた資料を開く。',
                'flow' => 'flow-approver-check-request',
            ],
            '承認者が承認の前に題名と金額を見直す' => [
                'uri' => 'app://self/review?requestId=' . self::OLDEST_PENDING . '#link=self:goApproveConfirm',
                'code' => 200,
                'path' => '/approve-confirm',
                'body' => [
                    'title' => '会議室用ホワイトボードの購入',
                    'amount' => 30800,
                    'applicantName' => '高橋健',
                    'submittedAt' => self::OLDEST_PENDING_AT,
                ],
                'description' => '承認の前に、題名と金額をもう一度見せて、承認を確かめる。',
                'flow' => 'flow-approver-approve-request',
            ],
            '承認者が確かめた稟議を承認する' => [
                'uri' => 'app://self/review?requestId=' . self::OLDEST_PENDING . '#link=self:goApproveConfirm,self:doApproveRequest?'
                    . http_build_query(['comment' => '確認しました。']),
                'code' => 200,
                'path' => '/inbox',
                'body' => ['requests.0.requestId' => '910ba7c0-c435-40eb-a184-ebdd5edd92fa'],
                'description' => '承認者が承認すると、判断待ちの一覧に戻る。承認した稟議は一覧から消える。',
                'flow' => 'flow-approver-approve-request',
            ],
            '承認者がコメントなしで承認する' => [
                'uri' => 'app://self/review?requestId=' . self::OLDEST_PENDING . '#link=self:goApproveConfirm,self:doApproveRequest',
                'code' => 200,
                'path' => '/inbox',
                'body' => ['requests.0.requestId' => '910ba7c0-c435-40eb-a184-ebdd5edd92fa'],
                'description' => '承認のコメントは書かなくてよい。',
                'flow' => 'flow-approver-approve-request',
            ],
            '承認者が認められない稟議を却下する' => [
                'uri' => 'app://self/review?requestId=' . self::OLDEST_PENDING . '#link=self:doRejectRequest?'
                    . http_build_query(['comment' => '予算の範囲を超えています。']),
                'code' => 200,
                'path' => '/inbox',
                'body' => ['requests.0.requestId' => '910ba7c0-c435-40eb-a184-ebdd5edd92fa'],
                'description' => '承認者が理由を添えて却下すると、判断待ちの一覧に戻る。却下した稟議は一覧から消える。',
                'flow' => 'flow-approver-reject-request',
            ],
            '承認者が直せば通る稟議を差し戻す' => [
                'uri' => 'app://self/review?requestId=' . self::OLDEST_PENDING . '#link=self:doReturnRequest?'
                    . http_build_query(['comment' => '見積書の金額を直してください。']),
                'code' => 200,
                'path' => '/inbox',
                'body' => ['requests.0.requestId' => '910ba7c0-c435-40eb-a184-ebdd5edd92fa'],
                'description' => '承認者が理由を添えて差し戻すと、判断待ちの一覧に戻る。差し戻した稟議は一覧から消える。',
                'flow' => 'flow-approver-return-request',
            ],
            '申請者は自分の稟議の履歴を見る' => [
                'uri' => 'app://self/request?requestId=' . self::SUBMITTED . '#link=self:goHistory',
                'code' => 200,
                'path' => '/request-history',
                'body' => [
                    'decisions.0.decision' => 'returned',
                    'decisions.0.approverName' => '佐藤太郎',
                    'decisions.0.comment' => '予算の範囲を超えています。',
                    'decisions.0.decidedAt' => '2026-01-15T01:42:58.731073Z',
                ],
                'description' => '申請者が自分の稟議の履歴を見る。誰がいつ何を決めたかと、コメントが出る。',
                'flow' => 'flow-trace-decisions',
            ],
            '承認者は判断待ちの稟議の履歴を見られる' => [
                'uri' => 'app://self/review?requestId=' . self::SUBMITTED . '#link=self:goHistory',
                'code' => 200,
                'path' => '/request-history',
                'body' => ['decisions.0.decision' => 'returned', 'decisions.0.approverName' => '佐藤太郎'],
                'description' => '承認者が判断待ちの稟議の履歴を見る。以前に差し戻した判断が出る。',
                'flow' => 'flow-trace-decisions',
            ],
            '履歴から稟議に戻る' => [
                'uri' => 'app://self/request?requestId=' . self::SUBMITTED . '#link=self:goHistory,self:goRequest',
                'code' => 200,
                'path' => '/request',
                'body' => ['requestId' => self::SUBMITTED, 'status' => 'submitted'],
                'description' => '履歴から、その稟議に戻る。',
                'flow' => 'flow-trace-decisions',
            ],
        ];
    }

    /**
     * Stories of links the pages do not offer, and of failures a page cannot reach.
     *
     * @return array<string, Story>
     */
    public static function apiOnly(): array
    {
        return [
            '申請者は提出済みの稟議を直せない' => [
                'uri' => 'app://self/request?requestId=' . self::SUBMITTED . '#link=self:doUpdateRequest?' . http_build_query(['title' => '直す']),
                'code' => 409,
                'path' => '/request-edit',
                'body' => ['message' => 'この稟議は、今の状態ではできません（提出済みなので直せません）'],
                'description' => '提出済みの稟議は直せず、409 で断られる。',
                'flow' => 'flow-applicant-fix-draft',
            ],
            '申請者は承認済みの稟議を直せない' => [
                'uri' => 'app://self/request?requestId=' . self::APPROVED . '#link=self:doUpdateRequest?' . http_build_query(['title' => '直す']),
                'code' => 409,
                'path' => '/request-edit',
                'body' => ['message' => 'この稟議は、今の状態ではできません（承認済みなので直せません）'],
                'description' => '承認済みの稟議は直せず、409 で断られる。',
                'flow' => 'flow-applicant-fix-draft',
            ],
            '申請者は却下された稟議を直せない' => [
                'uri' => 'app://self/request?requestId=' . self::REJECTED . '#link=self:doUpdateRequest?' . http_build_query(['title' => '直す']),
                'code' => 409,
                'path' => '/request-edit',
                'body' => ['message' => 'この稟議は、今の状態ではできません（却下済みなので直せません）'],
                'description' => '却下された稟議は直せず、409 で断られる。',
                'flow' => 'flow-applicant-fix-draft',
            ],
            '申請者は取り下げた稟議を直せない' => [
                'uri' => 'app://self/request?requestId=' . self::WITHDRAWN . '#link=self:doUpdateRequest?' . http_build_query(['title' => '直す']),
                'code' => 409,
                'path' => '/request-edit',
                'body' => ['message' => 'この稟議は、今の状態ではできません（取り下げ済みなので直せません）'],
                'description' => '取り下げた稟議は直せず、409 で断られる。',
                'flow' => 'flow-applicant-fix-draft',
            ],
            '別の申請者は他人の稟議を直せない' => [
                'uri' => 'app://self/request?requestId=' . self::OTHER_DRAFT . '#link=self:doUpdateRequest?' . http_build_query(['requestId' => self::SUBMITTED, 'title' => '直す']),
                'code' => 404,
                'path' => '/request-edit',
                'body' => ['message' => 'その稟議は見つかりません'],
                'description' => 'ほかの人の稟議は、直そうとしても見つからない。',
                'flow' => 'flow-applicant-fix-draft',
            ],
            '別の申請者は他人の稟議を開けない' => [
                'uri' => 'app://self/request?requestId=' . self::SUBMITTED,
                'code' => 404,
                'path' => '/request',
                'body' => ['message' => 'その稟議は見つかりません'],
                'description' => 'ほかの人の稟議を開くと、見つからない。',
                'flow' => 'flow-applicant-track-requests',
            ],
            '申請者は提出済みの稟議を提出し直しても提出日時が変わらない' => [
                'uri' => 'app://self/request?requestId=' . self::SUBMITTED . '#link=self:doSubmitRequest',
                'code' => 200,
                'path' => '/request',
                'body' => ['status' => 'submitted', 'submittedAt' => '2026-01-15T03:42:58.467210Z'],
                'description' => '提出済みの稟議にもう一度提出しても、提出した日時は変わらない。',
                'flow' => 'flow-applicant-submit-request',
            ],
            '申請者は承認済みの稟議を提出できない' => [
                'uri' => 'app://self/request?requestId=' . self::APPROVED . '#link=self:doSubmitRequest',
                'code' => 409,
                'path' => '/request-submit',
                'body' => ['message' => 'この稟議は、今の状態ではできません（承認済みなので提出できません）'],
                'description' => '承認済みの稟議は提出できず、409 で断られる。',
                'flow' => 'flow-applicant-submit-request',
            ],
            '申請者は取り下げた稟議を出し直せない' => [
                'uri' => 'app://self/request?requestId=' . self::WITHDRAWN . '#link=self:doSubmitRequest',
                'code' => 409,
                'path' => '/request-submit',
                'body' => ['message' => 'この稟議は、今の状態ではできません（取り下げ済みなので提出できません）'],
                'description' => '取り下げた稟議は出し直せず、409 で断られる。',
                'flow' => 'flow-applicant-withdraw-request',
            ],
            '申請者は却下された稟議を出し直せない' => [
                'uri' => 'app://self/request?requestId=' . self::REJECTED . '#link=self:doSubmitRequest',
                'code' => 409,
                'path' => '/request-submit',
                'body' => ['message' => 'この稟議は、今の状態ではできません（却下済みなので提出できません）'],
                'description' => '却下は最終で、直しても出し直せない。',
                'flow' => 'flow-approver-reject-request',
            ],
            '申請者は取り下げ済みの稟議にもう一度取り下げても結果が同じ' => [
                'uri' => 'app://self/request?requestId=' . self::WITHDRAWN . '#link=self:doWithdrawRequest',
                'code' => 200,
                'path' => '/request',
                'body' => ['status' => 'withdrawn'],
                'description' => '取り下げ済みの稟議にもう一度取り下げても、結果は同じ。',
                'flow' => 'flow-applicant-withdraw-request',
            ],
            '申請者は承認された稟議を取り下げられない' => [
                'uri' => 'app://self/request?requestId=' . self::APPROVED . '#link=self:doWithdrawRequest',
                'code' => 409,
                'path' => '/request-withdraw',
                'body' => ['message' => 'この稟議は、今の状態ではできません（承認済みなので取り下げられません）'],
                'description' => '承認された稟議は取り下げられず、409 で断られる。',
                'flow' => 'flow-applicant-withdraw-request',
            ],
            '申請者は却下された稟議を取り下げられない' => [
                'uri' => 'app://self/request?requestId=' . self::REJECTED . '#link=self:doWithdrawRequest',
                'code' => 409,
                'path' => '/request-withdraw',
                'body' => ['message' => 'この稟議は、今の状態ではできません（却下済みなので取り下げられません）'],
                'description' => '却下された稟議は取り下げられず、409 で断られる。',
                'flow' => 'flow-applicant-withdraw-request',
            ],
            '申請者は下書きを取り下げられない' => [
                'uri' => 'app://self/request?requestId=' . self::DRAFT . '#link=self:doWithdrawRequest',
                'code' => 409,
                'path' => '/request-withdraw',
                'body' => ['message' => 'この稟議は、今の状態ではできません（下書きなので取り下げられません）'],
                'description' => '下書きは取り下げられない。要らなければ捨てる。',
                'flow' => 'flow-applicant-withdraw-request',
            ],
            '申請者は提出した稟議を捨てられない' => [
                'uri' => 'app://self/request?requestId=' . self::SUBMITTED . '#link=self:doDeleteRequest',
                'code' => 409,
                'path' => '/request-discard',
                'body' => ['message' => 'この稟議は、今の状態ではできません（提出済みなので捨てられません）'],
                'description' => '提出した稟議は捨てられず、取り下げる。',
                'flow' => 'flow-applicant-discard-draft',
            ],
            '承認者でない人は判断待ちの一覧を開けない' => [
                'uri' => 'app://self/inbox',
                'code' => 403,
                'path' => '/inbox',
                'body' => ['message' => 'この画面は承認者だけが使えます'],
                'description' => '承認者でない人が判断待ちの一覧を開くと、403 で断られる。',
                'flow' => 'flow-approver-find-pending',
            ],
            '承認者は判断待ちの他人の稟議を開ける' => [
                'uri' => 'app://self/request?requestId=' . self::OLDEST_PENDING,
                'code' => 200,
                'path' => '/request',
                'body' => ['status' => 'submitted', 'applicantName' => '高橋健'],
                'description' => '承認者は判断待ちの他人の稟議を、申請者と同じ画面で開ける。',
                'flow' => 'flow-approver-check-request',
            ],
            '承認者は判断待ちでない他人の稟議を開けない' => [
                'uri' => 'app://self/request?requestId=' . self::OTHER_APPROVED,
                'code' => 404,
                'path' => '/request',
                'body' => ['message' => 'その稟議は見つかりません'],
                'description' => '承認者でも、判断待ちでない他人の稟議は開けない。',
                'flow' => 'flow-approver-check-request',
            ],
            '承認者は自分の稟議を確かめられない' => [
                'uri' => 'app://self/review?requestId=' . self::APPROVER_OWN,
                'code' => 404,
                'path' => '/review',
                'body' => ['message' => 'その稟議は見つかりません'],
                'description' => '自分の稟議は判断できず、確かめる画面も開けない。',
                'flow' => 'flow-approver-check-request',
            ],
            '承認者は下書きの稟議を確かめられない' => [
                'uri' => 'app://self/review?requestId=' . self::OTHER_DRAFT,
                'code' => 404,
                'path' => '/review',
                'body' => ['message' => 'その稟議は見つかりません'],
                'description' => '判断待ちでない稟議は、確かめる画面で見つからない。',
                'flow' => 'flow-approver-check-request',
            ],
            '承認者は承認済みの稟議を確かめられない' => [
                'uri' => 'app://self/review?requestId=' . self::OTHER_APPROVED,
                'code' => 404,
                'path' => '/review',
                'body' => ['message' => 'その稟議は見つかりません'],
                'description' => '判断済みの稟議は、確かめる画面で見つからない。',
                'flow' => 'flow-approver-check-request',
            ],
            '承認者でない人は稟議を確かめる画面を開けない' => [
                'uri' => 'app://self/review?requestId=' . self::OLDEST_PENDING,
                'code' => 403,
                'path' => '/review',
                'body' => ['message' => 'この画面は承認者だけが使えます'],
                'description' => '承認者でない人が確かめる画面を開くと、403 で断られる。',
                'flow' => 'flow-approver-check-request',
            ],
            '承認者は確かめたあとに出し直された稟議を承認の確認に進めない' => [
                'uri' => 'app://self/approve-confirm?' . http_build_query(['requestId' => self::OLDEST_PENDING, 'submittedAt' => self::STALE_AT]),
                'code' => 409,
                'path' => '/approve-confirm',
                'body' => ['message' => 'この稟議は出し直されました。開き直して確かめてください'],
                'description' => '確かめたあとに出し直された稟議は、承認の確認に進めない。',
                'flow' => 'flow-approver-approve-request',
            ],
            '承認者は確かめたあとに出し直された稟議を判断できない' => [
                'uri' => 'app://self/review?requestId=' . self::OLDEST_PENDING . '#link=self:doRejectRequest?' . http_build_query(['submittedAt' => self::STALE_AT, 'comment' => '理由']),
                'code' => 409,
                'path' => '/request-reject',
                'body' => ['message' => 'この稟議は出し直されました。開き直して確かめてください'],
                'description' => '確かめたあとに出し直された稟議は、そのままでは判断できない。',
                'flow' => 'flow-approver-reject-request',
            ],
            '承認者は判断待ちでない他人の稟議の履歴を見られない' => [
                'uri' => 'app://self/request-history?requestId=' . self::OTHER_APPROVED,
                'code' => 404,
                'path' => '/request-history',
                'body' => ['message' => 'その稟議は見つかりません'],
                'description' => '判断待ちでない他人の稟議の履歴は、承認者でも見られない。',
                'flow' => 'flow-trace-decisions',
            ],
            '申請者は他人の稟議の履歴を見られない' => [
                'uri' => 'app://self/request-history?requestId=' . self::OTHER_APPROVED,
                'code' => 404,
                'path' => '/request-history',
                'body' => ['message' => 'その稟議は見つかりません'],
                'description' => 'ほかの人の稟議の履歴は、見つからない。',
                'flow' => 'flow-trace-decisions',
            ],
            '承認者も申請者として稟議を書ける' => [
                'uri' => 'app://self/requests#link=self:doCreateRequest?' . http_build_query(['title' => '備品の購入', 'body' => '付箋を買います。', 'amount' => 1200]),
                'code' => 200,
                'path' => '/request',
                'body' => ['status' => 'draft', 'applicantName' => '佐藤太郎'],
                'description' => '承認者も、申請者として稟議を書ける。',
                'flow' => 'flow-applicant-draft-request',
            ],
        ];
    }
}
