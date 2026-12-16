<?php
/**
 * @var int $code
 * @var list<string> $problems
 */
$sentence = match ($code) {
    400 => '入力を確認してください。',
    401 => 'サインインしてください。',
    403 => 'この操作はできません。',
    404 => 'ページが見つかりません。',
    default => 'うまくいきませんでした。しばらくしてからもう一度お試しください。',
};
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}Approval{{ endBlock() }}
<?php if ($code === 401): ?>
<p role="alert">{{h $sentence }}</p>
<p><a href="/login" class="goSignIn" title="Sign in">サインインする</a></p>
<?php elseif ($code === 400 && $problems !== []): ?>
<ul role="alert" class="problems">
  <?php foreach ($problems as $problem): ?>
  <li>{{h $problem }}</li>
  <?php endforeach ?>
</ul>
<?php else: ?>
{{= render('partial/Message', ['message' => $sentence]) }}
<?php endif ?>
