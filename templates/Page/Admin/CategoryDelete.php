<?php
/**
 * @var \BEAR\Kata\Entity\Category $category
 * @var array<string, list<string>> $errors
 */
if (! isset($category)) {
    throw new \BEAR\Kata\Exception\CategoryNotFoundException();
}
?>
{{ setLayout('layout/Default') }}
{{ setBlock('bodyClass') ~}}admin admin-confirm admin-categorydelete{{ endBlock() }}
{{ setBlock('title') ~}}Delete Category - BEAR.Kata{{ endBlock() }}
{{ setBlock('header') ~}}<h1 class="AdminCategoryDelete">Delete Category</h1>{{ endBlock() }}
<main>
  {{= render('partial/ErrorList', ['heading' => 'Could not delete category', 'errors' => $errors]) }}

  <section class="Category">
    <input type="hidden" class="id" value="{{a $category->id }}">
    <h2 class="name">{{h $category->name }}</h2>
    <span class="slug">{{h $category->slug }}</span>
  </section>

  <form class="DeleteForm" method="post" action="/admin/category-delete">
    <input type="hidden" name="id" value="{{a $category->id }}">
    {{= csrfField() }}
    <p>This action deletes the category. Its subcategories stay, without a parent. A category that still has articles cannot be deleted.</p>
    <button type="submit" class="doDeleteCategory">Delete category</button>
  </form>
</main>
<nav>
  <h2>Navigation</h2>
  <ul>
    <li><a href="/admin/index" class="goAdminIndex">Admin home</a></li>
    <li><a href="/admin/category?id={{a $category->id }}" class="doUpdateCategory">Back to edit</a></li>
    <li><a href="/admin/categories" class="goAdminCategoryList">Back to category administration</a></li>
  </ul>
</nav>
