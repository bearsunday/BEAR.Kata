<?php
/**
 * @var string $requestId
 * @var string $title
 * @var int $amount
 * @var string $applicantName
 * @var string $submittedAt
 * @var string|null $message
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}承認の確認 - 承認ワークフロー{{ endBlock() }}
<?php if (isset($message)): ?>
  {{= render('partial/Message') }}
<?php elseif (isset($requestId, $title, $amount, $applicantName, $submittedAt)): ?>
<section class="ApproveConfirm">
  <span class="requestId" hidden>{{h $requestId }}</span>
  <h1 class="title">{{h $title }}</h1>
  <dl>
    <dt>申請者</dt><dd class="applicantName">{{h $applicantName }}</dd>
    <dt>金額</dt><dd class="amount">{{h amount($amount) }}</dd>
    <dt>提出</dt><dd><time class="submittedAt" datetime="{{h $submittedAt }}">{{h japanTime($submittedAt) }}</time></dd>
  </dl>
  <form method="post" action="/request-approve" class="doApproveRequest">
    {{= csrfField() }}
    <input type="hidden" name="requestId" value="{{h $requestId }}" class="requestId">
    <input type="hidden" name="submittedAt" value="{{h $submittedAt }}" class="submittedAt">
    <label>コメント <textarea name="comment" class="comment" maxlength="500"></textarea></label>
    <button type="submit" title="Approve">この内容で承認する</button>
  </form>
  <nav>
    <a href="/review?requestId={{h $requestId }}" class="goReview" title="Review a request">審査へ戻る</a>
  </nav>
</section>
<?php endif ?>
