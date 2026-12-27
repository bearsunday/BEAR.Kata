<?php
/**
 * @var array{slug: string, name: string} $values
 * @var array<string, list<string>> $errors
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('bodyClass') ~}}admin admin-form admin-tag{{ endBlock() }}
{{ setBlock('title') ~}}Create Tag - BEAR.Kata{{ endBlock() }}
{{ setBlock('header') ~}}<h1 class="AdminTag">Create Tag</h1>{{ endBlock() }}
<main>
  {{= render('partial/ErrorList', ['heading' => 'Could not save tag', 'errors' => $errors]) }}

  <form class="TagForm" method="post" action="/admin/tag">
    {{= csrfField() }}
    <label for="slug">Slug</label>
    <input id="slug" name="slug" type="text" value="{{a $values['slug'] }}" required>

    <label for="name">Name</label>
    <input id="name" name="name" type="text" value="{{a $values['name'] }}" required>

    <button type="submit">Create tag</button>
  </form>
</main>
<nav>
  <h2>Navigation</h2>
  <ul>
    <li><a href="/admin/index" class="goAdminIndex">Admin home</a></li>
    <li><a href="/admin/tags" class="goAdminTagList">Back to tag administration</a></li>
  </ul>
</nav>
