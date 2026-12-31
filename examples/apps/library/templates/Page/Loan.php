<?php

/**
 * @var string $loanId
 * @var int $bookId
 * @var string $title
 * @var string $author
 * @var int $memberId
 * @var string $memberName
 * @var string $lentOn
 * @var string $dueOn
 * @var string|null $returnedOn
 * @var array{memberId: int, memberName: string, holdUntil: string}|null $hold
 * @var string|null $message
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}貸出 - 自治会の図書室{{ endBlock() }}
<?php
if (isset($message)): ?>
  {{= render('partial/Message') }}
<?php return; endif;
?>
<section class="Loan">
  <span class="loanId" hidden>{{h $loanId }}</span>
  <h1><?php if (isset($returnedOn)): ?>返却済みです<?php else: ?>貸し出しています<?php endif ?></h1>
  <?php if (isset($hold)): ?>
    <p role="status"><strong class="memberName">{{h $hold['memberName'] }}</strong> さん（利用者番号 <span class="memberId">{{h $hold['memberId'] }}</span>）のために取り置いてください。<time class="holdUntil" datetime="{{h $hold['holdUntil'] }}">{{h dateWord($hold['holdUntil']) }}</time>まで。</p>
  <?php elseif (isset($returnedOn)): ?>
    <p role="status">取り置く人はいません。棚に戻してください。</p>
  <?php endif ?>
  <dl>
    <dt>本</dt>
    <dd><span class="title">{{h $title }}</span> <span class="author">{{h $author }}</span> <small>番号 <span class="bookId">{{h $bookId }}</span></small></dd>
    <dt>借りた人</dt>
    <dd><span class="memberName">{{h $memberName }}</span> さん（利用者番号 <span class="memberId">{{h $memberId }}</span>）</dd>
    <dt>貸した日</dt>
    <dd><time class="lentOn" datetime="{{h $lentOn }}">{{h dateWord($lentOn) }}</time></dd>
    <dt>期限</dt>
    <dd><time class="dueOn" datetime="{{h $dueOn }}">{{h dateWord($dueOn) }}</time></dd>
    <?php if (isset($returnedOn)): ?>
      <dt>返却した日</dt>
      <dd><time class="returnedOn" datetime="{{h $returnedOn }}">{{h dateWord($returnedOn) }}</time></dd>
    <?php endif ?>
  </dl>
  <?php if (! isset($returnedOn)): ?>
    <form method="post" action="/loan-return" class="doReturnBook">
      {{= csrfField() }}
      <input type="hidden" name="loanId" value="{{h $loanId }}" class="loanId">
      <button type="submit" title="Take the book back">返却済みにする</button>
    </form>
  <?php endif ?>
  <nav aria-label="関連">
    <a href="/counter" class="goCounter" title="Open the counter">カウンターへ</a>
    <a href="/counter-book?bookId={{h $bookId }}" class="goCounterBook" title="Open a book at the counter">この本を開く</a>
  </nav>
</section>
