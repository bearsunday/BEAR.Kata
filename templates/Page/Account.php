<?php
/**
 * @var \BEAR\Kata\Entity\Member $member
 * @var list<\BEAR\Kata\Service\SocialLogin\SocialProvider> $linked
 * @var list<\BEAR\Kata\Service\SocialLogin\SocialProvider> $linkable
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('bodyClass') ~}}public public-account{{ endBlock() }}
{{ setBlock('title') ~}}Your account - BEAR.Kata{{ endBlock() }}
{{ setBlock('header') ~}}<h1 class="Account">Your account</h1>{{ endBlock() }}
<main>
  <section class="Member">
    <h2 class="name">{{h $member->name }}</h2>
    <p>You can log in with:</p>
    <ul class="linked">
      <?php foreach ($linked as $provider): ?>
        <li class="provider">{{h $provider->name }}</li>
      <?php endforeach ?>
    </ul>
  </section>
  <?php if ($linkable !== []): ?>
    <form class="SocialLogin" method="post" action="/account">
      {{= csrfField() }}
      <?php foreach ($linkable as $provider): ?>
        <button type="submit" name="provider" value="{{a $provider->value }}" class="doLinkProvider">Add {{h $provider->name }}</button>
      <?php endforeach ?>
    </form>
  <?php endif ?>
  <form class="SocialLogin" method="post" action="/logout">
    {{= csrfField() }}
    <button type="submit" class="doLogout">Log out</button>
  </form>
</main>
