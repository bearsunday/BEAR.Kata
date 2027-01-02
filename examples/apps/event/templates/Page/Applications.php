<?php /** @var string $message */ ?>
{{ setLayout('layout/Default') }}
{{= render('partial/Message', ['messages' => [$message], 'forOrganizers' => false]) }}
