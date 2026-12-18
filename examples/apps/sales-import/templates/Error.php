<?php
/** @var int $code */
$sentence = match ($code) {
    400 => '入力が正しくありません。取り込みの一覧からやり直してください。',
    403 => 'この操作は受け付けられませんでした。画面を開き直してから、もう一度お試しください。',
    404 => 'ページが見つかりません。',
    default => 'うまくいきませんでした。しばらくしてから、もう一度お試しください。',
};
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}店の売上の取り込み{{ endBlock() }}
{{= render('partial/Message', ['message' => $sentence]) }}
