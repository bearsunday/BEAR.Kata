<?php

/**
 * @var list<array{bookId: int, title: string, memberId: int, memberName: string, holdUntil: string}> $holds
 * @var string|null $message
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}カウンター - 自治会の図書室{{ endBlock() }}
<?php
if (isset($message)): ?>
  {{= render('partial/Message') }}
<?php return; endif;
?>
<section class="Counter">
  <h1>カウンター</h1>
  <form method="get" action="/counter-book" class="goCounterBook">
    <label for="bookId">本の番号</label>
    <input type="text" inputmode="numeric" pattern="[0-9]+" id="bookId" name="bookId" class="bookId" required autofocus autocomplete="off">
    <button type="submit" title="Open a book at the counter">本を開く</button>
  </form>
  <h2>取り置いている本</h2>
  <?php if ($holds === []): ?>
    <p class="empty">取り置いている本はありません</p>
  <?php else: ?>
    <ul>
      <?php foreach ($holds as $hold): ?>
        <li>
          <a href="/counter-book?bookId={{h $hold['bookId'] }}" class="goCounterBook" title="Open a book at the counter"><span class="title">{{h $hold['title'] }}</span></a>
          <small>番号 <span class="bookId">{{h $hold['bookId'] }}</span></small>
          <span><strong class="memberName">{{h $hold['memberName'] }}</strong> さん（利用者番号 <span class="memberId">{{h $hold['memberId'] }}</span>）</span>
          <span><time class="holdUntil" datetime="{{h $hold['holdUntil'] }}">{{h dateWord($hold['holdUntil']) }}</time>まで</span>
        </li>
      <?php endforeach ?>
    </ul>
  <?php endif ?>
  <nav aria-label="関連">
    <a href="/overdue-loans" class="goOverdueLoanList" title="List the overdue loans">延滞の一覧</a>
    <a href="/books" class="goBookList" title="Search the books">本を探す</a>
  </nav>
</section>
