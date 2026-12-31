<?php
/**
 * @var string $applicationToken
 * @var string $eventId
 * @var string $title
 * @var string $startsAt
 * @var string $endsAt
 * @var string $place
 * @var string $availability
 * @var string $attendeeName
 * @var string $email
 * @var string $appliedAt
 * @var string|null $message
 */
?>
{{ setLayout('layout/Default') }}
<?php if (isset($message)): ?>
  {{= render('partial/Message', ['messages' => [$message], 'forOrganizers' => false]) }}
<?php else: ?>
{{ setBlock('title') ~}}申込の控え: {{h $title }} - イベント{{ endBlock() }}
<section class="Application">
  <span class="eventId" hidden>{{h $eventId }}</span>
  <h1>申込の控え</h1>
  <?php if ($availability === 'cancelled'): ?>
    <p>{{h whyNotOpen($availability) }}</p>
  <?php else: ?>
    <p><a href="/application?applicationToken={{h $applicationToken }}" class="applicationToken">このページのリンク</a>を残してください。あとで確かめるときと、取り消すときに使います。メールは届きません。</p>
  <?php endif ?>
  <dl>
    <dt>イベント</dt>
    <dd><a href="/event?eventId={{h $eventId }}" class="goEvent"><span class="title">{{h $title }}</span></a> <data class="availability" value="{{h $availability }}">{{h availabilityWord($availability) }}</data></dd>
    <dt>日時</dt>
    <dd><time class="startsAt" datetime="{{h $startsAt }}">{{h japanTime($startsAt) }}</time> 〜 <time class="endsAt" datetime="{{h $endsAt }}">{{h japanClock($endsAt) }}</time></dd>
    <dt>場所</dt>
    <dd class="place">{{h $place }}</dd>
    <dt>名前</dt>
    <dd class="attendeeName">{{h $attendeeName }}</dd>
    <dt>メールアドレス</dt>
    <dd class="email">{{h $email }}</dd>
    <dt>申し込んだ日時</dt>
    <dd><time class="appliedAt" datetime="{{h $appliedAt }}">{{h japanTime($appliedAt) }}</time></dd>
  </dl>
  <p><a href="/events" class="goEventList">これから開かれるイベントの一覧へ</a></p>
  <form method="post" action="/application-cancel" class="doCancelApplication">
    {{= csrfField() }}
    <input type="hidden" name="applicationToken" value="{{h $applicationToken }}" class="applicationToken">
    <p>取り消すと、席はほかの人に譲られ、名前とメールアドレスは消えます。元には戻せません。</p>
    <button type="submit">申込を取り消す</button>
  </form>
</section>
<?php endif ?>
