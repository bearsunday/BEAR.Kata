<?php /** @var string $message */ ?>
{{ setLayout('layout/Organizer') }}
{{= render('partial/Message', ['messages' => [$message], 'forOrganizers' => true]) }}
