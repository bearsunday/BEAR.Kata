<?php
/**
 * @var int $page
 * @var int $lastPage
 * @var list<array{requestId: string, title: string, applicantName: string, amount: int, submittedAt: string}> $requests
 * @var string|null $message
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}承認待ち - 承認ワークフロー{{ endBlock() }}
<?php if (isset($message)): ?>
  {{= render('partial/Message') }}
<?php elseif (isset($requests, $page, $lastPage)): ?>
<section class="ApprovalInbox">
  <h1>承認待ち</h1>
  <?php if ($requests === []): ?>
    <p class="empty">承認待ちの稟議はありません</p>
  <?php else: ?>
    <ul>
      <?php foreach ($requests as $request): ?>
        <li>
          <span class="requestId" hidden>{{h $request['requestId'] }}</span>
          <a href="/review?requestId={{h $request['requestId'] }}" class="goReview" title="Review a request"><span class="title">{{h $request['title'] }}</span></a>
          <span class="applicantName">{{h $request['applicantName'] }}</span>
          <span class="amount">{{h amount($request['amount']) }}</span>
          <time class="submittedAt" datetime="{{h $request['submittedAt'] }}">{{h japanTime($request['submittedAt']) }}</time>
        </li>
      <?php endforeach ?>
    </ul>
    <nav>
      <?php if ($page > 1): ?>
        <a href="/inbox?page={{h $page - 1 }}" class="goApprovalInbox" title="Open my approval inbox">前へ</a>
      <?php endif ?>
      <span class="page">{{h $page }}</span> / <span class="lastPage">{{h $lastPage }}</span>
      <?php if ($page < $lastPage): ?>
        <a href="/inbox?page={{h $page + 1 }}" class="goApprovalInbox" title="Open my approval inbox">次へ</a>
      <?php endif ?>
    </nav>
  <?php endif ?>
</section>
<?php endif ?>
