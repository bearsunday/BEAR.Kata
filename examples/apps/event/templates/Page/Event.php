<?php
/**
 * @var string $eventId
 * @var string $title
 * @var string $startsAt
 * @var string $endsAt
 * @var string $place
 * @var int $capacity
 * @var int $remainingSeats
 * @var string $availability
 * @var string $descriptionHtml
 * @var string $idempotencyKey
 * @var string|null $message
 */
?>
{{ setLayout('layout/Default') }}
<?php if (isset($message)): ?>
  {{= render('partial/Message', ['messages' => [$message], 'forOrganizers' => false]) }}
<?php else: ?>
{{ setBlock('title') ~}}{{h $title }} - イベント{{ endBlock() }}
<section class="Event">
  <span class="eventId" hidden>{{h $eventId }}</span>
  <h1 class="title">{{h $title }}</h1>
  <p><data class="availability" value="{{h $availability }}">{{h availabilityWord($availability) }}</data></p>
  <dl>
    <dt>日時</dt>
    <dd><time class="startsAt" datetime="{{h $startsAt }}">{{h japanTime($startsAt) }}</time> 〜 <time class="endsAt" datetime="{{h $endsAt }}">{{h japanClock($endsAt) }}</time></dd>
    <dt>場所</dt>
    <dd class="place">{{h $place }}</dd>
    <dt>残りの席</dt>
    <dd><span class="remainingSeats">{{h $remainingSeats }}</span> 席（定員 <span class="capacity">{{h $capacity }}</span> 人）</dd>
  </dl>
  <?php if ($availability !== 'open'): ?>
    <p>{{h whyNotOpen($availability) }}</p>
  <?php endif ?>
  <div class="description">{{= $descriptionHtml }}</div>
  <?php if ($availability === 'open'): ?>
    <form method="post" action="/applications" class="doApplyEvent">
      <h2>申し込む</h2>
      {{= csrfField() }}
      <input type="hidden" name="eventId" value="{{h $eventId }}" class="eventId">
      <input type="hidden" name="idempotencyKey" value="{{h $idempotencyKey }}" class="idempotencyKey">
      <label>名前（50 文字まで） <input type="text" name="attendeeName" class="attendeeName" maxlength="50" autocomplete="name" required placeholder="新井みどり"></label>
      <label>メールアドレス <input type="email" name="email" class="email" maxlength="254" autocomplete="email" required placeholder="midori@example.com"></label>
      <p>名前とメールアドレスは、主催者と、申込の控えのリンクを持つ人にだけ見えます。</p>
      <button type="submit">申し込む</button>
    </form>
  <?php endif ?>
  <p><a href="/events" class="goEventList">これから開かれるイベントの一覧へ</a></p>
</section>
<?php endif ?>
