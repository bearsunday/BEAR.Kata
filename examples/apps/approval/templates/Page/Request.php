<?php
/**
 * @var string $requestId
 * @var string $title
 * @var string $body
 * @var int $amount
 * @var string $status
 * @var string $applicantName
 * @var string|null $submittedAt
 * @var string|null $comment
 * @var list<array{attachmentId: string, fileName: string, mediaType: string, size: int}> $attachments
 * @var bool $mine
 * @var string|null $message
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}稟議 - 承認ワークフロー{{ endBlock() }}
<?php if (isset($message)): ?>
  {{= render('partial/Message') }}
<?php elseif (isset($requestId, $title, $body, $amount, $status, $applicantName, $attachments, $mine)): ?>
<?php
$editable = $mine && in_array($status, ['draft', 'returned'], true);
$withdrawable = $mine && in_array($status, ['submitted', 'returned'], true);
?>
<section class="Request">
  <span class="requestId" hidden>{{h $requestId }}</span>
  <h1 class="title">{{h $title }}</h1>
  <span class="status">{{h statusWord($status) }}</span>
  <dl>
    <dt>申請者</dt><dd class="applicantName">{{h $applicantName }}</dd>
    <dt>金額</dt><dd class="amount">{{h amount($amount) }}</dd>
    <?php if (isset($submittedAt)): ?>
      <dt>提出</dt><dd><time class="submittedAt" datetime="{{h $submittedAt }}">{{h japanTime($submittedAt) }}</time></dd>
    <?php endif ?>
    <dt>本文</dt><dd class="body">{{h $body }}</dd>
    <?php if (isset($comment)): ?>
      <dt>承認者のコメント</dt><dd class="comment">{{h $comment }}</dd>
    <?php endif ?>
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
  <?php if ($editable): ?>
    <form method="post" action="/request-edit" class="doUpdateRequest">
      {{= csrfField() }}
      <input type="hidden" name="requestId" value="{{h $requestId }}" class="requestId">
      <label>題名 <input type="text" name="title" value="{{h $title }}" class="title" maxlength="50" required></label>
      <label>本文 <textarea name="body" class="body" maxlength="1000" required>{{h $body }}</textarea></label>
      <label>金額 <input type="number" name="amount" value="{{h $amount }}" class="amount" min="0" max="1000000000" required></label>
      <button type="submit" title="Edit the draft">直す</button>
    </form>
    <form method="post" action="/request-attach" enctype="multipart/form-data" class="doAttachFile">
      {{= csrfField() }}
      <input type="hidden" name="requestId" value="{{h $requestId }}" class="requestId">
      <label>添付 <input type="file" name="attachment" class="attachment" accept="application/pdf,image/png,image/jpeg" required></label>
      <button type="submit" title="Attach a file">添付する</button>
    </form>
    <form method="post" action="/request-submit" class="doSubmitRequest">
      {{= csrfField() }}
      <input type="hidden" name="requestId" value="{{h $requestId }}" class="requestId">
      <button type="submit" title="Submit for approval">{{h $status === 'returned' ? '出し直す' : '提出する' }}</button>
    </form>
  <?php endif ?>
  <?php if ($withdrawable): ?>
    <form method="post" action="/request-withdraw" class="doWithdrawRequest">
      {{= csrfField() }}
      <input type="hidden" name="requestId" value="{{h $requestId }}" class="requestId">
      <button type="submit" title="Withdraw the request">取り下げる</button>
    </form>
  <?php endif ?>
  <?php if ($mine && $status === 'draft'): ?>
    <form method="post" action="/request-discard" class="doDeleteRequest">
      {{= csrfField() }}
      <input type="hidden" name="requestId" value="{{h $requestId }}" class="requestId">
      <button type="submit" title="Delete the draft">捨てる</button>
    </form>
  <?php endif ?>
  <nav>
    <a href="/request-history?requestId={{h $requestId }}" class="goHistory" title="See the decision history">判断の履歴</a>
    <a href="/requests" class="goMyRequestList" title="List my requests">一覧へ</a>
  </nav>
</section>
<?php endif ?>
