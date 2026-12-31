<?php

/**
 * @var list<array{bookId: int, title: string, author: string, dueOn: string, overdue: bool}> $loans
 * @var list<array{reservationId: string, bookId: int, title: string, author: string, position: int, holdUntil: string|null}> $reservations
 * @var string|null $message
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}自分の貸出と予約 - 自治会の図書室{{ endBlock() }}
<?php
if (isset($message)): ?>
  {{= render('partial/Message') }}
<?php return; endif;
?>
<section class="MyShelf">
  <h1>自分の貸出と予約</h1>
  <h2>借りている本</h2>
  <?php if ($loans === []): ?>
    <p class="empty">借りている本はありません</p>
  <?php else: ?>
    <ul>
      <?php foreach ($loans as $loan): ?>
        <li>
          <a href="/book?bookId={{h $loan['bookId'] }}" class="goBook" title="Open a book"><span class="title">{{h $loan['title'] }}</span></a>
          <span class="author">{{h $loan['author'] }}</span>
          <small>番号 <span class="bookId">{{h $loan['bookId'] }}</span></small>
          <span>返す期限 <time class="dueOn" datetime="{{h $loan['dueOn'] }}">{{h dateWord($loan['dueOn']) }}</time><?php if ($loan['overdue']): ?> <strong class="overdue">過ぎています</strong><?php endif ?></span>
        </li>
      <?php endforeach ?>
    </ul>
  <?php endif ?>
  <h2>予約</h2>
  <?php if ($reservations === []): ?>
    <p class="empty">予約はありません</p>
  <?php else: ?>
    <ul>
      <?php foreach ($reservations as $reservation): ?>
        <li>
          <span class="reservationId" hidden>{{h $reservation['reservationId'] }}</span>
          <a href="/book?bookId={{h $reservation['bookId'] }}" class="goBook" title="Open a book"><span class="title">{{h $reservation['title'] }}</span></a>
          <span class="author">{{h $reservation['author'] }}</span>
          <small>番号 <span class="bookId">{{h $reservation['bookId'] }}</span></small>
          <?php if ($reservation['holdUntil'] !== null): ?>
            <span><strong>取り置き中</strong> <time class="holdUntil" datetime="{{h $reservation['holdUntil'] }}">{{h dateWord($reservation['holdUntil']) }}</time>までに借りてください</span>
          <?php else: ?>
            <span><span class="position">{{h $reservation['position'] }}</span> 番目に待っています</span>
          <?php endif ?>
          <details>
            <summary>予約を取り消す</summary>
            <p>取り消すと、順番は次の人に移ります。</p>
            <form method="post" action="/reservation-cancel" class="doCancelReservation">
              {{= csrfField() }}
              <input type="hidden" name="reservationId" value="{{h $reservation['reservationId'] }}" class="reservationId">
              <button type="submit" title="Cancel my reservation">取り消す</button>
            </form>
          </details>
        </li>
      <?php endforeach ?>
    </ul>
  <?php endif ?>
  <nav aria-label="関連"><a href="/books" class="goBookList" title="Search the books">本を探す</a></nav>
</section>
