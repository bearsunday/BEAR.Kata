<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ setBlock('title') ~}}イベント{{= getBlock() ~}}</title>
  <link rel="stylesheet" href="/css/level3.css">
</head>
<body>
  <header>
    <a href="/events">イベント</a>
  </header>
  <main>
    {{= getContent() }}
  </main>
  <footer><a href="/organizer-events">主催者の方はこちら</a></footer>
</body>
</html>
