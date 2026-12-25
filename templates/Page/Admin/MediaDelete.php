<?php
/**
 * @var \BEAR\Kata\Entity\Media $media
 */
if (! isset($media)) {
    throw new \BEAR\Kata\Exception\MediaNotFoundException();
}
?>
{{ setLayout('layout/Default') }}
{{ setBlock('bodyClass') ~}}admin admin-confirm admin-mediadelete{{ endBlock() }}
{{ setBlock('title') ~}}Delete Media - BEAR.Kata{{ endBlock() }}
{{ setBlock('header') ~}}<h1 class="AdminMediaDelete">Delete Media</h1>{{ endBlock() }}
<main>
  <section class="Media">
    <input type="hidden" class="id" value="{{a $media->id }}">
    <h2 class="filename">{{h $media->filename }}</h2>
    <span class="url">{{h $media->url }}</span>
  </section>

  <form class="DeleteForm" method="post" action="/admin/media-delete">
    <input type="hidden" name="id" value="{{a $media->id }}">
    {{= csrfField() }}
    <p>This action deletes the media record. The file itself is not removed.</p>
    <button type="submit" class="doDeleteMedia">Delete media</button>
  </form>
</main>
<nav>
  <h2>Navigation</h2>
  <ul>
    <li><a href="/admin/index" class="goAdminIndex">Admin home</a></li>
    <li><a href="/admin/media?id={{a $media->id }}" class="goMedia">Back to media</a></li>
  </ul>
</nav>
