<?php
/**
 * @var int $page
 * @var int $lastPage
 * @var list<array{eventId: string, title: string, startsAt: string, status: string, applicationCount: int}> $events
 * @var string|null $message
 */
?>
{{ setLayout('layout/Organizer') }}
<?php if (isset($message)): ?>
  {{= render('partial/Message', ['messages' => [$message], 'forOrganizers' => true]) }}
<?php else: ?>
{{ setBlock('title') ~}}すべてのイベント - イベントの管理{{ endBlock() }}
<section class="OrganizerEventList">
  <h1>すべてのイベント</h1>
  <?php if ($events === []): ?>
    <p class="empty">イベントはまだありません。下から下書きしてください。</p>
  <?php else: ?>
    <table>
      <thead><tr><th>題名</th><th>状態</th><th>申込</th><th>始まる日時</th></tr></thead>
      <tbody>
        <?php foreach ($events as $event): ?>
          <tr>
            <td><span class="eventId" hidden>{{h $event['eventId'] }}</span><a href="/organizer-event?eventId={{h $event['eventId'] }}" class="goOrganizerEvent"><span class="title">{{h $event['title'] }}</span></a></td>
            <td><data class="status" value="{{h $event['status'] }}">{{h statusWord($event['status']) }}</data><?php if ($this->hasStarted($event['startsAt'])): ?> <span class="started">始まった</span><?php endif ?></td>
            <td><span class="applicationCount">{{h $event['applicationCount'] }}</span> 件</td>
            <td><time class="startsAt" datetime="{{h $event['startsAt'] }}">{{h japanTime($event['startsAt']) }}</time></td>
          </tr>
        <?php endforeach ?>
      </tbody>
    </table>
    <nav>
      <?php if ($page > 1): ?>
        <a href="/organizer-events?page={{h $page - 1 }}" class="goOrganizerEventList">前のページ</a>
      <?php endif ?>
      <span class="page">{{h $page }}</span> / <span class="lastPage">{{h $lastPage }}</span> ページ
      <?php if ($page < $lastPage): ?>
        <a href="/organizer-events?page={{h $page + 1 }}" class="goOrganizerEventList">次のページ</a>
      <?php endif ?>
    </nav>
  <?php endif ?>
  <form method="post" action="/organizer-events" class="doCreateEvent">
    <h2>イベントを下書きする</h2>
    {{= csrfField() }}
    <p>下書きは、公開するまで参加者には見えません。</p>
    {{= render('partial/EventFields', ['values' => [], 'datesFixed' => false, 'leastCapacity' => 1]) }}
    <button type="submit">下書きする</button>
  </form>
</section>
<?php endif ?>
