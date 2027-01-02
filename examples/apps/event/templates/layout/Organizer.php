<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ setBlock('title') ~}}イベントの管理{{= getBlock() ~}}</title>
  <link rel="stylesheet" href="/css/level3.css">
</head>
<body>
  <header>
    <a href="/organizer-events">イベントの管理</a>
    <?php if ($this->organizerName() !== null): ?>
      <form method="post" action="/logout">
        {{= csrfField() }}
        <span>{{h organizerName() }}</span>
        <button type="submit">ログアウト</button>
      </form>
    <?php endif ?>
  </header>
  <main>
    {{= getContent() }}
  </main>
  <footer><a href="/events" class="goEventList">参加者が見る画面へ</a></footer>
</body>
</html>
