<?php
/**
 * @var string $eventId
 * @var string $title
 * @var string $startsAt
 * @var string $endsAt
 * @var string $place
 * @var int $capacity
 * @var int $remainingSeats
 * @var string $status
 * @var bool $started
 * @var int $applicationCount
 * @var string $descriptionHtml
 * @var array<string, string> $values
 * @var string $shown
 * @var string|null $message
 */
?>
{{ setLayout('layout/Organizer') }}
<?php if (isset($message)): ?>
  {{= render('partial/Message', ['messages' => [$message], 'forOrganizers' => true]) }}
<?php else: ?>
{{ setBlock('title') ~}}{{h $title }} - イベントの管理{{ endBlock() }}
<section class="OrganizerEvent">
  <span class="eventId" hidden>{{h $eventId }}</span>
  <h1 class="title">{{h $title }}</h1>
  <p><data class="status" value="{{h $status }}">{{h statusWord($status) }}</data><?php if ($started): ?> <span class="started">始まった</span><?php endif ?></p>
  <?php if ($status === 'cancelled'): ?>
    <p>中止したので、もう変えられません。</p>
  <?php elseif ($started): ?>
    <p>始まったので、もう変えられません。</p>
  <?php endif ?>
  <p>申込 <span class="applicationCount">{{h $applicationCount }}</span> 件（残りの席 <span class="remainingSeats">{{h $remainingSeats }}</span> 席、定員 <span class="capacity">{{h $capacity }}</span> 人） <a href="/applicants?eventId={{h $eventId }}" class="goApplicantList">申し込んだ人を見る</a></p>
  <?php if ($status === 'draft' && ! $started): ?>
    <form method="post" action="/event-publish" class="doPublishEvent">
      {{= csrfField() }}
      <input type="hidden" name="eventId" value="{{h $eventId }}" class="eventId">
      <p>公開すると、参加者の一覧に出て、申込の受付が始まります。公開したあとは、日時を変えられません。</p>
      <button type="submit">公開する</button>
    </form>
  <?php endif ?>
  <?php if ($status === 'published' && ! $started): ?>
    <form method="post" action="/event-close" class="doCloseEvent">
      {{= csrfField() }}
      <input type="hidden" name="eventId" value="{{h $eventId }}" class="eventId">
      <p>締め切ると、受付中には戻せません。</p>
      <button type="submit">申込を締め切る</button>
    </form>
  <?php endif ?>
  <dl>
    <dt>日時</dt>
    <dd><time class="startsAt" datetime="{{h $startsAt }}">{{h japanTime($startsAt) }}</time> 〜 <time class="endsAt" datetime="{{h $endsAt }}">{{h japanClock($endsAt) }}</time></dd>
    <dt>場所</dt>
    <dd class="place">{{h $place }}</dd>
  </dl>
  <div class="description">{{= $descriptionHtml }}</div>
  <?php if ($status !== 'cancelled' && ! $started): ?>
    <form method="post" action="/event-edit" class="doUpdateEvent">
      <h2>内容を直す</h2>
      {{= csrfField() }}
      <input type="hidden" name="eventId" value="{{h $eventId }}" class="eventId">
      <input type="hidden" name="shown" value="{{h $shown }}">
      <?php if ($status !== 'draft'): ?>
        <p>公開したので、日時は変えられません。変えたいときは、中止して新しく作ってください。</p>
      <?php endif ?>
      {{= render('partial/EventFields', ['values' => $values, 'datesFixed' => $status !== 'draft', 'leastCapacity' => max(1, $applicationCount)]) }}
      <button type="submit">直す</button>
    </form>
  <?php endif ?>
  <p><a href="/organizer-events" class="goOrganizerEventList">イベントの一覧へ戻る</a></p>
  <?php if (in_array($status, ['published', 'closed'], true) && ! $started): ?>
    <form method="post" action="/event-cancel" class="doCancelEvent">
      {{= csrfField() }}
      <input type="hidden" name="eventId" value="{{h $eventId }}" class="eventId">
      <p>参加者の一覧から消え、詳細と申込の控えに中止と出ます。中止は元に戻せません。</p>
      <button type="submit">イベントを中止する</button>
    </form>
  <?php endif ?>
  <?php if ($status === 'draft'): ?>
    <form method="post" action="/event-discard" class="doDeleteEvent">
      {{= csrfField() }}
      <input type="hidden" name="eventId" value="{{h $eventId }}" class="eventId">
      <p>捨てた下書きは元に戻せません。</p>
      <button type="submit">下書きを捨てる</button>
    </form>
  <?php endif ?>
</section>
<?php endif ?>
