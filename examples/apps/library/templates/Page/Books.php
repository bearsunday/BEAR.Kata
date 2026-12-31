<?php

/**
 * @var string $keyword
 * @var int $page
 * @var int $lastPage
 * @var list<array{bookId: int, title: string, author: string, availability: string}> $books
 * @var string|null $message
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}本を探す - 自治会の図書室{{ endBlock() }}
<?php
if (isset($message)): ?>
  {{= render('partial/Message') }}
<?php return; endif;
?>
<section class="BookList">
  <h1>本を探す</h1>
  <form method="get" action="/books" class="goBookList" role="search">
    <label for="keyword">題名か著者の名前</label>
    <input type="search" id="keyword" name="keyword" value="{{h $keyword }}" class="keyword" maxlength="100">
    <button type="submit" title="Search the books">探す</button>
  </form>
  <?php if ($books === []): ?>
    <p class="empty">「{{h $keyword }}」に合う本は、図書室にありません</p>
  <?php else: ?>
    <ul>
      <?php foreach ($books as $book): ?>
        <li>
          <a href="/book?bookId={{h $book['bookId'] }}" class="goBook" title="Open a book"><span class="title">{{h $book['title'] }}</span></a>
          <span class="author">{{h $book['author'] }}</span>
          <small>番号 <span class="bookId">{{h $book['bookId'] }}</span></small>
          <span class="availability" data-state="{{h $book['availability'] }}">{{h availabilityWord($book['availability']) }}</span>
        </li>
      <?php endforeach ?>
    </ul>
  <?php endif ?>
  <?php if ($lastPage > 1): ?>
    <nav aria-label="ページ">
      <?php if ($page > 1): ?>
        <a href="/books?{{h http_build_query(['keyword' => $keyword, 'page' => $page - 1]) }}" class="goBookList" rel="prev" title="Search the books">前へ</a>
      <?php endif ?>
      <span><span class="page">{{h $page }}</span> / <span class="lastPage">{{h $lastPage }}</span></span>
      <?php if ($page < $lastPage): ?>
        <a href="/books?{{h http_build_query(['keyword' => $keyword, 'page' => $page + 1]) }}" class="goBookList" rel="next" title="Search the books">次へ</a>
      <?php endif ?>
    </nav>
  <?php endif ?>
</section>
