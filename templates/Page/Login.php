<?php
/**
 * @var list<\BEAR\Kata\Service\SocialLogin\SocialProvider> $providers
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('bodyClass') ~}}public public-login{{ endBlock() }}
{{ setBlock('title') ~}}Log in - BEAR.Kata{{ endBlock() }}
{{ setBlock('header') ~}}<h1 class="Login">Log in</h1>{{ endBlock() }}
<main>
  <?php if ($providers === []): ?>
    <p>No login service is configured.</p>
  <?php else: ?>
    <p>The first login creates your account.</p>
    <form class="SocialLogin" method="post" action="/login">
      {{= csrfField() }}
      <?php foreach ($providers as $provider): ?>
        <button type="submit" name="provider" value="{{a $provider->value }}" class="doLogin">Continue with {{h $provider->name }}</button>
      <?php endforeach ?>
    </form>
  <?php endif ?>
</main>
