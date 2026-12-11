<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ setBlock('title') ~}}Todo{{= getBlock() ~}}</title>
  <link rel="stylesheet" href="/css/level1.css">
</head>
<body>
  <header>
    <a href="/lists">Todo</a>
    <nav>
      {{ setBlock('nav') ~}}{{= getBlock() ~}}
    </nav>
  </header>
  <main>
    {{= getContent() }}
  </main>
</body>
</html>
