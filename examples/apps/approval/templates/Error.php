<?php
/**
 * @var int $code
 * @var list<string> $problems
 */
$sentence = match ($code) {
    400 => '入力を確認してください',
    401 => 'サインインしてください',
    403 => 'この操作はできません',
    404 => 'ページが見つかりません',
    default => 'うまくいきませんでした。しばらくしてからもう一度お試しください',
};
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}承認ワークフロー{{ endBlock() }}
<?php if ($code === 400 && $problems !== []): ?>
<ul role="alert" class="problems">
  <?php foreach ($problems as $problem): ?>
  <li>{{h $problem }}</li>
  <?php endforeach ?>
</ul>
<p><a href="/requests" class="goMyRequestList" title="List my requests">自分の稟議へ</a></p>
<?php else: ?>
{{= render('partial/Message', ['message' => $sentence]) }}
<?php endif ?>
