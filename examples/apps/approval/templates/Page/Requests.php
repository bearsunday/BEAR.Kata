<?php
/**
 * @var int $page
 * @var int $lastPage
 * @var list<array{requestId: string, title: string, status: string, submittedAt: string|null}> $requests
 * @var string|null $message
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}自分の稟議 - 承認ワークフロー{{ endBlock() }}
<?php if (isset($message)): ?>
  {{= render('partial/Message') }}
<?php elseif (isset($requests, $page, $lastPage)): ?>
<section class="MyRequestList">
  <h1>自分の稟議</h1>
  <form method="post" action="/requests" class="doCreateRequest">
    {{= csrfField() }}
    <label>題名 <input type="text" name="title" class="title" maxlength="50" required></label>
    <label>本文 <textarea name="body" class="body" maxlength="1000" required></textarea></label>
    <label>金額 <input type="number" name="amount" class="amount" min="0" max="1000000000" required></label>
    <button type="submit" title="Draft a request">下書きを作る</button>
  </form>
  <?php if ($requests === []): ?>
    <p class="empty">稟議はまだありません</p>
  <?php else: ?>
    <ul>
      <?php foreach ($requests as $request): ?>
        <li>
          <span class="requestId" hidden>{{h $request['requestId'] }}</span>
          <a href="/request?requestId={{h $request['requestId'] }}" class="goRequest" title="Open my request"><span class="title">{{h $request['title'] }}</span></a>
          <span class="status">{{h statusWord($request['status']) }}</span>
          <?php if ($request['submittedAt'] !== null): ?>
            <time class="submittedAt" datetime="{{h $request['submittedAt'] }}">{{h japanTime($request['submittedAt']) }}</time>
          <?php endif ?>
        </li>
      <?php endforeach ?>
    </ul>
    <nav>
      <?php if ($page > 1): ?>
        <a href="/requests?page={{h $page - 1 }}" class="goMyRequestList" title="List my requests">前へ</a>
      <?php endif ?>
      <span class="page">{{h $page }}</span> / <span class="lastPage">{{h $lastPage }}</span>
      <?php if ($page < $lastPage): ?>
        <a href="/requests?page={{h $page + 1 }}" class="goMyRequestList" title="List my requests">次へ</a>
      <?php endif ?>
    </nav>
  <?php endif ?>
</section>
<?php endif ?>
