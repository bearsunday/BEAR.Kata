<?php

/**
 * @var int $bookId
 * @var string $title
 * @var string $author
 * @var string $availability
 * @var string|null $dueOn
 * @var bool $overdue
 * @var int $waitingCount
 * @var bool $borrowedByMe
 * @var int|null $position
 * @var string|null $holdUntil
 * @var string|null $message
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}本 - 自治会の図書室{{ endBlock() }}
<?php
if (isset($message)): ?>
  {{= render('partial/Message') }}
<?php return; endif;
?>
<section class="Book">
  <h1 class="title">{{h $title }}</h1>
  <p><span class="author">{{h $author }}</span> <small>番号 <span class="bookId">{{h $bookId }}</span></small></p>
  <p><span class="availability" data-state="{{h $availability }}">{{h availabilityWord($availability) }}</span></p>
  <dl>
    <?php if (isset($dueOn)): ?>
      <dt>返る予定</dt>
      <dd><time class="dueOn" datetime="{{h $dueOn }}">{{h dateWord($dueOn) }}</time><?php if ($overdue): ?> <strong class="overdue">予定を過ぎています</strong><?php endif ?></dd>
    <?php endif ?>
    <dt>予約を待っている人</dt>
    <dd><span class="waitingCount">{{h $waitingCount }}</span> 人</dd>
    <?php if (isset($position)): ?>
      <dt>あなたの順番</dt>
      <dd><span class="position">{{h $position }}</span> 番目</dd>
    <?php endif ?>
  </dl>
  <?php if (isset($holdUntil)): ?>
    <p role="status">あなたのために取り置いています。<time class="holdUntil" datetime="{{h $holdUntil }}">{{h dateWord($holdUntil) }}</time>までに、カウンターで借りてください。</p>
  <?php elseif ($borrowedByMe): ?>
    <p role="status">あなたが借りています。</p>
  <?php elseif ($availability === 'available'): ?>
    <p role="status">カウンターで借りられます。</p>
  <?php elseif (! isset($position)): ?>
    <form method="post" action="/book-reserve" class="doReserveBook">
      {{= csrfField() }}
      <input type="hidden" name="bookId" value="{{h $bookId }}" class="bookId">
      <button type="submit" title="Reserve the book">予約する</button>
    </form>
  <?php endif ?>
  <nav aria-label="関連">
    <a href="/my-shelf" class="goMyShelf" title="See my loans and reservations">自分の貸出と予約</a>
    <a href="/books" class="goBookList" title="Search the books">本を探す</a>
  </nav>
</section>
