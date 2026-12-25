<?php
/**
 * @var \BEAR\Kata\Service\Auth\AdminUserInterface $admin
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('bodyClass') ~}}admin admin-index{{ endBlock() }}
{{ setBlock('title') ~}}Admin - BEAR.Kata{{ endBlock() }}
{{ setBlock('header') ~}}<h1 class="AdminIndex">Admin</h1>{{ endBlock() }}
<main>
  <section class="AdminIndex">
    <h2>Manage</h2>
    <ul>
      <li><a href="/admin/articles" class="goAdminArticleList">Articles</a></li>
      <li><a href="/admin/article" class="doCreateArticle">New article</a></li>
      <li><a href="/admin/categories" class="goAdminCategoryList">Categories</a></li>
      <li><a href="/admin/tags" class="goAdminTagList">Tags</a></li>
      <li><a href="/admin/authors" class="goAdminAuthorList">Authors</a></li>
      <li><a href="/admin/media-upload" class="doUploadMediaFile">Media</a></li>
    </ul>
  </section>
</main>
