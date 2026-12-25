<?php
/**
 * @var list<\BEAR\Kata\Entity\Author> $authors
 * @var int $ownAuthorId
 * @var string|null $saved
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('bodyClass') ~}}admin admin-list admin-authors{{ endBlock() }}
{{ setBlock('title') ~}}Author Administration - BEAR.Kata{{ endBlock() }}
{{ setBlock('header') ~}}<h1 class="AdminAuthorList">Author Administration</h1>{{ endBlock() }}
<main>
  <?php if ($saved === 'created'): ?>
    <p class="notice">Author created.</p>
  <?php endif ?>

  <nav class="AdminActions">
    <a class="doCreateAuthor" href="/admin/author">New author</a>
  </nav>

  <section class="AuthorList">
    <?php if ($authors === []): ?>
      <p>No authors defined yet.</p>
    <?php endif ?>
    <?php foreach ($authors as $author): ?>
      <article class="Author">
        <input type="hidden" class="id" value="{{a $author->id }}">
        <h2 class="name"><a class="goAuthor" href="/author?id={{a $author->id }}">{{h $author->name }}</a></h2>
        <span class="email">{{h $author->email }}</span>
        <?php if ($author->id === $ownAuthorId): ?>
          <nav class="AdminActions">
            <a class="doUpdateAuthor" href="/admin/author?id={{a $author->id }}">Edit your profile</a>
          </nav>
        <?php endif ?>
      </article>
    <?php endforeach ?>
  </section>
</main>
<nav>
  <h2>Navigation</h2>
  <ul>
    <li><a href="/admin/index" class="goAdminIndex">Admin home</a></li>
    <li><a href="/authors" class="goAuthorList">Public author list</a></li>
  </ul>
</nav>
