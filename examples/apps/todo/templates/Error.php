<?php
/** @var int $code */
$sentence = match ($code) {
    400 => 'That could not be done. Check what you entered: list names and titles are required, and names, titles and notes can be up to 50 characters.',
    404 => 'That page does not exist.',
    default => 'Something went wrong. Please try again later.',
};
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}Todo{{ endBlock() }}
{{= render('partial/Message', ['message' => $sentence]) }}
