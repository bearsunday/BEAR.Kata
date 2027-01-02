<?php /** @var string $message */ ?>
{{ setLayout('layout/Default') }}
<p role="alert">{{h $message }}</p>
<p><a href="/login">ログインの画面へ</a></p>
<p><a href="/events" class="goEventList">これから開かれるイベントの一覧へ</a></p>
