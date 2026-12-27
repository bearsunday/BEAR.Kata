<?php
/**
 * @var \BEAR\Kata\Entity\Author|null $author
 * @var array{name: string, email: string, bio: string} $values
 * @var array<string, list<string>> $errors
 * @var string|null $saved
 */
if (! isset($values)) {
    throw new \BEAR\Kata\Exception\AuthorNotFoundException();
}

$heading = $author === null ? 'Create Author' : 'Edit Your Profile';
$formAction = $author === null ? '/admin/author' : '/admin/author?id=' . $author->id;
?>
{{ setLayout('layout/Default') }}
{{ setBlock('bodyClass') ~}}admin admin-form admin-author{{ endBlock() }}
{{ setBlock('title') ~}}{{h $heading }} - BEAR.Kata{{ endBlock() }}
{{ setBlock('header') ~}}<h1 class="AdminAuthor">{{h $heading }}</h1>{{ endBlock() }}
<main>
  <?php if ($saved === 'updated'): ?>
    <p class="notice">Profile updated.</p>
  <?php endif ?>

  {{= render('partial/ErrorList', ['heading' => 'Could not save author', 'errors' => $errors]) }}

  <form class="AuthorForm" method="post" action="{{h $formAction }}">
    {{= csrfField() }}
    <?php if ($author !== null): ?>
      <input type="hidden" name="id" value="{{a $author->id }}">
    <?php else: ?>
      <p>Whoever signs in with this email address becomes this author.</p>
    <?php endif ?>

    <label for="name">Name</label>
    <input id="name" name="name" type="text" value="{{a $values['name'] }}" required>

    <?php if ($author !== null): ?>
      <p class="email">Email: {{h $author->email }}</p>
    <?php else: ?>
      <label for="email">Email</label>
      <input id="email" name="email" type="email" value="{{a $values['email'] }}" required>
    <?php endif ?>

    <label for="bio">Bio</label>
    <textarea id="bio" name="bio" rows="6">{{h $values['bio'] }}</textarea>

    <button type="submit">{{h $author === null ? 'Create author' : 'Update profile' }}</button>
  </form>
</main>
<nav>
  <h2>Navigation</h2>
  <ul>
    <li><a href="/admin/index" class="goAdminIndex">Admin home</a></li>
    <li><a href="/admin/authors" class="goAdminAuthorList">Back to author administration</a></li>
    <?php if ($author !== null): ?>
      <li><a href="/author?id={{a $author->id }}" class="goAuthor">View public profile</a></li>
    <?php endif ?>
  </ul>
</nav>
