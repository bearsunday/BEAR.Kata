<?php
/**
 * @var list<\BEAR\Kata\Entity\Tag> $tags
 * @var string|null $saved
 * @var bool $deleted
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('bodyClass') ~}}admin admin-list admin-tags{{ endBlock() }}
{{ setBlock('title') ~}}Tag Administration - BEAR.Kata{{ endBlock() }}
{{ setBlock('header') ~}}<h1 class="AdminTagList">Tag Administration</h1>{{ endBlock() }}
<main>
  <?php if ($saved === 'created'): ?>
    <p class="notice">Tag created.</p>
  <?php endif ?>
  <?php if ($deleted): ?>
    <p class="notice">Tag deleted.</p>
  <?php endif ?>

  <nav class="AdminActions">
    <a class="doCreateTag" href="/admin/tag">New tag</a>
  </nav>

  <section class="TagList">
    <?php if ($tags === []): ?>
      <p>No tags defined yet.</p>
    <?php endif ?>
    <?php foreach ($tags as $tag): ?>
      <article class="Tag">
        <input type="hidden" class="id" value="{{a $tag->id }}">
        <h2 class="name"><a class="goTag" href="/tag?id={{a $tag->id }}">{{h $tag->name }}</a></h2>
        <span class="slug">{{h $tag->slug }}</span>
        <nav class="AdminActions">
          <a class="doDeleteTag" href="/admin/tag-delete?id={{a $tag->id }}">Delete</a>
        </nav>
      </article>
    <?php endforeach ?>
  </section>
</main>
<nav>
  <h2>Navigation</h2>
  <ul>
    <li><a href="/admin/index" class="goAdminIndex">Admin home</a></li>
    <li><a href="/tags" class="goTagList">Public tag list</a></li>
  </ul>
</nav>
