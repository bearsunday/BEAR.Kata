<?php
/**
 * @var string $state
 * @var list<\MyVendor\Event\Service\Auth\Organizer> $organizers
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}試用のログイン - イベント{{ endBlock() }}
<section>
  <h1>試用のログイン</h1>
  <p>アプリを試すための画面です。誰としてログインするかを選んでください。</p>
  <ul>
    <?php foreach ($organizers as $organizer): ?>
      <li><a href="/login-callback?{{h http_build_query(['code' => $organizer->email, 'state' => $state]) }}">{{h $organizer->name }}</a></li>
    <?php endforeach ?>
  </ul>
</section>
