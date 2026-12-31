<?php

/**
 * @var list<array{loanId: string, bookId: int, title: string, memberId: int, memberName: string, phone: string, dueOn: string, daysOverdue: int}> $loans
 * @var string|null $message
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}延滞の一覧 - 自治会の図書室{{ endBlock() }}
<?php
if (isset($message)): ?>
  {{= render('partial/Message') }}
<?php return; endif;
?>
<section class="OverdueLoanList">
  <h1>延滞の一覧</h1>
  <?php if ($loans === []): ?>
    <p class="empty">延滞している貸出はありません</p>
  <?php else: ?>
    <ul>
      <?php foreach ($loans as $loan): ?>
        <li>
          <span class="loanId" hidden>{{h $loan['loanId'] }}</span>
          <strong><span class="daysOverdue">{{h $loan['daysOverdue'] }}</span> 日の遅れ</strong>
          <span><strong class="memberName">{{h $loan['memberName'] }}</strong> さん（利用者番号 <span class="memberId">{{h $loan['memberId'] }}</span>）</span>
          <span>電話 <a href="tel:{{h $loan['phone'] }}"><span class="phone">{{h $loan['phone'] }}</span></a></span>
          <a href="/counter-book?bookId={{h $loan['bookId'] }}" class="goCounterBook" title="Open a book at the counter"><span class="title">{{h $loan['title'] }}</span></a>
          <small>番号 <span class="bookId">{{h $loan['bookId'] }}</span></small>
          <span>期限 <time class="dueOn" datetime="{{h $loan['dueOn'] }}">{{h dateWord($loan['dueOn']) }}</time></span>
        </li>
      <?php endforeach ?>
    </ul>
  <?php endif ?>
  <nav aria-label="関連"><a href="/counter" class="goCounter" title="Open the counter">カウンターへ</a></nav>
</section>
