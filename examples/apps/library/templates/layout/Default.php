<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ setBlock('title') ~}}自治会の図書室{{= getBlock() ~}}</title>
  <link rel="stylesheet" href="/css/library.css">
</head>
<body>
  <header>
    <a href="/">自治会の図書室</a>
    <?php if ($this->signedInName() !== null): ?>
      <nav aria-label="メニュー">
        <a href="/books" class="goBookList" title="Search the books">本を探す</a>
        <a href="/my-shelf" class="goMyShelf" title="See my loans and reservations">自分の貸出と予約</a>
        <?php if ($this->isStaff()): ?>
          <a href="/counter" class="goCounter" title="Open the counter">カウンター</a>
          <a href="/overdue-loans" class="goOverdueLoanList" title="List the overdue loans">延滞</a>
        <?php endif ?>
      </nav>
      <form method="post" action="/logout">
        {{= csrfField() }}
        <span class="userName">{{h $this->signedInName() }}</span>
        <button type="submit">ログアウト</button>
      </form>
    <?php endif ?>
  </header>
  <main>
    {{= getContent() }}
  </main>
</body>
</html>
