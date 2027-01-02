<?php
/**
 * @var list<string> $messages
 * @var bool $forOrganizers
 */
?>
<?php foreach ($messages as $message): ?>
<p role="alert">{{h $message }}</p>
<?php endforeach ?>
<?php if ($forOrganizers): ?>
<p><a href="/organizer-events" class="goOrganizerEventList">イベントの一覧へ戻る</a></p>
<?php else: ?>
<p><a href="/events" class="goEventList">これから開かれるイベントの一覧へ</a></p>
<?php endif ?>
