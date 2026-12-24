<?php
/**
 * @var string $message
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('bodyClass') ~}}public public-login{{ endBlock() }}
{{ setBlock('title') ~}}Login not completed - BEAR.Kata{{ endBlock() }}
{{ setBlock('header') ~}}<h1 class="LoginCallback">Login not completed</h1>{{ endBlock() }}
<main>
  <p class="message">{{h $message }}</p>
  <p><a class="goLogin" href="/login">Try again</a></p>
</main>
