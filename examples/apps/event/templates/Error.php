<?php
/**
 * @var int $code
 * @var list<string> $problems
 * @var bool $forOrganizers
 */
$sentence = match ($code) {
    400 => '入力を確認してください',
    403 => 'この操作は受け付けられませんでした。画面を開き直してから、もう一度お試しください',
    404 => 'ページが見つかりません',
    default => 'うまくいきませんでした。しばらくしてから、もう一度お試しください',
};
?>
{{ setLayout($forOrganizers ? 'layout/Organizer' : 'layout/Default') }}
{{= render('partial/Message', ['messages' => $problems === [] ? [$sentence] : $problems, 'forOrganizers' => $forOrganizers]) }}
