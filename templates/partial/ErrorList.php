<?php
/**
 * @var string $heading
 * @var array<string, list<string>> $errors
 */
?>
<?php if ($errors !== []): ?>
  <section class="ErrorList">
    <h2>{{h $heading }}</h2>
    <ul>
      <?php foreach ($errors as $field => $messages): ?>
        <?php foreach ($messages as $message): ?>
          <li><?php if ($field !== '_global'): ?><strong>{{h $field }}</strong>: <?php endif ?>{{h $message }}</li>
        <?php endforeach ?>
      <?php endforeach ?>
    </ul>
  </section>
<?php endif ?>
