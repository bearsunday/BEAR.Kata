<?php

declare(strict_types=1);

namespace MyVendor\Approval\Renderer;

use BEAR\Csrf\Html\CsrfHiddenInput;
use DateTimeImmutable;
use DateTimeZone;
use MyVendor\Approval\Auth\Member;
use MyVendor\Approval\Auth\UserInterface;
use Qiq\Helper\Html\HtmlHelpers;

use function ceil;
use function number_format;
use function sprintf;

/** Qiq's HTML helpers plus the words, formats and sign-in state the templates share. */
final class ApprovalHelpers extends HtmlHelpers
{
    private const array STATUS_WORDS = [
        'draft' => '下書き',
        'pending' => '承認待ち',
        'approved' => '承認済み',
        'rejected' => '却下',
        'sent_back' => '差し戻し',
    ];
    private const array EVENT_WORDS = [
        'submitted' => '提出',
        'withdrawn' => '取り下げ',
        'approved' => '承認',
        'sent_back' => '差し戻し',
        'rejected' => '却下',
    ];
    private const array MESSAGE_WORDS = [
        'Sign-in is not configured' => 'サインインの設定がまだありません。管理者に連絡してください。',
        'Request not found' => '申請が見つかりません。',
        'Attachment not found' => '添付ファイルが見つかりません。',
        'Only approvers can see the waiting requests' => '承認待ちの一覧は承認者だけが見られます。',
        'Only approvers can decide a request' => '承認者だけが判断できます。',
        'You cannot decide your own request' => '自分の申請は判断できません。',
        'The request has already been decided' => 'この申請はすでに判断されています。',
        'Only the requester can attach a document' => '書類を添付できるのは申請した人だけです。',
        'Only the requester can discard a request' => '下書きを破棄できるのは申請した人だけです。',
        'Only the requester can edit a request' => '申請を編集できるのは申請した人だけです。',
        'Only the requester can remove a document' => '書類を外せるのは申請した人だけです。',
        'Only the requester can submit a request' => '申請を提出できるのは申請した人だけです。',
        'Only the requester can withdraw a request' => '申請を取り下げられるのは申請した人だけです。',
        'Only a draft or a sent back request can be edited' => '編集できるのは下書きと差し戻しの申請だけです。',
        'Only a draft can be discarded' => '破棄できるのは下書きだけです。',
        'Documents can be attached only to a draft or a sent back request' => '書類を添付できるのは下書きと差し戻しの申請だけです。',
        'Documents can be removed only from a draft or a sent back request' => '書類を外せるのは下書きと差し戻しの申請だけです。',
        'A request can have up to 5 documents' => '書類は 1 件の申請に 5 つまで添付できます。',
        'This type of file cannot be attached' => 'この種類のファイルは添付できません。PDF、画像、Office 文書を選んでください。',
        'The sign-in could not be confirmed' => 'サインインを確認できませんでした。もう一度お試しください。',
        'Only company staff can sign in' => '社内の方だけがサインインできます。',
    ];
    private const string JAPAN = 'Asia/Tokyo';
    private const int BYTES_PER_KB = 1024;

    public function __construct(
        private readonly CsrfHiddenInput $csrfHiddenInput,
        private readonly UserInterface $user,
    ) {
        parent::__construct();
    }

    /** Already escaped: emit it raw, as `{{= csrfField() }}`. */
    public function csrfField(): string
    {
        return ($this->csrfHiddenInput)();
    }

    public function signedInName(): string|null
    {
        return $this->user instanceof Member ? $this->user->name : null;
    }

    public function isApprover(): bool
    {
        return $this->user instanceof Member && $this->user->isApprover;
    }

    /** The Japanese sentence for an app message; an unknown message is shown as it is. */
    public function sentence(string $message): string
    {
        return self::MESSAGE_WORDS[$message] ?? $message;
    }

    public function yen(int $amount): string
    {
        return number_format($amount) . ' 円';
    }

    public function waitingDays(int $days): string
    {
        return $days === 0 ? '今日提出' : sprintf('%d 日待ち', $days);
    }

    public function statusWord(string $status): string
    {
        return self::STATUS_WORDS[$status] ?? $status;
    }

    public function eventWord(string $eventType): string
    {
        return self::EVENT_WORDS[$eventType] ?? $eventType;
    }

    /** `2026-01-06T03:26:32Z` as `2026-01-06 12:26`. */
    public function japanTime(string $utc): string
    {
        return (new DateTimeImmutable($utc))->setTimezone(new DateTimeZone(self::JAPAN))->format('Y-m-d H:i');
    }

    public function kilobytes(int $bytes): string
    {
        return (int) ceil($bytes / self::BYTES_PER_KB) . ' KB';
    }
}
