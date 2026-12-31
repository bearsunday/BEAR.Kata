<?php

/** @var string|null $message */
if (! isset($message)) {
    return;
}
?>
<p role="alert">{{h $message }}</p>
<nav aria-label="戻る">
  <a href="/books" class="goBookList" title="Search the books">本を探す</a>
  <?php if ($this->isStaff()): ?>
    <a href="/counter" class="goCounter" title="Open the counter">カウンターへ</a>
  <?php endif ?>
</nav>
