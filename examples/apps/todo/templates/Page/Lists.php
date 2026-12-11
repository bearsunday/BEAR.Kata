<?php
/**
 * @var list<array{listId: int, listName: string, openCount: int}> $lists
 * @var string|null $message
 * @var string|null $listName
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}My Lists - Todo{{ endBlock() }}
<?php if (isset($message)): ?>
  {{= render('partial/Message') }}
<?php elseif (isset($lists)): ?>
<section class="ListIndex">
  <h1>My Lists</h1>
  <ul>
    <?php foreach ($lists as $list): ?>
      <li>
        <span class="listId" hidden>{{h $list['listId'] }}</span>
        <a href="/todos?listId={{h $list['listId'] }}" class="goTodoList" title="Open a list"><span class="listName">{{h $list['listName'] }}</span></a>
        <span class="openCount">{{h $list['openCount'] }}</span>
      </li>
    <?php endforeach ?>
  </ul>
  <form method="post" action="/lists" class="doCreateList">
    <label>List Name <input type="text" name="listName" class="listName" required maxlength="50"></label>
    <button type="submit" title="Create a list">Create a list</button>
  </form>
</section>
<?php endif ?>
