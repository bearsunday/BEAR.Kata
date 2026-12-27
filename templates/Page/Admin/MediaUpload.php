<?php
/**
 * @var string $alt
 * @var array<string, list<string>> $errors
 * @var bool $deleted
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('bodyClass') ~}}admin admin-form admin-mediaupload{{ endBlock() }}
{{ setBlock('title') ~}}Upload Media - BEAR.Kata{{ endBlock() }}
{{ setBlock('header') ~}}<h1 class="AdminMediaUpload">Upload Media</h1>{{ endBlock() }}
<main>
  <?php if ($deleted): ?>
    <p class="notice">Media deleted.</p>
  <?php endif ?>

  {{= render('partial/ErrorList', ['heading' => 'Could not upload media', 'errors' => $errors]) }}

  <form class="MediaForm" method="post" action="/admin/media-upload" enctype="multipart/form-data">
    {{= csrfField() }}
    <label for="file">Image (JPEG, PNG or WebP, up to 5 MiB)</label>
    <input id="file" name="file" type="file" accept="image/jpeg,image/png,image/webp" required>

    <label for="alt">Alternative text</label>
    <input id="alt" name="alt" type="text" value="{{a $alt }}">

    <button type="submit" class="doUploadMediaFile">Upload image</button>
  </form>

  <form class="goMedia" method="get" action="/admin/media">
    <label for="id">Open media by ID</label>
    <input id="id" name="id" type="number" min="1" required>
    <button type="submit">Open</button>
  </form>
</main>
<nav>
  <h2>Navigation</h2>
  <ul>
    <li><a href="/admin/index" class="goAdminIndex">Admin home</a></li>
    <li><a href="/admin/media" class="doCreateMedia">Register a file hosted elsewhere</a></li>
  </ul>
</nav>
