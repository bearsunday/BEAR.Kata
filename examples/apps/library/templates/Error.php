<?php

/**
 * @var int $code
 * @var list<string> $problems
 */
$sentence = match ($code) {
    400 => '入力を確認してください',
    403 => 'この操作は受け付けられませんでした。画面を開き直してからやり直してください',
    404 => 'ページが見つかりません',
    default => 'うまくいきませんでした。しばらくしてからもう一度お試しください',
};
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}自治会の図書室{{ endBlock() }}
<?php if ($problems !== []): ?>
<ul role="alert" class="problems">
  <?php foreach ($problems as $problem): ?>
  <li>{{h $problem }}</li>
  <?php endforeach ?>
</ul>
<?php endif ?>
{{= render('partial/Message', ['message' => $sentence]) }}
