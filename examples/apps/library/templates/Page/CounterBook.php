<?php

/**
 * @var int $bookId
 * @var string $title
 * @var string $author
 * @var string $availability
 * @var int $waitingCount
 * @var array{loanId: string, memberId: int, memberName: string, lentOn: string, dueOn: string, overdue: bool}|null $loan
 * @var array{memberId: int, memberName: string, holdUntil: string}|null $hold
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
<section class="CounterBook">
  <h1 class="title">{{h $title }}</h1>
  <p><span class="author">{{h $author }}</span> <small>番号 <span class="bookId">{{h $bookId }}</span></small></p>
  <p><span class="availability" data-state="{{h $availability }}">{{h availabilityWord($availability) }}</span></p>
  <dl>
    <?php if (isset($loan)): ?>
      <dt>借りている人</dt>
      <dd><strong class="memberName">{{h $loan['memberName'] }}</strong> さん（利用者番号 <span class="memberId">{{h $loan['memberId'] }}</span>）</dd>
      <dt>貸した日</dt>
      <dd><time class="lentOn" datetime="{{h $loan['lentOn'] }}">{{h dateWord($loan['lentOn']) }}</time></dd>
      <dt>期限</dt>
      <dd><time class="dueOn" datetime="{{h $loan['dueOn'] }}">{{h dateWord($loan['dueOn']) }}</time><?php if ($loan['overdue']): ?> <strong class="overdue">過ぎています</strong><?php endif ?></dd>
    <?php endif ?>
    <?php if (isset($hold)): ?>
      <dt>取り置いている人</dt>
      <dd><strong class="memberName">{{h $hold['memberName'] }}</strong> さん（利用者番号 <span class="memberId">{{h $hold['memberId'] }}</span>）</dd>
      <dt>取り置きの期限</dt>
      <dd><time class="holdUntil" datetime="{{h $hold['holdUntil'] }}">{{h dateWord($hold['holdUntil']) }}</time></dd>
    <?php endif ?>
    <dt>予約を待っている人</dt>
    <dd><span class="waitingCount">{{h $waitingCount }}</span> 人</dd>
  </dl>
  <?php if (isset($loan)): ?>
    <form method="post" action="/loan-return" class="doReturnBook">
      {{= csrfField() }}
      <input type="hidden" name="loanId" value="{{h $loan['loanId'] }}" class="loanId">
      <button type="submit" title="Take the book back">返却済みにする</button>
    </form>
  <?php else: ?>
    <form method="post" action="/book-lend" class="doLendBook">
      {{= csrfField() }}
      <input type="hidden" name="bookId" value="{{h $bookId }}" class="bookId">
      <label for="memberId">利用者番号</label>
      <input type="text" inputmode="numeric" pattern="[0-9]+" id="memberId" name="memberId" class="memberId" required autofocus autocomplete="off">
      <button type="submit" title="Lend the book">貸す</button>
    </form>
  <?php endif ?>
  <nav aria-label="関連">
    <?php if (isset($loan)): ?>
      <a href="/loan?loanId={{h $loan['loanId'] }}" class="goLoan" title="Open the loan">この貸出</a>
    <?php endif ?>
    <a href="/counter" class="goCounter" title="Open the counter">カウンターへ</a>
  </nav>
</section>
