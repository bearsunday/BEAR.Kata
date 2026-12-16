<?php
/**
 * @var string $requestId
 * @var string $title
 * @var string $body
 * @var int $amount
 * @var string $applicantName
 * @var string $submittedAt
 * @var list<array{attachmentId: string, fileName: string, mediaType: string, size: int}> $attachments
 * @var string|null $message
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}審査 - 承認ワークフロー{{ endBlock() }}
<?php if (isset($message)): ?>
  {{= render('partial/Message') }}
<?php elseif (isset($requestId, $title, $body, $amount, $applicantName, $submittedAt, $attachments)): ?>
<section class="Review">
  <span class="requestId" hidden>{{h $requestId }}</span>
  <h1 class="title">{{h $title }}</h1>
  <dl>
    <dt>申請者</dt><dd class="applicantName">{{h $applicantName }}</dd>
    <dt>金額</dt><dd class="amount">{{h amount($amount) }}</dd>
    <dt>提出</dt><dd><time class="submittedAt" datetime="{{h $submittedAt }}">{{h japanTime($submittedAt) }}</time></dd>
    <dt>本文</dt><dd class="body">{{h $body }}</dd>
  </dl>
  <ul>
    <?php foreach ($attachments as $attachment): ?>
      <li>
        <span class="attachmentId" hidden>{{h $attachment['attachmentId'] }}</span>
        <a href="/attachment?attachmentId={{h $attachment['attachmentId'] }}" class="goAttachment" title="Open an attached file"><span class="attachment">{{h $attachment['fileName'] }}</span></a>
        <span class="size">{{h kilobytes($attachment['size']) }}</span>
      </li>
    <?php endforeach ?>
  </ul>
  <form method="get" action="/approve-confirm" class="goApproveConfirm">
    <input type="hidden" name="requestId" value="{{h $requestId }}" class="requestId">
    <input type="hidden" name="submittedAt" value="{{h $submittedAt }}" class="submittedAt">
    <button type="submit" title="Confirm before approving">承認する</button>
  </form>
  <form method="post" action="/request-reject" class="doRejectRequest">
    {{= csrfField() }}
    <input type="hidden" name="requestId" value="{{h $requestId }}" class="requestId">
    <input type="hidden" name="submittedAt" value="{{h $submittedAt }}" class="submittedAt">
    <label>理由 <textarea name="comment" class="comment" maxlength="500" required></textarea></label>
    <button type="submit" title="Reject">却下する</button>
  </form>
  <form method="post" action="/request-return" class="doReturnRequest">
    {{= csrfField() }}
    <input type="hidden" name="requestId" value="{{h $requestId }}" class="requestId">
    <input type="hidden" name="submittedAt" value="{{h $submittedAt }}" class="submittedAt">
    <label>理由 <textarea name="comment" class="comment" maxlength="500" required></textarea></label>
    <button type="submit" title="Return for revision">差し戻す</button>
  </form>
  <nav>
    <a href="/request-history?requestId={{h $requestId }}" class="goHistory" title="See the decision history">判断の履歴</a>
    <a href="/inbox" class="goApprovalInbox" title="Open my approval inbox">承認待ちへ</a>
  </nav>
</section>
<?php endif ?>
