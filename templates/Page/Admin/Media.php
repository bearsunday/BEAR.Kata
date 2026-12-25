<?php
/**
 * @var \BEAR\Kata\Entity\Media|null $media
 * @var array{filename: string, mimeType: string, url: string, alt: string|null, width: int, height: int} $values
 * @var array<string, list<string>> $errors
 * @var string|null $saved
 */
if (! isset($values)) {
    throw new \BEAR\Kata\Exception\MediaNotFoundException();
}

$heading = $media === null ? 'Register Media' : 'Media Detail';
?>
{{ setLayout('layout/Default') }}
{{ setBlock('bodyClass') ~}}admin admin-form admin-media{{ endBlock() }}
{{ setBlock('title') ~}}{{h $heading }} - BEAR.Kata{{ endBlock() }}
{{ setBlock('header') ~}}<h1 class="AdminMedia">{{h $heading }}</h1>{{ endBlock() }}
<main>
  <?php if ($saved === 'created'): ?>
    <p class="notice">Media created.</p>
  <?php endif ?>

  {{= render('partial/ErrorList', ['heading' => 'Could not save media', 'errors' => $errors]) }}

  <?php if ($media !== null): ?>
    <section class="Media">
      <input type="hidden" class="id" value="{{a $media->id }}">
      <h2 class="filename">{{h $media->filename }}</h2>
      <img src="{{h $media->url }}" alt="{{a (string) $media->alt }}">
      <dl>
        <dt>URL</dt>
        <dd class="url">{{h $media->url }}</dd>
        <dt>Type</dt>
        <dd class="mimeType">{{h $media->mimeType }}</dd>
        <dt>Alternative text</dt>
        <dd class="alt">{{h (string) $media->alt }}</dd>
        <dt>Size</dt>
        <dd><span class="width">{{h $media->width }}</span> × <span class="height">{{h $media->height }}</span></dd>
      </dl>
    </section>
  <?php else: ?>
    <p>Registers a file that is already served somewhere.</p>
    <form class="MediaForm" method="post" action="/admin/media">
      {{= csrfField() }}
      <label for="filename">File name</label>
      <input id="filename" name="filename" type="text" value="{{a $values['filename'] }}" required>

      <label for="mimeType">MIME type</label>
      <input id="mimeType" name="mimeType" type="text" value="{{a $values['mimeType'] }}" placeholder="image/png" required>

      <label for="url">URL</label>
      <input id="url" name="url" type="text" value="{{a $values['url'] }}" required>

      <label for="alt">Alternative text</label>
      <input id="alt" name="alt" type="text" value="{{a (string) $values['alt'] }}">

      <label for="width">Width</label>
      <input id="width" name="width" type="number" value="{{a $values['width'] }}" min="0">

      <label for="height">Height</label>
      <input id="height" name="height" type="number" value="{{a $values['height'] }}" min="0">

      <button type="submit" class="doCreateMedia">Register media</button>
    </form>
  <?php endif ?>
</main>
<nav>
  <h2>Navigation</h2>
  <ul>
    <li><a href="/admin/index" class="goAdminIndex">Admin home</a></li>
    <li><a href="/admin/media-upload" class="doUploadMediaFile">Upload an image</a></li>
    <?php if ($media !== null): ?>
      <li><a href="/admin/media-delete?id={{a $media->id }}" class="doDeleteMedia">Delete media</a></li>
    <?php endif ?>
  </ul>
</nav>
