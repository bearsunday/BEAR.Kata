<?php
/**
 * @var string $todoId
 * @var int $listId
 * @var string $title
 * @var string|null $note
 * @var string|null $dueDate
 * @var string $priority
 * @var bool $done
 * @var string|null $completedAt
 * @var string|null $message
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}Todo - Todo{{ endBlock() }}
<?php if (isset($message)): ?>
  {{= render('partial/Message') }}
<?php elseif (isset($todoId, $title)): ?>
{{ setBlock('nav') ~}}<a href="/todos?listId={{h $listId }}" class="goTodoList" title="Open a list">Open a list</a>{{ endBlock() }}
<article class="Todo">
  <span class="listId" hidden>{{h $listId }}</span>
  <span class="todoId" hidden>{{h $todoId }}</span>
  <h1 class="title">{{h $title }}</h1>
  <dl>
    <?php if ($note !== null): ?>
      <div><dt>Note</dt><dd class="note">{{h $note }}</dd></div>
    <?php endif ?>
    <?php if ($dueDate !== null): ?>
      <div><dt>Due Date</dt><dd><time class="dueDate" datetime="{{h $dueDate }}">{{h $dueDate }}</time></dd></div>
    <?php endif ?>
    <div><dt>Priority</dt><dd class="priority">{{h $priority }}</dd></div>
    <div><dt>Done Flag</dt><dd class="done">{{h $done ? 'done' : 'open' }}</dd></div>
    <?php if ($completedAt !== null): ?>
      <?php $completedAtInJapan = (new DateTimeImmutable($completedAt))->setTimezone(new DateTimeZone('Asia/Tokyo')) ?>
      <div><dt>Completed At</dt><dd><time class="completedAt" datetime="{{h $completedAt }}">{{h $completedAtInJapan->format('Y-m-d H:i') }}</time></dd></div>
    <?php endif ?>
  </dl>

  <?php if ($done): ?>
    <form method="post" action="/todo-reopen" class="doReopenTodo">
      <input type="hidden" name="todoId" value="{{h $todoId }}" class="todoId">
      <button type="submit" title="Reopen">Reopen</button>
    </form>
  <?php else: ?>
    <form method="post" action="/todo-complete" class="doCompleteTodo">
      <input type="hidden" name="todoId" value="{{h $todoId }}" class="todoId">
      <button type="submit" title="Complete">Complete</button>
    </form>
  <?php endif ?>

  <form method="post" action="/todo" class="doUpdateTodo">
    <input type="hidden" name="todoId" value="{{h $todoId }}" class="todoId">
    <label>Todo Title <input type="text" name="title" value="{{h $title }}" class="title" required maxlength="50"></label>
    <label>Note <textarea name="note" class="note" maxlength="50">{{h (string) $note }}</textarea></label>
    <label>Due Date <input type="date" name="dueDate" value="{{h (string) $dueDate }}" class="dueDate"></label>
    <label>Priority
      <select name="priority" class="priority">
        <?php foreach (['low', 'normal', 'high'] as $option): ?>
          <option value="{{h $option }}"<?= $option === $priority ? ' selected' : '' ?>>{{h $option }}</option>
        <?php endforeach ?>
      </select>
    </label>
    <button type="submit" title="Edit the todo">Edit the todo</button>
  </form>

  <form method="post" action="/todo-delete" class="doDeleteTodo">
    <input type="hidden" name="todoId" value="{{h $todoId }}" class="todoId">
    <button type="submit" title="Delete the todo">Delete the todo</button>
  </form>
</article>
<?php endif ?>
