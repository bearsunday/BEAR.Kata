<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ setBlock('title') ~}}店の売上の取り込み{{= getBlock() ~}}</title>
  <link rel="stylesheet" href="/css/level3.css">
</head>
<body>
  <header>
    <a href="/imports">店の売上の取り込み</a>
    <nav>
      {{ setBlock('nav') ~}}<a href="/imports" class="goImportList" title="アプリを開いて最初に出る。">取り込みの一覧</a>{{= getBlock() ~}}
    </nav>
  </header>
  <main>
    {{= getContent() }}
  </main>
  <footer>店の売上の取り込み</footer>
</body>
</html>
