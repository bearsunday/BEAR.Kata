<?php
/**
 * @var \BEAR\Kata\Entity\Category|null $category
 * @var array{slug: string, name: string, description: string|null, parentId: int|null} $values
 * @var array<string, list<string>> $errors
 * @var list<\BEAR\Kata\Entity\Category> $categories
 * @var string|null $saved
 */
if (! isset($values)) {
    throw new \BEAR\Kata\Exception\CategoryNotFoundException();
}

$heading = $category === null ? 'Create Category' : 'Edit Category';
$formAction = $category === null ? '/admin/category' : '/admin/category?id=' . $category->id;
?>
{{ setLayout('layout/Default') }}
{{ setBlock('bodyClass') ~}}admin admin-form admin-category{{ endBlock() }}
{{ setBlock('title') ~}}{{h $heading }} - BEAR.Kata{{ endBlock() }}
{{ setBlock('header') ~}}<h1 class="AdminCategory">{{h $heading }}</h1>{{ endBlock() }}
<main>
  <?php if ($saved === 'created'): ?>
    <p class="notice">Category created.</p>
  <?php elseif ($saved === 'updated'): ?>
    <p class="notice">Category updated.</p>
  <?php endif ?>

  {{= render('partial/ErrorList', ['heading' => 'Could not save category', 'errors' => $errors]) }}

  <form class="CategoryForm" method="post" action="{{h $formAction }}">
    {{= csrfField() }}
    <?php if ($category !== null): ?>
      <input type="hidden" name="id" value="{{a $category->id }}">
      <p class="slug">Slug: <code>{{h $category->slug }}</code></p>
    <?php else: ?>
      <label for="slug">Slug</label>
      <input id="slug" name="slug" type="text" value="{{a $values['slug'] }}" required>
    <?php endif ?>

    <label for="name">Name</label>
    <input id="name" name="name" type="text" value="{{a $values['name'] }}" required>

    <label for="description">Description</label>
    <textarea id="description" name="description" rows="3">{{h (string) $values['description'] }}</textarea>

    <label for="parentId">Parent category</label>
    <select id="parentId" name="parentId">
      <option value="">None</option>
      <?php foreach ($categories as $parent): ?>
        <?php if ($parent->id !== $category?->id): ?>
          <option value="{{a $parent->id }}" <?php if ($values['parentId'] === $parent->id): ?>selected<?php endif ?>>{{h $parent->name }}</option>
        <?php endif ?>
      <?php endforeach ?>
    </select>

    <button type="submit">{{h $category === null ? 'Create category' : 'Update category' }}</button>
  </form>
</main>
<nav>
  <h2>Navigation</h2>
  <ul>
    <li><a href="/admin/index" class="goAdminIndex">Admin home</a></li>
    <li><a href="/admin/categories" class="goAdminCategoryList">Back to category administration</a></li>
    <?php if ($category !== null): ?>
      <li><a href="/category?id={{a $category->id }}" class="goCategory">View public category</a></li>
      <li><a href="/admin/category-delete?id={{a $category->id }}" class="doDeleteCategory">Delete category</a></li>
    <?php endif ?>
  </ul>
</nav>
