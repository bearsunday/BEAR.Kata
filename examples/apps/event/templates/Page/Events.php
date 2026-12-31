<?php
/** @var list<array{eventId: string, title: string, startsAt: string, place: string, availability: string}> $events */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}これから開かれるイベント{{ endBlock() }}
<section class="EventList">
  <h1>これから開かれるイベント</h1>
  <?php if ($events === []): ?>
    <p class="empty">これから開かれるイベントはありません。</p>
  <?php else: ?>
    <ul>
      <?php foreach ($events as $event): ?>
        <li>
          <span class="eventId" hidden>{{h $event['eventId'] }}</span>
          <a href="/event?eventId={{h $event['eventId'] }}" class="goEvent"><span class="title">{{h $event['title'] }}</span></a>
          <time class="startsAt" datetime="{{h $event['startsAt'] }}">{{h japanTime($event['startsAt']) }}</time>
          <span class="place">{{h $event['place'] }}</span>
          <data class="availability" value="{{h $event['availability'] }}">{{h availabilityWord($event['availability']) }}</data>
        </li>
      <?php endforeach ?>
    </ul>
  <?php endif ?>
</section>
