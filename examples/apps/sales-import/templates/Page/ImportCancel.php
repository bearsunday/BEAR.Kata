<?php
/** @var string|null $message */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}取り込みの取り消し - 店の売上の取り込み{{ endBlock() }}
<?php if (isset($message)): ?>
  {{= render('partial/Message', ['message' => '取り込みが終わっていないので、取り消せません。']) }}
<?php endif ?>
