<?php
/**
 * @var int $listId
 * @var string $listName
 * @var int $page
 * @var int $lastPage
 * @var int|null $doneFilter
 * @var list<array{todoId: string, title: string, dueDate: string|null, priority: string, done: bool}> $todos
 * @var string|null $message
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}Todo List - Todo{{ endBlock() }}
{{ setBlock('nav') ~}}<a href="/lists" class="goListIndex" title="See my lists">See my lists</a>{{ endBlock() }}
<?php if (isset($message)): ?>
  {{= render('partial/Message') }}
<?php elseif (isset($todos)): ?>
<?php $filtered = '/todos?' . http_build_query(['listId' => $listId, 'done' => $doneFilter]); ?>
<section class="TodoList">
  <span class="listId" hidden>{{h $listId }}</span>
  <h1 class="listName">{{h $listName }}</h1>

  <nav>
    <a href="/todos?listId={{h $listId }}" class="goTodoList" title="Open a list">All</a>
    <a href="/todos?listId={{h $listId }}&amp;done=0" class="goTodoList" title="Open a list">Open</a>
    <a href="/todos?listId={{h $listId }}&amp;done=1" class="goTodoList" title="Open a list">Done</a>
  </nav>

  <form method="post" action="/todos" class="doCreateTodo">
    <input type="hidden" name="listId" value="{{h $listId }}" class="listId">
    <label>Todo Title <input type="text" name="title" class="title" required maxlength="50"></label>
    <label>Note <textarea name="note" class="note" maxlength="50"></textarea></label>
    <label>Due Date <input type="date" name="dueDate" class="dueDate"></label>
    <label>Priority
      <select name="priority" class="priority">
        <option value="low">low</option>
        <option value="normal" selected>normal</option>
        <option value="high">high</option>
      </select>
    </label>
    <button type="submit" title="Add a todo">Add a todo</button>
  </form>

  <ul>
    <?php foreach ($todos as $todo): ?>
      <li>
        <span class="todoId" hidden>{{h $todo['todoId'] }}</span>
        <span class="done">{{h $todo['done'] ? 'done' : 'open' }}</span>
        <a href="/todo?todoId={{h $todo['todoId'] }}" class="goTodo" title="Open a todo"><span class="title">{{h $todo['title'] }}</span></a>
        <?php if ($todo['dueDate'] !== null): ?>
          <time class="dueDate" datetime="{{h $todo['dueDate'] }}">{{h $todo['dueDate'] }}</time>
        <?php endif ?>
        <span class="priority">{{h $todo['priority'] }}</span>
        <?php if ($todo['done']): ?>
          <form method="post" action="/todo-reopen" class="doReopenTodo">
            <input type="hidden" name="todoId" value="{{h $todo['todoId'] }}" class="todoId">
            <button type="submit" title="Reopen">Reopen</button>
          </form>
        <?php else: ?>
          <form method="post" action="/todo-complete" class="doCompleteTodo">
            <input type="hidden" name="todoId" value="{{h $todo['todoId'] }}" class="todoId">
            <button type="submit" title="Complete">Complete</button>
          </form>
        <?php endif ?>
      </li>
    <?php endforeach ?>
  </ul>

  <nav>
    <span class="page">{{h $page }}</span> / <span class="lastPage">{{h $lastPage }}</span>
    <?php if ($page > 1): ?>
      <a href="{{h $filtered . '&page=' . ($page - 1) }}" class="goTodoList" title="Open a list">Prev</a>
    <?php endif ?>
    <?php if ($page < $lastPage): ?>
      <a href="{{h $filtered . '&page=' . ($page + 1) }}" class="goTodoList" title="Open a list">Next</a>
    <?php endif ?>
  </nav>

  <form method="post" action="/todo-clear" class="doClearCompleted">
    <input type="hidden" name="listId" value="{{h $listId }}" class="listId">
    <button type="submit" title="Clear completed todos">Clear completed todos</button>
  </form>
  <form method="post" action="/list-rename" class="doRenameList">
    <input type="hidden" name="listId" value="{{h $listId }}" class="listId">
    <label>List Name <input type="text" name="listName" value="{{h $listName }}" class="listName" required maxlength="50"></label>
    <button type="submit" title="Rename the list">Rename the list</button>
  </form>
  <form method="post" action="/list-delete" class="doDeleteList">
    <input type="hidden" name="listId" value="{{h $listId }}" class="listId">
    <button type="submit" title="Delete the list">Delete the list</button>
  </form>
</section>
<?php endif ?>
