<?php
/**
 * @var \BEAR\Kata\Entity\Tag $tag
 */
if (! isset($tag)) {
    throw new \BEAR\Kata\Exception\TagNotFoundException();
}
?>
{{ setLayout('layout/Default') }}
{{ setBlock('bodyClass') ~}}admin admin-confirm admin-tagdelete{{ endBlock() }}
{{ setBlock('title') ~}}Delete Tag - BEAR.Kata{{ endBlock() }}
{{ setBlock('header') ~}}<h1 class="AdminTagDelete">Delete Tag</h1>{{ endBlock() }}
<main>
  <section class="Tag">
    <input type="hidden" class="id" value="{{a $tag->id }}">
    <h2 class="name">{{h $tag->name }}</h2>
    <span class="slug">{{h $tag->slug }}</span>
  </section>

  <form class="DeleteForm" method="post" action="/admin/tag-delete">
    <input type="hidden" name="id" value="{{a $tag->id }}">
    {{= csrfField() }}
    <p>This action deletes the tag and removes it from its articles.</p>
    <button type="submit" class="doDeleteTag">Delete tag</button>
  </form>
</main>
<nav>
  <h2>Navigation</h2>
  <ul>
    <li><a href="/admin/index" class="goAdminIndex">Admin home</a></li>
    <li><a href="/admin/tags" class="goAdminTagList">Back to tag administration</a></li>
  </ul>
</nav>
