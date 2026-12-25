<?php
/**
 * @var list<\BEAR\Kata\Entity\Category> $categories
 * @var bool $deleted
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('bodyClass') ~}}admin admin-list admin-categories{{ endBlock() }}
{{ setBlock('title') ~}}Category Administration - BEAR.Kata{{ endBlock() }}
{{ setBlock('header') ~}}<h1 class="AdminCategoryList">Category Administration</h1>{{ endBlock() }}
<main>
  <?php if ($deleted): ?>
    <p class="notice">Category deleted.</p>
  <?php endif ?>

  <nav class="AdminActions">
    <a class="doCreateCategory" href="/admin/category">New category</a>
  </nav>

  <section class="CategoryList">
    <?php if ($categories === []): ?>
      <p>No categories defined yet.</p>
    <?php endif ?>
    <?php foreach ($categories as $category): ?>
      <article class="Category">
        <input type="hidden" class="id" value="{{a $category->id }}">
        <h2 class="name"><a class="goCategory" href="/category?id={{a $category->id }}">{{h $category->name }}</a></h2>
        <span class="slug">{{h $category->slug }}</span>
        <nav class="AdminActions">
          <a class="doUpdateCategory" href="/admin/category?id={{a $category->id }}">Edit</a>
          <a class="doDeleteCategory" href="/admin/category-delete?id={{a $category->id }}">Delete</a>
        </nav>
      </article>
    <?php endforeach ?>
  </section>
</main>
<nav>
  <h2>Navigation</h2>
  <ul>
    <li><a href="/admin/index" class="goAdminIndex">Admin home</a></li>
    <li><a href="/categories" class="goCategoryList">Public category list</a></li>
  </ul>
</nav>
