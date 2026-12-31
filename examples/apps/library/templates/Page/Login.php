<?php

/** @var string|null $refusal */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}ログイン - 自治会の図書室{{ endBlock() }}
<section>
  <h1>ログイン</h1>
  <?php if (isset($refusal)): ?>
    <p role="alert">{{h $refusal }}</p>
  <?php endif ?>
  <form method="post" action="/login">
    {{= csrfField() }}
    <label for="memberId">利用者番号</label>
    <input type="text" inputmode="numeric" pattern="[0-9]+" id="memberId" name="memberId" required autofocus autocomplete="username">
    <label for="password">パスワード</label>
    <input type="password" id="password" name="password" required autocomplete="current-password">
    <button type="submit">ログイン</button>
  </form>
</section>
